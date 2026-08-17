<?php
declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\V2\Service;

use Exception;
use Firstred\PostNL\Entity\CutOffTime;
use Firstred\PostNL\Entity\Request\GetDeliveryDate;
use Firstred\PostNL\Entity\Request\GetSentDate;
use Firstred\PostNL\Entity\Request\GetSentDateRequest;
use Firstred\PostNL\Exception\InvalidArgumentException;
use Firstred\PostNL\PostNL;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\HandoverDTO;
use Psr\Log\LoggerInterface;
use Shopware\Core\Checkout\Customer\Aggregate\CustomerAddress\CustomerAddressEntity;

class TimeFrameService
{
    public function __construct(
        protected PostNL          $client,
        protected LoggerInterface $logger
    )
    {
    }


    /**
     * @param string $cutoffTime
     * @param string[] $dropOffDays
     * @param CustomerAddressEntity $addressEntity
     * @param array $deliveryOptions
     * @param int $shippingDuration
     * @param bool $sundaySorting
     * @param string $originCountryCode
     * @return HandoverDTO
     * @throws \DateMalformedStringException
     * @throws InvalidArgumentException
     * @throws Exception
     * @throws \Psr\Cache\InvalidArgumentException
     */
    public function getHandoverDate(
        string                $cutoffTime,
        array                 $dropOffDays,
        CustomerAddressEntity $addressEntity,
        array                 $deliveryOptions,
        int                   $shippingDuration,
        bool                  $sundaySorting = false,
        string                $originCountryCode = 'NL',
    ): HandoverDTO
    {
        //Calculate cutoffTimes
        $cutoffTimes[] = new CutOffTime('00', $cutoffTime, true);

        /**
         * Conforms to the N format character for dates
         * @see https://www.php.net/manual/en/datetime.format.php
         */
        $fullWeek = range(1, 7); //Monday = 1, Tuesday = 2, etc, Sunday = 7

        /**
         * TODO Disabled for now because the SDK doesnt care about availability, just whether the day has been specified.
         * If a cutoff time has been specified for a date, it is set to available regardless of true or false,
         * If it hasn't been specified for a date, it is always set to false by the SDK.
         */
        $unavailable = $dropOffDays;//array_diff($fullWeek, $dropOffDays);

        foreach ($unavailable as $offDay) {
            $dayCode = str_pad($offDay, 2, '0', STR_PAD_LEFT);
            $disabledCutoffTime = new CutOffTime($dayCode, $cutoffTime, false);
            $cutoffTimes[] = $disabledCutoffTime;
        }
        //Use cutoff times
        $city = $addressEntity->getCity();
        if (!$city) {
            throw new Exception('Invalid city');
        }

        $countryCode = $addressEntity->getCountry()->getIso();
        if (!$countryCode) {
            throw new Exception('Invalid country code');
        }

        $postalCode = $addressEntity->getZipcode();
        if (!$postalCode) {
            throw new Exception('Invalid postal code');
        }

        $shippingDate = (new \DateTime("now", new \DateTimeZone('Europe/Amsterdam')));

        $deliveryDateRequestObject = new GetDeliveryDate(
            $sundaySorting,
            $city,
            $countryCode,
            $cutoffTimes,
            null,
            null,
            $deliveryOptions,
            $originCountryCode,
            $postalCode,
            $shippingDate,
            (string)$shippingDuration,
            $addressEntity->getStreet(),
            null
        );

        $deliveryDateWrapper = new GetDeliveryDate(GetDeliveryDate: $deliveryDateRequestObject);
        $getDeliveryDateResponse = $this->client->getDeliveryDate($deliveryDateWrapper);

        $deliveryDateStart = $getDeliveryDateResponse->getDeliveryDate();

        if (!$deliveryDateStart instanceof \DateTimeImmutable) {
            throw new Exception('Could not find a start date');
        }

        $sentDate = $this->getSentDate(
            $city,
            $countryCode,
            null,
            null,
            $deliveryOptions,
            $postalCode,
            $deliveryDateStart,
            $addressEntity->getStreet(),
            (string)$shippingDuration
        );

        //Add a day
        return new HandoverDTO($sentDate, $deliveryDateStart);
    }

    /**
     * @throws \Throwable
     * @throws InvalidArgumentException
     */
    private function getSentDate(
        ?string            $city,
        ?string            $countryCode,
        ?string            $houseNumber,
        ?string            $houseNumberExt,
        ?array             $deliveryOptions,
        ?string            $postalCode,
        \DateTimeInterface $deliveryDate,
        ?string            $street,
        ?string            $shippingDuration
    ): ?\DateTimeInterface
    {
        try {
            $getSentDate = new GetSentDate(
                null,
                $city,
                $countryCode,
                $houseNumber,
                $houseNumberExt,
                $deliveryOptions,
                $postalCode,
                $deliveryDate,
                $street,
                $shippingDuration,
            );
        } catch (InvalidArgumentException $e) {
            $this->logger->error($e->getMessage(), ['exception' => $e]);
            throw $e;
        }


        //Get data
        try {
            $sentDateResponse = $this->client->getSentDate(new GetSentDateRequest($getSentDate));
            return $sentDateResponse->getSentDate();
        } catch (\Throwable $e) {
            $this->logger->error($e->getMessage(), ['exception' => $e]);
            throw $e;
        }
    }

}
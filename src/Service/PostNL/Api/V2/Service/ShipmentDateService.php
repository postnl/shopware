<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\V2\Service;

use Firstred\PostNL\Entity\CutOffTime;
use Firstred\PostNL\Entity\Request\GetDeliveryDate;
use Firstred\PostNL\Entity\Request\GetSentDate;
use Firstred\PostNL\Entity\Request\GetSentDateRequest;
use Firstred\PostNL\Exception\InvalidArgumentException;
use Firstred\PostNL\PostNL;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentDateDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\DeliveryWindow;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

class ShipmentDateService
{
    public function __construct(
        protected PostNL          $client,
        protected LoggerInterface $logger = new NullLogger(),
    ) {}

    public function hydrateShipmentDates(
        ShipmentDateDTO $shipmentDateDTO,
        AddressDTO      $receiverAddressDTO,
        AddressDTO      $senderAddressDTO,
    ): void
    {
        if(!$shipmentDateDTO->getDeliveryDate() instanceof \DateTimeInterface) {
            $this->hydrateDeliveryDate(
                $shipmentDateDTO,
                $receiverAddressDTO,
                $senderAddressDTO,
            );
        }

        $this->hydrateHandoverDate(
            $shipmentDateDTO,
            $receiverAddressDTO,
        );
    }

    public function hydrateDeliveryDate(
        ShipmentDateDTO $shipmentDateDTO,
        AddressDTO      $receiverAddressDTO,
        AddressDTO      $senderAddressDTO,
    ): void
    {
        $cutoffTimes = $this->getCutoffTimes(
            $shipmentDateDTO->getCutoffTime(),
            $shipmentDateDTO->getHandoverDays()
        );

        $deliveryWindows = array_filter(
            $shipmentDateDTO->getDeliveryWindows(),
            fn(DeliveryWindow $deliveryWindow) => match($deliveryWindow) {
                DeliveryWindow::DayTime => true,
                DeliveryWindow::Evening,
                DeliveryWindow::Guaranteed_1000,
                DeliveryWindow::Guaranteed_1200,
                DeliveryWindow::Guaranteed_1700 => $receiverAddressDTO->getCountryIso() === 'NL',
                default => false,
            }
        );

        $deliveryOptions = array_map(
            fn(DeliveryWindow $deliveryWindow) => match ($deliveryWindow) {
                DeliveryWindow::DayTime => 'Daytime',
                DeliveryWindow::Evening => 'Evening',
                DeliveryWindow::Guaranteed_1000 => 'Morning',
                DeliveryWindow::Guaranteed_1200 => 'Noon',
                DeliveryWindow::Guaranteed_1700 => 'Afternoon',
            },
            $deliveryWindows
        );

        $request = new GetDeliveryDate(
            GetDeliveryDate: new GetDeliveryDate(
                in_array(7, $shipmentDateDTO->getHandoverDays()),
                $receiverAddressDTO->getCity(),
                $receiverAddressDTO->getCountryIso(),
                $cutoffTimes,
                null,
                null,
                $deliveryOptions,
                $senderAddressDTO->getCountryIso(),
                $receiverAddressDTO->getPostalCode(),
                $shipmentDateDTO->getNow(),
                (string)($shipmentDateDTO->getHandoverDelayInDays() + 1), // PostNL expects this to be 1 for same day handover, 2 for next day handover, etc., so we add 1
                $receiverAddressDTO->getFullAddress(),
                null
            )
        );

        $response = $this->client->getDeliveryDate($request);
        $deliveryDate = $response->getDeliveryDate();
        if (!$deliveryDate instanceof \DateTimeInterface) {
            throw new \Exception('Delivery date is not a valid date');
        }

        $shipmentDateDTO->setDeliveryDate(\DateTimeImmutable::createFromInterface($deliveryDate));
    }

    /**
     * @throws \Throwable
     * @throws InvalidArgumentException
     */
    private function hydrateHandoverDate(
        ShipmentDateDTO $shipmentDateDTO,
        AddressDTO      $receiverAddressDTO
    ): void
    {
        $deliveryOptions = array_map(
            fn(DeliveryWindow $deliveryWindow) => match ($deliveryWindow) {
                DeliveryWindow::DayTime => 'Daytime',
                DeliveryWindow::Evening => 'Evening',
                DeliveryWindow::Guaranteed_1000 => 'Morning',
                DeliveryWindow::Guaranteed_1200 => 'Noon',
                DeliveryWindow::Guaranteed_1700 => 'Afternoon',
            },
            $shipmentDateDTO->getDeliveryWindows()
        );

        $request = new GetSentDateRequest(
            new GetSentDate(
                in_array(7, $shipmentDateDTO->getHandoverDays()),
                $receiverAddressDTO->getCity(),
                $receiverAddressDTO->getCountryIso(),
                null,
                null,
                $deliveryOptions,
                $receiverAddressDTO->getPostalCode(),
                $shipmentDateDTO->getDeliveryDate(),
                $receiverAddressDTO->getFullAddress(),
                (string)($shipmentDateDTO->getHandoverDelayInDays() + 1), // PostNL expects this to be 1 for same day handover, 2 for next day handover, etc., so we add 1
            )
        );

        $response = $this->client->getSentDate($request);
        $sentDate = $response->getSentDate();
        if (!$sentDate instanceof \DateTimeInterface) {
            throw new \Exception('Sent date is not a valid date');
        }

        $shipmentDateDTO->setHandoverDate(\DateTimeImmutable::createFromInterface($sentDate));
    }

    /**
     * @param string                $cutoffTime  Timestring in the format H:i:s
     * @param array<array-key, int> $dropoffDays Days should follow ISO 8601 numeric representation of the day of the week
     * @return array<array-key, CutOffTime>
     */
    protected function getCutOffTimes(
        string $cutoffTime,
        array  $dropoffDays
    ): array
    {
        $cutoffTimes = [];
        $cutoffTimes[] = new CutOffTime('00', $cutoffTime, true);

        /**
         * Conforms to the ISO 8601 numeric representation of the day of the week
         *
         * @see https://www.php.net/manual/en/datetime.format.php
         */
        $fullWeek = range(1, 7); //Monday = 1, Tuesday = 2, etc, Sunday = 7

        /**
         * Disabled because the SDK doesnt care about availability, just whether the day has been specified.
         * If a cutoff time has been specified for a date, it is set to available regardless of true or false,
         * If it hasn't been specified for a date, it is always set to false by the SDK.
         */
        $unavailableDays = $dropoffDays;//array_diff($fullWeek, $dropoffDays);

        foreach ($unavailableDays as $unavailableDay) {
            $dayCode = str_pad((string)$unavailableDay, 2, '0', STR_PAD_LEFT);
            $disabledCutoffTime = new CutOffTime($dayCode, $cutoffTime, false);
            $cutoffTimes[] = $disabledCutoffTime;
        }

        return $cutoffTimes;
    }
}
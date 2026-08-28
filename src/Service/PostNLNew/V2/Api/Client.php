<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\V2\Api;

use Exception;
use Firstred\PostNL\PostNL;
use PostNL\Shopware6\Service\PostNLNew\Common\Api\ClientInterface;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\AddressDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ContactDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\HandoverDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\InternationalShipmentDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\LabelSettingsDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ReturnOptionsDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentItemDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentOptionsDTO;
use PostNL\Shopware6\Service\PostNLNew\V2\DTO\ReturnOptionsDTO as V2ReturnOptionsDTO;
use PostNL\Shopware6\Service\PostNLNew\V2\Service\DateService;
use PostNL\Shopware6\Service\PostNLNew\V2\Service\ShipmentService;
use Psr\Cache\InvalidArgumentException;
use Psr\Log\LoggerInterface;
use Shopware\Core\Checkout\Customer\Aggregate\CustomerAddress\CustomerAddressEntity;

class Client implements ClientInterface
{
    protected ?ShipmentService $shipmentService  = null;
    protected ?DateService     $timeframeService = null;

    public function __construct(
        protected PostNL          $client,
        protected LoggerInterface $logger
    ) {}

    /**
     * @param ShipmentItemDTO[] $shipmentItemDTOs
     */
    public function createShipment(
        ShipmentDTO               $shipmentDTO,
        AddressDTO                $senderAddressDTO,
        AddressDTO                $recipientAddressDTO,
        ContactDTO                $contactDTO,
        ShipmentOptionsDTO        $shipmentOptionsDTO,
        array                     $shipmentItemDTOs,
        LabelSettingsDTO          $labelSettingsDTO = new LabelSettingsDTO(),
        ?InternationalShipmentDTO $internationalShipmentDTO = null,
        ?ReturnOptionsDTO         $returnOptionsDTO = null,
    ): void
    {
        if (!$this->shipmentService instanceof ShipmentService) {
            $this->shipmentService = new ShipmentService($this->client);
        }

        if ($returnOptionsDTO instanceof ReturnOptionsDTO) {
            // TODO if returnOptionsDTO is set, generate a return barcode.
            $returnOptionsDTO = new V2ReturnOptionsDTO(
                $returnOptionsDTO->getReturnAddress(),
                $returnOptionsDTO->getReturnOption(),
                "3SFSCH987285629"
            );
        }

        $this->shipmentService->createShipment(
            $shipmentDTO,
            $senderAddressDTO,
            $recipientAddressDTO,
            $contactDTO,
            $shipmentOptionsDTO,
            $shipmentItemDTOs,
            $labelSettingsDTO,
            $internationalShipmentDTO,
            $returnOptionsDTO,
        );
    }

    /**
     * @inheritDoc
     * @throws Exception
     * @throws InvalidArgumentException
     */
    public function getHandoverDate(
        string                $cutoffTime,
        array                 $dropOffDays,
        array                 $deliveryOptions,
        int                   $shippingDuration,
        CustomerAddressEntity $addressEntity,
        bool                  $sundaySorting = false,
        string                $originCountryCode = 'NL'
    ): HandoverDTO
    {
        if (!$this->timeframeService instanceof DateService) {
            $this->timeframeService = new DateService($this->client, $this->logger);
        }

        return $this->timeframeService->getHandoverDate(
            $cutoffTime,
            $dropOffDays,
            $addressEntity,
            $deliveryOptions,
            $shippingDuration,
            $sundaySorting,
            $originCountryCode
        );
    }

    public function getTimeFrames(HandoverDTO $handoverDTO): array
    {
        // TODO: Implement getTimeFrames() method.
    }
}
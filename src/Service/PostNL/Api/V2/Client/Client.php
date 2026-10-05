<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\V2\Client;

use Firstred\PostNL\PostNL;
use PostNL\Shopware6\Service\PostNL\Api\Common\Client\ClientInterface;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ContactDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\InternationalShipmentDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\LabelSettingsDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\PostalCodeDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentDateDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentItemDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentOptionsDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\LabelCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\PickupLocationCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\PostalCodeResultCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\TimeframeCollection;
use PostNL\Shopware6\Service\PostNL\Api\V2\Service\PickupLocationService;
use PostNL\Shopware6\Service\PostNL\Api\V2\Service\PostalCodeService;
use PostNL\Shopware6\Service\PostNL\Api\V2\Service\ShipmentDateService;
use PostNL\Shopware6\Service\PostNL\Api\V2\Service\ShipmentService;
use PostNL\Shopware6\Service\PostNL\Api\V2\Service\TimeframeService;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

class Client implements ClientInterface
{
    protected ?PickupLocationService $pickupLocationService = null;
    protected ?PostalCodeService     $postcodeService       = null;
    protected ?ShipmentService       $shipmentService       = null;
    protected ?ShipmentDateService   $shipmentDateService   = null;
    protected ?TimeframeService      $timeframeService      = null;

    public function __construct(
        protected PostNL          $client,
        protected LoggerInterface $logger = new NullLogger(),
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
    ): LabelCollection
    {
        if (!$this->shipmentService instanceof ShipmentService) {
            $this->shipmentService = new ShipmentService($this->client, $this->logger);
        }

        return $this->shipmentService->createShipment(
            $shipmentDTO,
            $senderAddressDTO,
            $recipientAddressDTO,
            $contactDTO,
            $shipmentOptionsDTO,
            $shipmentItemDTOs,
            $labelSettingsDTO,
            $internationalShipmentDTO,
        );
    }

    public function createSmartReturn(
        ShipmentDTO               $shipmentDTO,
        AddressDTO                $senderAddressDTO,
        AddressDTO                $recipientAddressDTO,
        ContactDTO                $contactDTO,
        ShipmentOptionsDTO        $shipmentOptionsDTO,
        array                     $shipmentItemDTOs,
        LabelSettingsDTO          $labelSettingsDTO = new LabelSettingsDTO(),
        ?InternationalShipmentDTO $internationalShipmentDTO = null,
    ): LabelCollection
    {
        if (!$this->shipmentService instanceof ShipmentService) {
            $this->shipmentService = new ShipmentService($this->client, $this->logger);
        }

        return $this->shipmentService->createSmartReturn(
            $shipmentDTO,
            $senderAddressDTO,
            $recipientAddressDTO,
            $contactDTO,
            $shipmentOptionsDTO,
            $shipmentItemDTOs,
            $labelSettingsDTO,
            $internationalShipmentDTO,
        );
    }

    public function hydrateShipmentDates(
        ShipmentDateDTO $shipmentDateDTO,
        AddressDTO      $recipientAddressDTO,
        AddressDTO      $senderAddressDTO
    ): void
    {
        if (!$this->shipmentDateService instanceof ShipmentDateService) {
            $this->shipmentDateService = new ShipmentDateService($this->client, $this->logger);
        }

        $this->shipmentDateService->hydrateShipmentDates(
            $shipmentDateDTO,
            $recipientAddressDTO,
            $senderAddressDTO,
        );
    }

    public function getTimeframes(
        ShipmentDateDTO $shipmentDateDTO,
        AddressDTO      $recipientAddressDTO
    ): TimeframeCollection
    {
        if (!$this->timeframeService instanceof TimeframeService) {
            $this->timeframeService = new TimeframeService($this->client, $this->logger);
        }

        return $this->timeframeService->getTimeframes(
            $shipmentDateDTO,
            $recipientAddressDTO,
        );
    }

    public function getPickupLocations(
        AddressDTO      $recipientAddressDTO,
        ShipmentDateDTO $shipmentDateDTO,
    ): PickupLocationCollection
    {
        if (!$this->pickupLocationService instanceof PickupLocationService) {
            $this->pickupLocationService = new PickupLocationService($this->client, $this->logger);
        }

        return $this->pickupLocationService->getPickupLocations($recipientAddressDTO, $shipmentDateDTO);
    }

    public function checkPostcode(
        PostalCodeDTO $postcodeDTO
    ): PostalCodeResultCollection
    {
        if (!$this->postcodeService instanceof PostalCodeService) {
            $this->postcodeService = new PostalCodeService($this->client, $this->logger);
        }

        return $this->postcodeService->checkPostcode($postcodeDTO);
    }
}
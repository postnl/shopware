<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\Client;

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

interface ClientInterface
{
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
    ): LabelCollection;

    public function createSmartReturn(
        ShipmentDTO $shipmentDTO,
        AddressDTO $senderAddressDTO,
        AddressDTO $recipientAddressDTO,
        ContactDTO $contactDTO,
        ShipmentOptionsDTO $shipmentOptionsDTO,
        array $shipmentItemDTOs,
        LabelSettingsDTO $labelSettingsDTO = new LabelSettingsDTO(),
        ?InternationalShipmentDTO $internationalShipmentDTO = null,
    ): LabelCollection;

    public function hydrateShipmentDates(
        ShipmentDateDTO $shipmentDateDTO,
        AddressDTO      $recipientAddressDTO,
        AddressDTO      $senderAddressDTO,
    ): void;

    public function getTimeframes(
        ShipmentDateDTO $shipmentDateDTO,
        AddressDTO      $recipientAddressDTO,
    ): TimeframeCollection;

    public function getPickupLocations(
        AddressDTO $recipientAddressDTO,
        ShipmentDateDTO $shipmentDateDTO,
    ): PickupLocationCollection;

    public function checkPostcode(
        PostalCodeDTO $postcodeDTO
    ): PostalCodeResultCollection;
}
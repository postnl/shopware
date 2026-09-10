<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\Common\Client;

use PostNL\Shopware6\Service\PostNLNew\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\Request\ContactDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\Request\InternationalShipmentDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\Request\LabelSettingsDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\Request\ReturnOptionsDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\Request\ShipmentDateDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\Request\ShipmentDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\Request\ShipmentItemDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\Request\ShipmentOptionsDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\Response\PickupLocationCollection;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\Response\TimeframeCollection;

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
        ?ReturnOptionsDTO         $returnOptionsDTO = null,
    ): void;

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
}
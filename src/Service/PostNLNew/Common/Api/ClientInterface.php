<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\Common\Api;

use PostNL\Shopware6\Service\PostNLNew\Common\DTO\AddressDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ContactDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\InternationalShipmentDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\LabelSettingsDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentItemDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentOptionsDTO;

interface ClientInterface
{
    /**
     * @param ShipmentItemDTO[] $shipmentItemDTOs
     */
    public function createShipment(
        ShipmentDTO        $shipmentDTO,
        AddressDTO         $senderAddressDTO,
        AddressDTO         $recipientAddressDTO,
        ContactDTO         $contactDTO,
        ShipmentOptionsDTO $shipmentOptionsDTO,
        array              $shipmentItemDTOs,
        LabelSettingsDTO   $labelSettingsDTO = new LabelSettingsDTO(),
        ?InternationalShipmentDTO $internationalShipmentDTO = null
    ): void;
}
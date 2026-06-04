<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\Common\Api;

use PostNL\Shopware6\Service\PostNLNew\Common\DTO\AddressDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ContactDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\LabelSettingsDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentItemDTO;

interface ClientInterface
{
    /**
     * @param ShipmentItemDTO[] $shipmentItemDTOs
     */
    public function createShipment(
        ShipmentDTO      $shipmentDTO,
        AddressDTO       $senderAddressDTO,
        AddressDTO       $recipientAddressDTO,
        ContactDTO       $contactDTO,
        array            $shipmentItemDTOs,
        LabelSettingsDTO $labelSettingsDTO = new LabelSettingsDTO(),
    ): void;
}
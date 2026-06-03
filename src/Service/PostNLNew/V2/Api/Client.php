<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\V2\Api;

use Firstred\PostNL\PostNL;
use PostNL\Shopware6\Service\PostNLNew\Common\Api\ClientInterface;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\AddressDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ContactDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\LabelSettingsDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentItemDTO;

class Client implements ClientInterface
{
    public function __construct(
        protected PostNL $client
    ) {}

    /**
     * @param ShipmentItemDTO[] $shipmentItems
     */
    public function createShipment(
        ShipmentDTO      $shipment,
        AddressDTO       $senderAddress,
        AddressDTO       $recipientAddress,
        ContactDTO       $contact,
        array            $shipmentItems,
        LabelSettingsDTO $labelSettings = new LabelSettingsDTO(),
    ): void
    {
        throw new \Exception('Not implemented');
    }
}
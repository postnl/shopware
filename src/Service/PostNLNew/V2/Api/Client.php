<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\V2\Api;

use Firstred\PostNL\PostNL;
use PostNL\Shopware6\Service\PostNLNew\Common\Api\ClientInterface;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\AddressDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ContactDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\InternationalShipmentDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\LabelSettingsDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentItemDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentOptionsDTO;
use PostNL\Shopware6\Service\PostNLNew\V2\Service\ShipmentService;

class Client implements ClientInterface
{
    protected ?ShipmentService $shipmentService = null;

    public function __construct(
        protected PostNL $client
    ) {}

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
    ): void
    {
        if (!$this->shipmentService instanceof ShipmentService) {
            $this->shipmentService = new ShipmentService($this->client);
        }

        $this->shipmentService->createShipment(
            $shipmentDTO,
            $senderAddressDTO,
            $recipientAddressDTO,
            $contactDTO,
            $shipmentOptionsDTO,
            $shipmentItemDTOs,
            $labelSettingsDTO,
            $internationalShipmentDTO
        );
    }
}
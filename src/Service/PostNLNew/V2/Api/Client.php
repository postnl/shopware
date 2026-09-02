<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\V2\Api;

use Firstred\PostNL\PostNL;
use PostNL\Shopware6\Service\PostNLNew\Common\Api\ClientInterface;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\Request\ContactDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\Request\InternationalShipmentDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\Request\LabelSettingsDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\Request\ReturnOptionsDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\Request\ShipmentDateDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\Request\ShipmentDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\Request\ShipmentItemDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\Request\ShipmentOptionsDTO;
use PostNL\Shopware6\Service\PostNLNew\V2\Service\ShipmentDateService;
use PostNL\Shopware6\Service\PostNLNew\V2\Service\ShipmentService;
use Psr\Log\LoggerInterface;

class Client implements ClientInterface
{
    protected ?ShipmentService     $shipmentService     = null;
    protected ?ShipmentDateService $shipmentDateService = null;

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
}
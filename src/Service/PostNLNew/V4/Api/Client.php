<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\V4\Api;

use Postnl\Sdk\Client\Client as PostnlClient;
use PostNL\Shopware6\Service\PostNLNew\Common\Api\ClientInterface;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\AddressDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ContactDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentDTO;
use PostNL\Shopware6\Service\PostNLNew\V4\Service\ShipmentService;

class Client implements ClientInterface
{
    protected ?ShipmentService $shipmentService = null;

    public function __construct(
        protected PostnlClient $client,
    )
    {
        $this->shipmentService = new ShipmentService($client);
    }

    public function createShipment(
        ShipmentDTO $shipment,
        AddressDTO  $senderAddress,
        AddressDTO  $recipientAddress,
        ContactDTO  $contact,
        array       $shipmentItems,
    )
    {
        $this->shipmentService->createShipment($shipment, $senderAddress, $recipientAddress, $contact, $shipmentItems);
    }
}
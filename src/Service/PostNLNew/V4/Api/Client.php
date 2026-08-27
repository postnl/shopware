<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\V4\Api;

use Postnl\Sdk\Client\Client as PostnlClient;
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
use PostNL\Shopware6\Service\PostNLNew\V4\Service\ShipmentService;
use Psr\Log\LoggerInterface;
use Shopware\Core\Checkout\Customer\Aggregate\CustomerAddress\CustomerAddressEntity;

class Client implements ClientInterface
{
    protected ?ShipmentService $shipmentService = null;

    public function __construct(
        protected PostnlClient $client,
        protected LoggerInterface $logger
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
        ?InternationalShipmentDTO $internationalShipmentDTO = null,
        ?ReturnOptionsDTO $returnOptionsDTO = null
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

    public function getHandoverDate(string $cutoffTime, array $dropOffDays, array $deliveryOptions, int $shippingDuration, CustomerAddressEntity $addressEntity): HandoverDTO
    {
        // TODO: Implement getHandoverDate() method.
        /*
         *
         */
    }

    public function getTimeFrames(HandoverDTO $handoverDTO): array
    {
        // TODO: Implement getTimeFrames() method.
    }
}
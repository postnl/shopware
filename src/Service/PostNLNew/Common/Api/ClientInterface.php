<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\Common\Api;

use PostNL\Shopware6\Service\PostNLNew\Common\DTO\AddressDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ContactDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\HandoverDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\InternationalShipmentDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\LabelSettingsDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ReturnOptionsDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentItemDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentOptionsDTO;
use Shopware\Core\Checkout\Customer\Aggregate\CustomerAddress\CustomerAddressEntity;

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

    /**
     * @param string                $cutoffTime  time until date is considered next day
     * @param string[]              $dropOffDays days of the week when drop off is done to post nl format :1-7
     * @param string[]              $deliveryOptions
     * @param int                   $shippingDuration
     * @param CustomerAddressEntity $addressEntity
     * @return HandoverDTO
     */
    public function getHandoverDate(
        string                $cutoffTime,
        array                 $dropOffDays,
        array                 $deliveryOptions,
        int                   $shippingDuration,
        CustomerAddressEntity $addressEntity
    ): HandoverDTO;

    public function getTimeFrames(HandoverDTO $handoverDTO): array;
}
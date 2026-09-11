<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request;

use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\DataTransferObject;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\InternationalTrackingType;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\TransactionCode;

class InternationalShipmentDTO extends DataTransferObject
{
    public function __construct(
        protected ?InternationalTrackingType $trackingType,
        protected ?string                    $currency,
        protected ?string                    $documentNumber,
        protected TransactionCode            $transactionCode = TransactionCode::SaleOfGoods,
    ) {}

    public function getTrackingType(): ?InternationalTrackingType
    {
        return $this->trackingType;
    }

    public function getCurrency(): ?string
    {
        return $this->currency;
    }

    public function getDocumentNumber(): ?string
    {
        return $this->documentNumber;
    }

    public function getTransactionCode(): TransactionCode
    {
        return $this->transactionCode;
    }
}
<?php
declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\Common\DTO;

use PostNL\Shopware6\Service\PostNLNew\Common\Enum\InternationalTrackingType;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\TransactionCode;
use Shopware\Core\Framework\Struct\Struct;

class InternationalShipmentDTO extends Struct
{
    public function __construct(
        protected ?InternationalTrackingType $trackingType,
        protected ?string                    $currency,
        protected ?string                    $documentNumber,
        protected TransactionCode            $transactionCode = TransactionCode::SALE_OF_GOODS,
    )
    {
    }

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
<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Common\DTO\Barcode;

use PostNL\Shopware6\Service\PostNL\Common\DTO\RequestInterface;

class GenerateBarcodeRequest implements RequestInterface
{
    public function __construct(
        protected string $type,
        protected ?string $customerNumber = null,
        protected ?string $customerCode = null,
        protected ?string $serieStart = null,
        protected ?string $serieEnd = null,
        protected ?int $numberOfBarcodes = null
    ) {}

    public function getType(): string
    {
        return $this->type;
    }

    public function getCustomerNumber(): ?string
    {
        return $this->customerNumber;
    }

    public function getCustomerCode(): ?string
    {
        return $this->customerCode;
    }

    public function getSerieStart(): ?string
    {
        return $this->serieStart;
    }

    public function getSerieEnd(): ?string
    {
        return $this->serieEnd;
    }

    public function getNumberOfBarcodes(): ?int
    {
        return $this->numberOfBarcodes;
    }
}

<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request;

use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\DataTransferObject;

class ShipmentItemDTO extends DataTransferObject
{
    public function __construct(
        protected string  $label,
        protected string  $sku,
        protected int     $quantity = 1,
        protected int     $weightInGrams = 0,
        protected ?string $hsCode = null,
        protected ?string $countryOfOrigin = null,
        protected float   $value = 0
    ) {}

    public function getLabel(): string
    {
        return $this->label;
    }

    public function setLabel(string $label): void
    {
        $this->label = $label;
    }

    public function getSku(): string
    {
        return $this->sku;
    }

    public function setSku(string $sku): void
    {
        $this->sku = $sku;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function setQuantity(int $quantity): void
    {
        $this->quantity = $quantity;
    }

    public function getWeightInGrams(): int
    {
        return $this->weightInGrams;
    }

    public function setWeightInGrams(int $weightInGrams): void
    {
        $this->weightInGrams = $weightInGrams;
    }

    public function getHsCode(): ?string
    {
        return $this->hsCode;
    }

    public function setHsCode(?string $hsCode): void
    {
        $this->hsCode = $hsCode;
    }

    public function getCountryOfOrigin(): ?string
    {
        return $this->countryOfOrigin;
    }

    public function setCountryOfOrigin(?string $countryOfOrigin): void
    {
        $this->countryOfOrigin = $countryOfOrigin;
    }

    public function getValue(): float
    {
        return $this->value;
    }

    public function setValue(float $value): void
    {
        $this->value = $value;
    }
}
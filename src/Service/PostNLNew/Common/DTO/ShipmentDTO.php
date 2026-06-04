<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\Common\DTO;

use PostNL\Shopware6\Service\PostNLNew\Common\Enum\PackageType;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\ShipmentType;
use Shopware\Core\Framework\Struct\Struct;

class ShipmentDTO extends Struct
{
    public const CREATE_LABEL = 0b01;
    public const PREANNOUNCE = 0b10;

    public function __construct(
        protected ShipmentType $shipmentType,
        protected PackageType $packageType,
        protected int $action = self::CREATE_LABEL | self::PREANNOUNCE,
        protected ?string $barcode = null,
        protected ?string $productCode = null,
        protected ?string $pickupLocationId = null,
    ) {}

    public function getShipmentType(): ShipmentType
    {
        return $this->shipmentType;
    }

    public function setShipmentType(ShipmentType $shipmentType): void
    {
        $this->shipmentType = $shipmentType;
    }

    public function getPackageType(): PackageType
    {
        return $this->packageType;
    }

    public function setPackageType(PackageType $packageType): void
    {
        $this->packageType = $packageType;
    }

    public function getActions(): int
    {
        return $this->action;
    }

    public function setAction(int $actions): void
    {
        $this->action = $actions;
    }

    public function isCreateLabel(): bool
    {
        return (bool) ($this->action & self::CREATE_LABEL);
    }

    public function isPreAnnounce(): bool
    {
        return (bool) ($this->action & self::PREANNOUNCE);
    }

    public function getBarcode(): ?string
    {
        return $this->barcode;
    }

    public function setBarcode(?string $barcode): void
    {
        $this->barcode = $barcode;
    }

    public function getProductCode(): ?string
    {
        return $this->productCode;
    }

    public function setProductCode(?string $productCode): void
    {
        $this->productCode = $productCode;
    }

    public function getPickupLocationId(): ?string
    {
        return $this->pickupLocationId;
    }

    public function setPickupLocationId(?string $pickupLocationId): void
    {
        $this->pickupLocationId = $pickupLocationId;
    }
}
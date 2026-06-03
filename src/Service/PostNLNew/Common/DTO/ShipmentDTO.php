<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\Common\DTO;

use PostNL\Shopware6\Service\PostNLNew\Common\Enum\PackageType;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\ShipmentType;
use Shopware\Core\Framework\Struct\Struct;

class ShipmentDTO extends Struct
{
    public function __construct(
        protected ShipmentType $shipmentType,
        protected PackageType $packageType,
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
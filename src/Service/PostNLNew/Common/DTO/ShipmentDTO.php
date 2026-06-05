<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\Common\DTO;

use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentType\ShipmentTypeInterface;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\PackageType;
use Shopware\Core\Framework\Struct\Struct;

class ShipmentDTO extends Struct
{
    public const ACT_CREATE_LABEL = 0b01;
    public const ACT_PREANNOUNCE  = 0b10;

    public function __construct(
        protected ShipmentTypeInterface $shipmentType,
        protected PackageType           $packageType,
        protected int                   $action = self::ACT_CREATE_LABEL | self::ACT_PREANNOUNCE,
        protected ?string               $barcode = null,
        protected ?string               $reference = null,
    ) {}

    public function getShipmentType(): ShipmentTypeInterface
    {
        return $this->shipmentType;
    }

    public function setShipmentType(ShipmentTypeInterface $shipmentType): void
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
        return (bool)($this->action & self::ACT_CREATE_LABEL);
    }

    public function isPreAnnounce(): bool
    {
        return (bool)($this->action & self::ACT_PREANNOUNCE);
    }

    public function getBarcode(): ?string
    {
        return $this->barcode;
    }

    public function setBarcode(?string $barcode): void
    {
        $this->barcode = $barcode;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function setReference(?string $reference): void
    {
        $this->reference = $reference;
    }
}
<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\Common\DTO;

use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ReturnOption\ReturnOptionInterface;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentType\ShipmentTypeInterface;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\PackageType;
use Shopware\Core\Framework\Struct\Struct;

class ShipmentDTO extends Struct
{
    public const CREATE_LABEL = 0b01;
    public const PREANNOUNCE  = 0b10;

    public function __construct(
        protected ShipmentTypeInterface  $shipmentType,
        protected PackageType            $packageType,
        protected int                    $action,
        protected \DateTimeInterface     $handoverDate,
        protected \DateTimeInterface     $deliveryDate,
        protected ?string                $barcode = null,
        protected ?string                $reference = null,
    )
    {
        /**
         * action is set using a bitwise and operation using both constants combined, so the value will never be higher than 2 bits
         * (0 or 0b00 is the minimum value and 3 or 0b11 is the maximum value)
         * If the value after the bitwise operation is 0 (0b00), then the value will be set to 3 (0b11), again using both constants combined.
         *
         * @see https://www.php.net/manual/en/language.operators.bitwise.php
         */
        $this->action &= self::CREATE_LABEL | self::PREANNOUNCE ?: self::CREATE_LABEL | self::PREANNOUNCE;
    }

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
        return (bool)($this->action & self::CREATE_LABEL);
    }

    public function isPreAnnounce(): bool
    {
        return (bool)($this->action & self::PREANNOUNCE);
    }

    public function getHandoverDate(): \DateTimeInterface
    {
        return $this->handoverDate;
    }

    public function setHandoverDate(\DateTimeInterface $handoverDate): void
    {
        $this->handoverDate = $handoverDate;
    }

    public function getDeliveryDate(): \DateTimeInterface
    {
        return $this->deliveryDate;
    }

    public function setDeliveryDate(\DateTimeInterface $deliveryDate): void
    {
        $this->deliveryDate = $deliveryDate;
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
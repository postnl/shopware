<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentType;

use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentType\ShipmentTypeInterface;

class PickupShipmentType implements ShipmentTypeInterface
{
    public function __construct(
        protected string $locationId,
    ) {}

    public function getLocationId(): string
    {
        return $this->locationId;
    }
}
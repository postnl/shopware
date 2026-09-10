<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentType;

class PickupPoint implements ShipmentTypeInterface
{
    public function __construct(
        protected string $locationId,
    ) {}

    public function getLocationId(): string
    {
        return $this->locationId;
    }
}
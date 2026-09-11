<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response;

use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\DataTransferObject;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\PickupLocationType;

class PickupLocationDTO extends DataTransferObject
{
    public function __construct(
        protected string $id,
        protected string $name,
        protected PickupLocationType $locationType,
        protected AddressDTO $address,
        protected int $distance,
        protected float $latitude,
        protected float $longitude,
        protected SustainabilityDTO $sustainability,
    ) {}

    public function getId(): string
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getLocationType(): PickupLocationType
    {
        return $this->locationType;
    }

    public function getAddress(): AddressDTO
    {
        return $this->address;
    }

    public function getDistance(): int
    {
        return $this->distance;
    }

    public function getLatitude(): float
    {
        return $this->latitude;
    }

    public function getLongitude(): float
    {
        return $this->longitude;
    }

    public function getSustainability(): SustainabilityDTO
    {
        return $this->sustainability;
    }
}
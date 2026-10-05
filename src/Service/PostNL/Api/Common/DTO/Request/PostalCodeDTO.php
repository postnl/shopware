<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request;

use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\DataTransferObject;

class PostalCodeDTO extends DataTransferObject
{
    public function __construct(
        public string $postcode,
        public string $houseNumber,
        public ?string $houseNumberAddition = null,
    ) {}

    public function getPostcode(): string
    {
        return $this->postcode;
    }

    public function getHouseNumber(): string
    {
        return $this->houseNumber;
    }

    public function getHouseNumberAddition(): ?string
    {
        return $this->houseNumberAddition;
    }
}
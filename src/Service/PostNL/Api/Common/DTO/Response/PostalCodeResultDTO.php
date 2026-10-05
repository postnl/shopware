<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response;

use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\DataTransferObject;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelOutputType;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelType;

class PostalCodeResultDTO extends AddressDTO
{
    public function __construct(
        string  $countryIso,
        ?string $postalCode = null,
        ?string $street = null,
        ?string $houseNumber = null,
        ?string $houseNumberAddition = null,
        ?string $fullAddress = null,
        ?string $city = null,
        ?string $companyName = null,
        ?string $departmentName = null,
        protected array $formattedAddress = []
    )
    {
        parent::__construct($countryIso, $postalCode, $street, $houseNumber, $houseNumberAddition, $fullAddress, $city, $companyName, $departmentName);
    }

    public function getFormattedAddress(): array
    {
        return $this->formattedAddress;
    }
}
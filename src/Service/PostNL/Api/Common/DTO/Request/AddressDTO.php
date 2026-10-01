<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request;

use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\DataTransferObject;

class AddressDTO extends DataTransferObject
{
    public function __construct(
        protected string  $countryIso,
        protected ?string $postalCode = null,
        protected ?string $street = null,
        protected ?string $houseNumber = null,
        protected ?string $houseNumberAddition = null,
        protected ?string $fullAddress = null,
        protected ?string $city = null,
        protected ?string $companyName = null,
        protected ?string $departmentName = null,
    ) {
        $this->parseFullAddress();
    }

    public function getCountryIso(): string
    {
        return $this->countryIso;
    }

    public function setCountryIso(string $countryIso): void
    {
        $this->countryIso = $countryIso;
    }

    public function getPostalCode(): ?string
    {
        return $this->postalCode;
    }

    public function setPostalCode(?string $postalCode): void
    {
        $this->postalCode = $postalCode;
    }

    public function getStreet(): ?string
    {
        return $this->street;
    }

    public function setStreet(?string $street): void
    {
        $this->street = $street;
    }

    public function getHouseNumber(): ?string
    {
        return $this->houseNumber;
    }

    public function setHouseNumber(?string $houseNumber): void
    {
        $this->houseNumber = $houseNumber;
    }

    public function getHouseNumberAddition(): ?string
    {
        return $this->houseNumberAddition;
    }

    public function setHouseNumberAddition(?string $houseNumberAddition): void
    {
        $this->houseNumberAddition = $houseNumberAddition;
    }

    public function getFullAddress(): ?string
    {
        return $this->fullAddress;
    }

    public function setFullAddress(?string $fullAddress): void
    {
        $this->fullAddress = $fullAddress;
    }

    public function getCity(): ?string
    {
        return $this->city;
    }

    public function setCity(?string $city): void
    {
        $this->city = $city;
    }

    public function getCompanyName(): ?string
    {
        return $this->companyName;
    }

    public function setCompanyName(?string $companyName): void
    {
        $this->companyName = $companyName;
    }

    public function getDepartmentName(): ?string
    {
        return $this->departmentName;
    }

    public function setDepartmentName(?string $departmentName): void
    {
        $this->departmentName = $departmentName;
    }

    protected function parseFullAddress(): void
    {
        if(!in_array(strtoupper($this->countryIso), ['NL', 'BE']))
        {
            return;
        }

        if(is_null($this->fullAddress)) {
            return;
        }

        $address = trim(preg_replace('/\s+/', ' ', $this->fullAddress));

        // Regex provided by Gemini for Dutch/Belgian addresses only.
        $pattern = '/^(?P<street>.+?)\s+(?P<houseNumber>\d+[\s\/\-]*[a-zA-Z0-9]*(?:\s*(?:zwart|zw|rood|rd|hs|to|vlan))?)(?:\s+(?:bus|bte|box|boîte|apt|appartement|toev|toevoeging)\s*(?P<houseNumberAddition>.*))?$/iu';

        if (!preg_match($pattern, $address, $matches)) {
            return;
        }

        $this->street ??= $matches['street'] ?? null;
        $this->houseNumber ??= $matches['houseNumber'] ?? null;
        $this->houseNumberAddition ??= $matches['houseNumberAddition'] ?? null;
    }
}
<?php

declare(strict_types=1);

namespace Postnl\Sdk\RequestData\V4;

use InvalidArgumentException;
use Postnl\Sdk\Data\DataInterface;

/**
 * Applies both for the Sender and the Receiver of the shipment delivery
 */
final readonly class Address implements DataInterface
{
    /**
     * @param list<string>|null $addressLine
     */
    public function __construct(
        // Mandatory fields
        public string $houseNumber,
        public string $postalCode,
        public string $countryIso,
        // Optional fields
        public ?string $companyName = null,
        public ?string $street = null,
        public ?string $houseNumberAddition = null,
        public ?string $city = null,
        public ?string $region = null,
        public ?string $area = null,
        public ?string $buildingName = null,
        public ?string $floor = null,
        public ?string $doorCode = null,
        public ?string $department = null,
        public ?array $addressLine = null,
        public ?InternationalAddressData $internationalAddressData = null,
    ) {
        if (trim($this->houseNumber) === '') {
            throw new InvalidArgumentException('houseNumber cannot be empty');
        }

        if (trim($this->postalCode) === '') {
            throw new InvalidArgumentException('postalCode cannot be empty');
        }

        if (trim($this->countryIso) === '') {
            throw new InvalidArgumentException('countryIso cannot be empty');
        }
    }

    /**
     * @inheritDoc
     */
    public static function fromArray(array $data): self
    {
        return new self(
            houseNumber: $data['houseNumber'] ?? '',
            postalCode: $data['postalCode'] ?? '',
            countryIso: $data['countryIso'] ?? '',
            companyName: $data['companyName'] ?? null,
            street: $data['street'] ?? null,
            houseNumberAddition: $data['houseNumberAddition'] ?? null,
            city: $data['city'] ?? null,
            region: $data['region'] ?? null,
            area: $data['area'] ?? null,
            buildingName: $data['buildingName'] ?? null,
            floor: $data['floor'] ?? null,
            doorCode: $data['doorCode'] ?? null,
            department: $data['department'] ?? null,
            addressLine: $data['addressLine'] ?? null,
            internationalAddressData: $data['internationalAddressData'] ?? null,
        );
    }

    /**
     * @inheritDoc
     */
    public function toArray(): array
    {
        return array_filter([
            'companyName'              => $this->companyName,
            'street'                   => $this->street,
            'houseNumber'              => $this->houseNumber,
            'houseNumberAddition'      => $this->houseNumberAddition,
            'postalCode'               => $this->postalCode,
            'city'                     => $this->city,
            'countryIso'               => $this->countryIso,
            'region'                   => $this->region,
            'area'                     => $this->area,
            'buildingName'             => $this->buildingName,
            'floor'                    => $this->floor,
            'doorCode'                 => $this->doorCode,
            'department'               => $this->department,
            'addressLine'              => $this->addressLine,
            'internationalAddressData' => $this->internationalAddressData?->toArray(),
        ], static fn($value) => $value !== null);
    }
}

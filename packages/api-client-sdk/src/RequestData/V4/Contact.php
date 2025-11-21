<?php

declare(strict_types=1);

namespace Postnl\Sdk\RequestData\V4;

use InvalidArgumentException;
use Postnl\Sdk\Data\DataInterface;

final readonly class Contact implements DataInterface
{
    public function __construct(
        // One of the following is mandatory
        public ?string $companyName = null,
        public ?string $lastName = null,
        // The rest are optional fields
        public ?string $mobileNumber = null,
        public ?string $departmentName = null,
        public ?string $firstName = null,
        public ?string $email = null,
        public ?string $phoneNumber = null,
        public ?string $language = null,
    ) {
        // Validation: at least one of companyName or lastName must be set
        if ($this->companyName === null && $this->lastName === null) {
            // TODO: throw more domain specific error
            throw new InvalidArgumentException(
                'Contact requires either a companyName or a lastName (with optional firstName).'
            );
        }
    }

    /**
     * @inheritDoc
     */
    public static function fromArray(array $data): self
    {
        return new self(
            companyName: $data['companyName'] ?? null,
            lastName: $data['lastName'] ?? null,
            mobileNumber: $data['mobileNumber'] ?? null,
            departmentName: $data['departmentName'] ?? null,
            firstName: $data['firstName'] ?? null,
            email: $data['email'] ?? null,
            phoneNumber: $data['phoneNumber'] ?? null,
            language: $data['language'] ?? null
        );
    }

    /**
     * @inheritDoc
     */
    public function toArray(): array
    {
        return array_filter([
            'companyName'    => $this->companyName,
            'mobileNumber'   => $this->mobileNumber,
            'departmentName' => $this->departmentName,
            'firstName'      => $this->firstName,
            'lastName'       => $this->lastName,
            'email'          => $this->email,
            'phoneNumber'    => $this->phoneNumber,
            'language'       => $this->language,
        ], static fn($value) => $value !== null);
    }
}

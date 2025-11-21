<?php

declare(strict_types=1);

namespace Postnl\Sdk\RequestData\V4;

use InvalidArgumentException;
use Postnl\Sdk\Data\DataInterface;

/**
 * Return Shipment Sender
 *
 * Emits:
 * {
 *   "address": { ... },
 *   "contact": { ... },
 * }
 */
readonly class ReturnSender implements DataInterface
{
    public function __construct(
        public Address $address,
        public Contact $contact,
    ) {
    }

    /**
     * @phpstan-param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        if (!isset($data['address']) || !is_array($data['address'])) {
            throw new InvalidArgumentException('Sender must contain an address array');
        }

        if (!isset($data['contact']) || !is_array($data['contact'])) {
            throw new InvalidArgumentException('Sender must contain a contact array');
        }

        return new self(
            address: Address::fromArray($data['address']),
            contact: Contact::fromArray($data['contact'])
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'address' => $this->address->toArray(),
            'contact' => $this->contact->toArray(),
        ];
    }
}

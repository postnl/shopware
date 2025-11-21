<?php

declare(strict_types=1);

namespace Postnl\Sdk\Service\ShipmentDelivery\V4\Request;

use InvalidArgumentException;
use Postnl\Sdk\Data\DataInterface;
use Postnl\Sdk\Enums\ReceiverType;
use Postnl\Sdk\RequestData\V4\Address;
use Postnl\Sdk\RequestData\V4\Contact;

final readonly class Receiver implements DataInterface
{
    public function __construct(
        public Contact $contact,
        public Address $address,
        public ?ReceiverType $receiverType = null,
    ) {
    }

    public function toArray(): array
    {
        return array_filter([
            'contact' => $this->contact->toArray(),
            'address' => $this->address->toArray(),
            'type'    => $this->receiverType?->value,
        ], static fn($value) => $value !== null);
    }

    public static function fromArray(array $data): self
    {
        $contact = $data['contact'] ?? throw new InvalidArgumentException('Missing contact');
        is_array($contact) || throw new InvalidArgumentException('contact must be an array');

        $address = $data['address'] ?? throw new InvalidArgumentException('Missing address');
        is_array($address) || throw new InvalidArgumentException('address must be an array');

        $receiverType = isset($data['type'])
            ? ReceiverType::fromStringOrDefault((string) $data['type'])
            : null;

        return new self(
            contact: Contact::fromArray($contact),
            address: Address::fromArray($address),
            receiverType: $receiverType,
        );
    }
}

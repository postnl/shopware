<?php

declare(strict_types=1);

namespace Postnl\Sdk\Service\ShipmentDelivery\V4\Request;

use InvalidArgumentException;
use Postnl\Sdk\Data\DataInterface;
use Postnl\Sdk\RequestData\V4\Address;

final readonly class Sender implements DataInterface
{
    public function __construct(
        public string $customerNumber,
        public string $customerCode,
        public Address $address,
    ) {
        if (empty($customerNumber)) {
            throw new InvalidArgumentException('Missing customerNumber');
        }

        if (empty($customerCode)) {
            throw new InvalidArgumentException('Missing customerCode');
        }
    }

    public function toArray(): array
    {
        return [
            'customerNumber' => $this->customerNumber,
            'customerCode'   => $this->customerCode,
            'address'        => $this->address->toArray(),
        ];
    }

    public static function fromArray(array $data): self
    {
        $customerNumber = $data['customerNumber'] ?? throw new InvalidArgumentException('Missing customerNumber');
        is_string($customerNumber) || throw new InvalidArgumentException('customerNumber must be a string');

        $customerCode = $data['customerCode'] ?? throw new InvalidArgumentException('Missing customerCode');
        is_string($customerCode) || throw new InvalidArgumentException('customerCode must be a string');

        $address = $data['address'] ?? throw new InvalidArgumentException('Missing address');

        return new self(
            customerNumber: $customerNumber,
            customerCode: $customerCode,
            address: Address::fromArray($address),
        );
    }
}

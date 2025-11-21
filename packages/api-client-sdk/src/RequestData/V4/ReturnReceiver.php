<?php

declare(strict_types=1);

namespace Postnl\Sdk\RequestData\V4;

use InvalidArgumentException;
use Postnl\Sdk\Data\DataInterface;

/**
 * Return Shipment Receiver (all scalars in ctor)
 *
 * Emits:
 * {
 *   "customerNumber": "...",
 *   "customerCode": "...",
 *   "address": { ... },
 * }
 */
final readonly class ReturnReceiver implements DataInterface
{
    public function __construct(
        public string $customerNumber,
        public string $customerCode,
        public Address $address
    ) {
        if ($this->customerNumber === '' || $this->customerCode === '') {
            throw new InvalidArgumentException('Customer number and customer code must be provided.');
        }
    }

    /**
     * @param array<string, mixed> $data
     * @return self
     * @throws InvalidArgumentException
     */
    public static function fromArray(array $data): self
    {
        if (!isset($data['customerNumber']) || !is_string($data['customerNumber'])) {
            throw new InvalidArgumentException('Customer number must be provided as a string.');
        }

        if (!isset($data['customerCode']) || !is_string($data['customerCode'])) {
            throw new InvalidArgumentException('Customer code must be provided as a string.');
        }

        if (!isset($data['address']) || !is_array($data['address'])) {
            throw new InvalidArgumentException('Address must be provided as an array.');
        }

        return new self(
            $data['customerNumber'],
            $data['customerCode'],
            Address::fromArray($data['address'])
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'customerNumber' => $this->customerNumber,
            'customerCode'   => $this->customerCode,
            'address'        => $this->address->toArray(),
        ];
    }
}

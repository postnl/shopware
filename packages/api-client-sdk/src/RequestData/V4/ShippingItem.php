<?php

declare(strict_types=1);

namespace Postnl\Sdk\RequestData\V4;

use InvalidArgumentException;
use Postnl\Sdk\Data\DataInterface;

final readonly class ShippingItem implements DataInterface
{
    public function __construct(
        public string $barcode,
        public CustomerReferences $customerReferences,
        public ?Dimensions $dimensions = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     * @return self
     * @throws InvalidArgumentException
     */
    public static function fromArray(array $data): self
    {
        if (!isset($data['barcode']) || !is_string($data['barcode'])) {
            throw new InvalidArgumentException('Barcode must be provided as a string.');
        }

        if (!isset($data['customerReferences']) || !is_array($data['customerReferences'])) {
            throw new InvalidArgumentException('Customer references must be provided as an array.');
        }

        $dimensions = isset($data['dimensions']) && is_array($data['dimensions'])
            ? Dimensions::fromArray($data['dimensions'])
            : null;

        return new self(
            barcode: $data['barcode'],
            customerReferences: CustomerReferences::fromArray($data['customerReferences']),
            dimensions: $dimensions
        );
    }

    /**
     * @inheritDoc
     */
    public function toArray(): array
    {
        return array_filter([
            'barcode'            => $this->barcode,
            'customerReferences' => $this->customerReferences->toArray(),
            'dimensions'         => $this->dimensions?->toArray(),
        ], static fn($value) => $value !== null);
    }
}

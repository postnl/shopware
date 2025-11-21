<?php

declare(strict_types=1);

namespace Postnl\Sdk\RequestData\V4;

use InvalidArgumentException;
use Postnl\Sdk\Data\DataInterface;

class CustomerReferences implements DataInterface
{
    public function __construct(
        public string $shipmentReference = 'shipmentReference',
        public string $costCenter = 'costCenter',
        public ?string $returnReference = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $shipmentReference = $data['shipmentReference'] ?? 'shipmentReference';

        if (!is_string($shipmentReference)) {
            throw new InvalidArgumentException('Shipment reference must be a string.');
        }

        $costCenter = $data['costCenter'] ?? 'costCenter';
        if (!is_string($costCenter)) {
            throw new InvalidArgumentException('Cost center must be a string.');
        }

        $returnReference = $data['returnReference'] ?? null;
        if ($returnReference !== null && !is_string($returnReference)) {
            throw new InvalidArgumentException('Return reference must be a string or null.');
        }

        return new self(
            shipmentReference: $shipmentReference,
            costCenter: $costCenter,
            returnReference: $returnReference
        );
    }

    /**
     * @inheritDoc
     */
    public function toArray(): array
    {
        return array_filter([
            'shipmentReference' => $this->shipmentReference,
            'costCenter'        => $this->costCenter,
            'returnReference'   => $this->returnReference,
        ], static fn($value) => $value !== null);
    }
}

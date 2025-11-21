<?php

declare(strict_types=1);

namespace Postnl\Sdk\RequestData\V4;

use InvalidArgumentException;
use Postnl\Sdk\Data\DataInterface;
use Postnl\Sdk\Enums\LabelType;

readonly class ReturnOptions implements DataInterface
{
    private const VALUABLE_RETURN_DEFAULT = false;
    private const RETURN_PERIOD_DEFAULT   = 20;

    public function __construct(
        // The number of days the shipment can be returned to the sender
        public int $returnPeriod = self::RETURN_PERIOD_DEFAULT,
        // Specifies whether or not the return is valuable
        public bool $valuableReturn = self::VALUABLE_RETURN_DEFAULT,
        // When a printed label accompanies the shipment for possible returns: Label-In-Box
        public ?LabelType $labelType = null,
        public ?string $returnBarcode = null,
        public ?Address $returnAddress = null,
    ) {
        if ($this->returnPeriod < 0) {
            throw new InvalidArgumentException(
                'Return period cannot be negative.'
            );
        }
    }

    /**
     * @param array<string, mixed> $data
     * @return self
     * @throws InvalidArgumentException
     */
    public static function fromArray(array $data): self
    {
        $returnPeriod = $data['returnPeriod'] ?? self::RETURN_PERIOD_DEFAULT;
        if (!is_int($returnPeriod)) {
            throw new InvalidArgumentException('Return period must be an integer.');
        }

        $valuableReturn = $data['valuableReturn'] ?? self::VALUABLE_RETURN_DEFAULT;
        if (!is_bool($valuableReturn)) {
            throw new InvalidArgumentException('Valuable return must be a boolean.');
        }

        return new self(
            returnPeriod: $returnPeriod,
            valuableReturn: $valuableReturn,
            labelType: $data['labelType'] ?? null,
            returnBarcode: $data['returnBarcode'] ?? null,
            returnAddress: $data['returnAddress'] ?? null,
        );
    }

    /**
     * @inheritDoc
     */
    public function toArray(): array
    {
        return array_filter([
            'returnPeriod'   => $this->returnPeriod,
            'valuableReturn' => $this->valuableReturn,
            'labelType'      => $this->labelType?->value,
            'returnBarcode'  => $this->returnBarcode,
            'returnAddress'  => $this->returnAddress?->toArray(),
        ], static fn($value) => $value !== null);
    }
}

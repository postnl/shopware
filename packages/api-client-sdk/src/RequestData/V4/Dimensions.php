<?php

declare(strict_types=1);

namespace Postnl\Sdk\RequestData\V4;

use Postnl\Sdk\Data\DataInterface;

/**
 * Optional dimensions of the parcel:
 * The Product defines the dimensions of the object actually being shipped.
 * Different measurement may result in different invoices sent, therefore it has value to keep both dimensions
 * @example
 * $dimensions = new Dimensions(
 *     lengthCm: 30,
 *     widthCm: 20,
 *     heightCm: 10
 * );
 */
final readonly class Dimensions implements DataInterface
{
    /**
     * @param int<0, max> $lengthCm
     * @param int<0, max> $widthCm
     * @param int<0, max> $weightGr
     * @param int<0, max> $heightCm
     * @param int<0, max> $volumeCm3
     */
    public function __construct(
        public int $lengthCm = 0,
        public int $widthCm = 0,
        public int $weightGr = 0,
        public int $heightCm = 0,
        public int $volumeCm3 = 0,
    ) {
    }

    /**
     * @return array{length: int, width: int, weight: int, height: int, volume: int}
     */
    public function toArray(): array
    {
        return [
            'length' => $this->lengthCm,
            'width'  => $this->widthCm,
            'weight' => $this->weightGr,
            'height' => $this->heightCm,
            'volume' => $this->volumeCm3,
        ];
    }

    /**
     * @param array<string, mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            lengthCm: is_int($data['length'] ?? null) ? $data['length'] : 0,
            widthCm: is_int($data['width'] ?? null) ? $data['width'] : 0,
            weightGr: is_int($data['weight'] ?? null) ? $data['weight'] : 0,
            heightCm: is_int($data['height'] ?? null) ? $data['height'] : 0,
            volumeCm3: is_int($data['volume'] ?? null) ? $data['volume'] : 0,
        );
    }
}

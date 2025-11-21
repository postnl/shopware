<?php

declare(strict_types=1);

namespace Postnl\Sdk\RequestData\V4;

use Postnl\Sdk\Data\DataInterface;

readonly class InternationalAddressData implements DataInterface
{
    public function __construct(
        public ?string $area = null,
        public ?string $buildingName = null,
        public ?string $doorcode = null,
        public ?string $floor = null,
        public ?string $region = null,
    ) {
    }

    /**
     * @inheritDoc
     */
    public static function fromArray(array $data): self
    {
        return new self(
            area: $data['area'] ?? null,
            buildingName: $data['buildingName'] ?? null,
            doorcode: $data['doorcode'] ?? null,
            floor: $data['floor'] ?? null,
            region: $data['region'] ?? null,
        );
    }

    /**
     * @inheritDoc
     */
    public function toArray(): array
    {
        return array_filter([
            'area'         => $this->area,
            'buildingName' => $this->buildingName,
            'doorcode'     => $this->doorcode,
            'floor'        => $this->floor,
            'region'       => $this->region,
        ], static fn($value) => $value !== null);
    }
}

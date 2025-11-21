<?php

declare(strict_types=1);

namespace Postnl\Sdk\ResponseData\V4;

use Postnl\Sdk\Data\DataInterface;

readonly class ProductService implements DataInterface
{
    /**
     * @param array<int|string, mixed> $services
     */
    public function __construct(
        public string $productData,
        public array $services = []
    ) {
    }

    /**
     * @return array{productData: string, services: array<int|string, mixed>}
     */
    public function toArray(): array
    {
        return [
            'productData' => $this->productData,
            'services'    => $this->services,
        ];
    }

    /**
     * @param array{productData?: string, services?: array<int|string, mixed>} $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            productData: $data['productData'] ?? '',
            services: $data['services'] ?? []
        );
    }
}

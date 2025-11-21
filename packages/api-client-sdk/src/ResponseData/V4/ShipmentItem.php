<?php

declare(strict_types=1);

namespace Postnl\Sdk\ResponseData\V4;

use Postnl\Sdk\Data\DataInterface;

readonly class ShipmentItem implements DataInterface
{
    /**
     * @param string $shipmentReference
     * @param Label $label
     * @param string $barcode
     * @param ProductService $productService
     */
    public function __construct(
        public string $shipmentReference,
        public Label $label,
        public string $barcode,
        public ProductService $productService
    ) {
    }

    /**
     * @return array{
     *     barcode: string,
     *     shipmentReference: string,
     *     label: array{content: string, outputType: string, labelType: string},
     *     productService: array{productData: string, services: array<int|string, mixed>}
     * }
     */
    public function toArray(): array
    {
        return [
            'barcode'           => $this->barcode,
            'shipmentReference' => $this->shipmentReference,
            'label'             => $this->label->toArray(),
            'productService'    => $this->productService->toArray(),
        ];
    }

    /**
     * @param array{
     *     shipmentReference?: string,
     *     label?: array{content?: string, outputType?: string, labelType?: string},
     *     barcode?: string,
     *     productService?: array{productData?: string, services?: array<int|string, mixed>}
     * } $data
     * @throws \InvalidArgumentException
     */
    public static function fromArray(array $data): self
    {
        return new self(
            shipmentReference: $data['shipmentReference'] ?? '',
            label: Label::fromArray($data['label'] ?? []),
            barcode: $data['barcode'] ?? '',
            productService: ProductService::fromArray($data['productService'] ?? [])
        );
    }
}

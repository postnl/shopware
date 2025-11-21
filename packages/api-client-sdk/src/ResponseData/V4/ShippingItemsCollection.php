<?php

declare(strict_types=1);

namespace Postnl\Sdk\ResponseData\V4;

use ArrayIterator;
use Countable;
use InvalidArgumentException;
use IteratorAggregate;
use JsonSerializable;

/**
 * Immutable collection for ShipmentItem objects
 * @template-implements IteratorAggregate<int, ShipmentItem>
 */
final readonly class ShippingItemsCollection implements IteratorAggregate, Countable, JsonSerializable
{
    /**
     * @var ShipmentItem[]
     */
    private array $items;

    /**
     * @param ShipmentItem[] $items
     */
    public function __construct(array $items = [])
    {
        $validatedItems = [];

        foreach ($items as $item) {
            if (!$item instanceof ShipmentItem) {
                throw new InvalidArgumentException('All items must be instances of ShipmentItem');
            }

            $validatedItems[] = $item;
        }

        $this->items = $validatedItems;
    }

    /**
     * Create collection from decoded JSON array
     * @param array<int, array{
     *     shipmentReference: string,
     *     label: array{content: string, outputType: string, labelType: string},
     *     barcode: string,
     *     productService: array{productData: string, services?: array<int|string, mixed>}
     * }> $data
     */
    public static function fromArray(array $data): self
    {
        $items = [];

        foreach ($data as $itemData) {
            $label = new Label(
                content: $itemData['label']['content'],
                outputType: $itemData['label']['outputType'],
                labelType: $itemData['label']['labelType']
            );

            $productService = new ProductService(
                productData: $itemData['productService']['productData'],
                services: $itemData['productService']['services'] ?? []
            );

            $items[] = new ShipmentItem(
                shipmentReference: $itemData['shipmentReference'],
                label: $label,
                barcode: $itemData['barcode'],
                productService: $productService
            );
        }

        return new self($items);
    }

    /**
     * Get item by index
     */
    public function get(int $index): ?ShipmentItem
    {
        return $this->items[$index] ?? null;
    }

    /**
     * Get all items
     * @return ShipmentItem[]
     */
    public function all(): array
    {
        return $this->items;
    }

    /**
     * Find first item matching the callback
     * @param callable(ShipmentItem): bool $callback
     */
    public function find(callable $callback): ?ShipmentItem
    {
        foreach ($this->items as $item) {
            if ($callback($item)) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Filter items - returns new collection
     * @param callable(ShipmentItem): bool $callback
     */
    public function filter(callable $callback): self
    {
        return new self(array_filter($this->items, $callback));
    }

    /**
     * Map over items
     * @template T
     * @param callable(ShipmentItem): T $callback
     * @return array<T>
     */
    public function map(callable $callback): array
    {
        return array_map($callback, $this->items);
    }

    /**
     * Check if any item matches the callback
     * @param callable(ShipmentItem): bool $callback
     */
    public function some(callable $callback): bool
    {
        foreach ($this->items as $item) {
            if ($callback($item)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if all items match the callback
     * @param callable(ShipmentItem): bool $callback
     */
    public function every(callable $callback): bool
    {
        foreach ($this->items as $item) {
            if (!$callback($item)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get first item or null
     */
    public function first(): ?ShipmentItem
    {
        return $this->items[0] ?? null;
    }

    /**
     * Get last item or null
     */
    public function last(): ?ShipmentItem
    {
        $count = $this->count();

        return $count > 0 ? $this->items[$count - 1] : null;
    }

    /**
     * Check if collection is empty
     */
    public function isEmpty(): bool
    {
        return $this->count() === 0;
    }

    /**
     * @return ArrayIterator<int, ShipmentItem>
     */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->items);
    }

    public function count(): int
    {
        return count($this->items);
    }

    /**
     * @return array<int, array{
     *     shipmentReference: string,
     *     label: array{content: string, outputType: string, labelType: string},
     *     barcode: string,
     *     productService: array{productData: string, services: array<int|string, mixed>}
     * }>
     */
    public function jsonSerialize(): array
    {
        return array_map(
            static fn(ShipmentItem $shipment) => [
                'shipmentReference' => $shipment->shipmentReference,
                'label'             => [
                    'content'    => $shipment->label->content,
                    'outputType' => $shipment->label->outputType,
                    'labelType'  => $shipment->label->labelType,
                ],
                'barcode'           => $shipment->barcode,
                'productService'    => [
                    'productData' => $shipment->productService->productData,
                    'services'    => $shipment->productService->services,
                ],
            ],
            $this->items
        );
    }
}

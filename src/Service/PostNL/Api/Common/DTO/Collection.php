<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\DTO;

/**
 * @template TElement
 *
 * @implements \IteratorAggregate<array-key, TElement>
 */
abstract class Collection extends DataTransferObject implements \IteratorAggregate, \Countable
{
    /**
     * @var array<array-key, TElement>
     */
    protected array $items = [];

    /**
     * @param iterable<TElement> $items
     */
    public function __construct(iterable $items = [])
    {
        foreach ($items as $key => $item) {
            $this->set($key, $item);
        }
    }

    /**
     * @param TElement $item
     */
    public function add($item): void
    {
        $this->validateType($item);

        $this->items[] = $item;
    }

    /**
     * @param array-key|null $key
     * @param TElement       $item
     */
    public function set($key, $item): void
    {
        $this->validateType($item);

        if ($key === null) {
            $this->items[] = $item;
        } else {
            $this->items[$key] = $item;
        }
    }

    /**
     * @param array-key $key
     *
     * @return TElement|null
     */
    public function get($key)
    {
        if ($this->has($key)) {
            return $this->items[$key];
        }

        return null;
    }

    public function clear(): void
    {
        $this->items = [];
    }

    /**
     * @phpstan-impure
     */
    public function count(): int
    {
        return \count($this->items);
    }

    /**
     * @return list<array-key>
     */
    public function getKeys(): array
    {
        return array_keys($this->items);
    }

    /**
     * @param array-key $key
     */
    public function has($key): bool
    {
        return \array_key_exists($key, $this->items);
    }

    /**
     * @return array<array-key, mixed>
     */
    public function map(\Closure $closure): array
    {
        return array_map($closure, $this->items);
    }

    /**
     * @param mixed|null $initial
     *
     * @return mixed|null
     */
    public function reduce(\Closure $closure, $initial = null)
    {
        return array_reduce($this->items, $closure, $initial);
    }

    /**
     * @return array<array-key, mixed>
     */
    public function fmap(\Closure $closure): array
    {
        return array_filter($this->map($closure));
    }

    public function sort(\Closure $closure): void
    {
        uasort($this->items, $closure);
    }

    /**
     * @param class-string $class
     */
    public function filterInstance(string $class): static
    {
        return $this->filter(static function ($item) use ($class) {
            return $item instanceof $class;
        });
    }

    public function filter(\Closure $closure): static
    {
        return $this->createNew(array_filter($this->items, $closure));
    }

    public function slice(int $offset, ?int $length = null): static
    {
        return $this->createNew(\array_slice($this->items, $offset, $length, true));
    }

    /**
     * @return array<TElement>
     */
    public function getItems(): array
    {
        return $this->items;
    }

    public function jsonSerialize(): array
    {
        return array_values($this->items);
    }

    /**
     * @return TElement|null
     */
    public function first()
    {
        return $this->items[array_key_first($this->items)] ?? null;
    }

    /**
     * @return TElement|null
     */
    public function firstWhere(\Closure $closure)
    {
        foreach ($this->items as $item) {
            if ($closure($item)) {
                return $item;
            }
        }

        return null;
    }

    public function any(\Closure $closure): bool
    {
        foreach ($this->items as $item) {
            if ($closure($item)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return TElement|null
     */
    public function getAt(int $position)
    {
        return array_values($this->items)[$position] ?? null;
    }

    /**
     * @return TElement|null
     */
    public function last()
    {
        return $this->items[array_key_last($this->items)] ?? null;
    }

    /**
     * @return TElement|null
     */
    public function lastWhere(\Closure $closure)
    {
        foreach (array_reverse($this->items, true) as $item) {
            if ($closure($item)) {
                return $item;
            }
        }

        return null;
    }

    /**
     * @param array-key $key
     */
    public function remove($key): void
    {
        unset($this->items[$key]);
    }

    /**
     * @return \Traversable<TElement>
     */
    public function getIterator(): \Traversable
    {
        yield from $this->items;
    }

    /**
     * @return class-string<TElement>|null
     */
    protected function getExpectedClass(): ?string
    {
        return null;
    }

    /**
     * @param iterable<TElement> $items
     */
    protected function createNew(iterable $items = []): static
    {
        return new static($items);
    }

    /**
     * @param TElement $item
     */
    protected function validateType($item): void
    {
        $expectedClass = $this->getExpectedClass();
        if ($expectedClass === null) {
            return;
        }

        if (!$item instanceof $expectedClass) {
            throw new \Exception(sprintf('Expected item of type %s, got %s', $expectedClass, get_class($item)));
        }
    }
}
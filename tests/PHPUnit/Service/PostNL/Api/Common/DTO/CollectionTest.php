<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\DTO;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Collection;

#[CoversClass(Collection::class)]
class CollectionTest extends TestCase
{
    private function createConcreteCollection(iterable $items = []): Collection
    {
        return new class($items) extends Collection {};
    }

    public function testConstructAndCount(): void
    {
        $collection = $this->createConcreteCollection(['a', 'b', 'c']);
        $this->assertCount(3, $collection);
        $this->assertSame(3, $collection->count());
        $this->assertSame(['a', 'b', 'c'], $collection->getItems());
    }

    public function testAddAndSetAndGet(): void
    {
        $collection = $this->createConcreteCollection();
        $collection->add('item1');
        $collection->set('key2', 'item2');
        $collection->set(null, 'item3');

        $this->assertTrue($collection->has('key2'));
        $this->assertFalse($collection->has('key3'));
        $this->assertSame('item1', $collection->first());
        $this->assertSame('item2', $collection->get('key2'));
        $this->assertSame('item3', $collection->last());
        $this->assertNull($collection->get('non_existent'));
    }

    public function testClearAndRemove(): void
    {
        $collection = $this->createConcreteCollection(['k1' => 'v1', 'k2' => 'v2']);
        $collection->remove('k1');
        $this->assertFalse($collection->has('k1'));
        $this->assertTrue($collection->has('k2'));

        $collection->clear();
        $this->assertCount(0, $collection);
    }

    public function testGetKeys(): void
    {
        $collection = $this->createConcreteCollection(['k1' => 'v1', 'k2' => 'v2']);
        $this->assertSame(['k1', 'k2'], $collection->getKeys());
    }

    public function testMapAndReduceAndFmap(): void
    {
        $collection = $this->createConcreteCollection([1, 2, 3]);
        $mapped = $collection->map(fn(int $v) => $v * 2);
        $this->assertSame([2, 4, 6], $mapped);

        $reduced = $collection->reduce(fn(int $carry, int $item) => $carry + $item, 0);
        $this->assertSame(6, $reduced);

        $fmapped = $collection->fmap(fn(int $v) => $v > 1 ? $v * 10 : 0);
        $this->assertSame([1 => 20, 2 => 30], $fmapped);
    }

    public function testFilterAndFilterInstance(): void
    {
        $std1 = new \stdClass();
        $std1->name = 'one';
        $std2 = new \stdClass();
        $std2->name = 'two';
        $arr = ['string', $std1, 123, $std2];

        $collection = $this->createConcreteCollection($arr);
        $filtered = $collection->filter(fn($item) => is_object($item));
        $this->assertCount(2, $filtered);

        $instanceFiltered = $collection->filterInstance(\stdClass::class);
        $this->assertCount(2, $instanceFiltered);
    }

    public function testSliceAndSort(): void
    {
        $collection = $this->createConcreteCollection(['a' => 3, 'b' => 1, 'c' => 2]);
        $collection->sort(fn(int $a, int $b) => $a <=> $b);
        $this->assertSame([1, 2, 3], array_values($collection->getItems()));

        $sliced = $collection->slice(1, 2);
        $this->assertSame([2, 3], array_values($sliced->getItems()));
    }

    public function testFirstLastFirstWhereLastWhereAnyGetAt(): void
    {
        $collection = $this->createConcreteCollection([10, 20, 30, 40]);
        $this->assertSame(10, $collection->first());
        $this->assertSame(40, $collection->last());

        $this->assertSame(30, $collection->firstWhere(fn(int $v) => $v > 25));
        $this->assertNull($collection->firstWhere(fn(int $v) => $v > 100));

        $this->assertSame(40, $collection->lastWhere(fn(int $v) => $v > 25));
        $this->assertNull($collection->lastWhere(fn(int $v) => $v > 100));

        $this->assertTrue($collection->any(fn(int $v) => $v === 30));
        $this->assertFalse($collection->any(fn(int $v) => $v === 99));

        $this->assertSame(20, $collection->getAt(1));
        $this->assertNull($collection->getAt(10));
    }

    public function testEmptyFirstLast(): void
    {
        $collection = $this->createConcreteCollection();
        $this->assertNull($collection->first());
        $this->assertNull($collection->last());
    }

    public function testIteratorAndJsonSerialize(): void
    {
        $collection = $this->createConcreteCollection(['a' => 1, 'b' => 2]);
        $this->assertInstanceOf(\Traversable::class, $collection->getIterator());
        $this->assertSame([1, 2], $collection->jsonSerialize());
    }

    public function testDefaultExpectedClassIsNull(): void
    {
        $collection = $this->createConcreteCollection();
        $ref = new \ReflectionMethod($collection, 'getExpectedClass');
        $ref->setAccessible(true);
        $this->assertNull($ref->invoke($collection));
    }

    public function testCreateNew(): void
    {
        $collection = $this->createConcreteCollection(['a', 'b']);
        $ref = new \ReflectionMethod($collection, 'createNew');
        $ref->setAccessible(true);
        /** @var Collection $new */
        $new = $ref->invoke($collection, ['c', 'd']);
        $this->assertSame(['c', 'd'], $new->getItems());
    }

    public function testValidateTypePassesForValidInstance(): void
    {
        $typedCollectionClass = new class extends Collection {
            protected function getExpectedClass(): ?string
            {
                return \stdClass::class;
            }
        };

        $item = new \stdClass();
        $typedCollectionClass->add($item);
        $this->assertCount(1, $typedCollectionClass);
    }

    public function testValidateTypeThrowsExceptionForInvalidInstance(): void
    {
        $typedCollectionClass = new class extends Collection {
            protected function getExpectedClass(): ?string
            {
                return \stdClass::class;
            }
        };

        $this->expectException(\Exception::class);
        $typedCollectionClass->add(new \DateTime());
    }
}

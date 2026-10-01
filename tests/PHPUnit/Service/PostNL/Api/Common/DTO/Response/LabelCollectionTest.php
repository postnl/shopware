<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\DTO\Response;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Collection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\LabelCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\LabelDTO;

#[CoversClass(LabelCollection::class)]
#[UsesClass(Collection::class)]
#[UsesClass(LabelDTO::class)]
class LabelCollectionTest extends TestCase
{
    public function testAddAndTypeValidation(): void
    {
        $collection = new LabelCollection();
        $label = new LabelDTO(barcode: '3S123456');

        $collection->add($label);
        $this->assertCount(1, $collection);
        $this->assertSame($label, $collection->first());
    }

    public function testInvalidTypeThrowsException(): void
    {
        $collection = new LabelCollection();
        $this->expectException(\Throwable::class);
        $collection->add('invalid');
    }
}

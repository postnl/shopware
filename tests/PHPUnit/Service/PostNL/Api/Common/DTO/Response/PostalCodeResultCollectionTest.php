<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\DTO\Response;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Collection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\PostalCodeResultCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\PostalCodeResultDTO;

#[CoversClass(PostalCodeResultCollection::class)]
#[UsesClass(Collection::class)]
#[UsesClass(PostalCodeResultDTO::class)]
#[UsesClass(AddressDTO::class)]
class PostalCodeResultCollectionTest extends TestCase
{
    public function testCollection(): void
    {
        $item = new PostalCodeResultDTO(countryIso: 'NL', postalCode: '1000AA', street: 'Street', houseNumber: '1');
        $collection = new PostalCodeResultCollection([$item]);

        $this->assertCount(1, $collection);
        $this->assertSame($item, $collection->first());
    }

    public function testAddInvalidTypeThrowsException(): void
    {
        $this->expectException(\Exception::class);

        /** @phpstan-ignore-next-line */
        new PostalCodeResultCollection([new \stdClass()]);
    }
}

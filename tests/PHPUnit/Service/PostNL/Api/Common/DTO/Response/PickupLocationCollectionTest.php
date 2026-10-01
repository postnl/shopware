<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\DTO\Response;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Collection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\PickupLocationCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\PickupLocationDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\SustainabilityDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\PickupLocationType;

#[CoversClass(PickupLocationCollection::class)]
#[UsesClass(Collection::class)]
#[UsesClass(AddressDTO::class)]
#[UsesClass(PickupLocationDTO::class)]
#[UsesClass(SustainabilityDTO::class)]
#[UsesClass(PickupLocationType::class)]
class PickupLocationCollectionTest extends TestCase
{
    public function testAddAndTypeValidation(): void
    {
        $collection = new PickupLocationCollection();
        $location = new PickupLocationDTO(
            id: 'LOC-1',
            name: 'Albert Heijn',
            locationType: PickupLocationType::Retail,
            address: new AddressDTO(countryIso: 'NL'),
            distance: 500,
            latitude: 52.37,
            longitude: 4.89,
            sustainability: new SustainabilityDTO('01', 'Green')
        );

        $collection->add($location);
        $this->assertCount(1, $collection);
        $this->assertSame($location, $collection->first());
    }

    public function testInvalidTypeThrowsException(): void
    {
        $collection = new PickupLocationCollection();
        $this->expectException(\Throwable::class);
        $collection->add('invalid');
    }
}

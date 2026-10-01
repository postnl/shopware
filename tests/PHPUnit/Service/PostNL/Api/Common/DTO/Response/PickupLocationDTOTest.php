<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\DTO\Response;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\PickupLocationDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\SustainabilityDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\PickupLocationType;

#[CoversClass(PickupLocationDTO::class)]
#[UsesClass(AddressDTO::class)]
#[UsesClass(SustainabilityDTO::class)]
#[UsesClass(PickupLocationType::class)]
class PickupLocationDTOTest extends TestCase
{
    public function testGetters(): void
    {
        $address = new AddressDTO(
            countryIso: 'NL',
            postalCode: '1012AB',
            street: 'Damrak',
            houseNumber: '1',
            city: 'Amsterdam'
        );
        $sustainability = new SustainabilityDTO('02', 'Eco score');

        $dto = new PickupLocationDTO(
            id: 'LOC-1234',
            name: 'PostNL Point',
            locationType: PickupLocationType::Retail,
            address: $address,
            distance: 1200,
            latitude: 52.373,
            longitude: 4.892,
            sustainability: $sustainability
        );

        $this->assertSame('LOC-1234', $dto->getId());
        $this->assertSame('PostNL Point', $dto->getName());
        $this->assertSame(PickupLocationType::Retail, $dto->getLocationType());
        $this->assertSame($address, $dto->getAddress());
        $this->assertSame(1200, $dto->getDistance());
        $this->assertSame(52.373, $dto->getLatitude());
        $this->assertSame(4.892, $dto->getLongitude());
        $this->assertSame($sustainability, $dto->getSustainability());
    }
}

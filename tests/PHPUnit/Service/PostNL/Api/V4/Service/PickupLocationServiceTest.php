<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\V4\Service;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Postnl\Sdk\Enums\Payload\Country;
use Postnl\Sdk\Enums\Payload\PickUpLocationType as PostnlPickUpLocationType;
use Postnl\Sdk\Exception\PostnlExceptionInterface;
use Postnl\Sdk\Service\PickupLocations\PickupLocationsServiceInterface;
use Postnl\Sdk\Service\PickupLocations\Response\PickUpLocationsCollection;
use Postnl\Sdk\Service\PickupLocations\Response\PickUpLocationsResponseInterface;
use PostNL\Shopware6\PHPUnit\Service\PostNL\Api\V4\PostnlClientTestHelper;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Collection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentDateDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\PickupLocationCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\PickupLocationDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\SustainabilityDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\PickupLocationType;
use PostNL\Shopware6\Service\PostNL\Api\V4\Service\PickupLocationService;
use Psr\Log\NullLogger;

#[CoversClass(PickupLocationService::class)]
#[UsesClass(AddressDTO::class)]
#[UsesClass(ShipmentDateDTO::class)]
#[UsesClass(PickupLocationDTO::class)]
#[UsesClass(PickupLocationCollection::class)]
#[UsesClass(SustainabilityDTO::class)]
#[UsesClass(PickupLocationType::class)]
#[UsesClass(Collection::class)]
class PickupLocationServiceTest extends TestCase
{
    use PostnlClientTestHelper;

    public function testBuildRequest(): void
    {
        $client = $this->createPostnlClient();
        $service = new PickupLocationService($client, new NullLogger());

        $recipient = new AddressDTO(countryIso: 'NL', postalCode: '1000AA');
        $deliveryDate = new \DateTimeImmutable('2026-10-02');
        $shipmentDateDTO = new ShipmentDateDTO(
            cutoffTime: '17:00:00',
            handoverDays: [1, 2, 3],
            deliveryDate: $deliveryDate
        );

        $request = $service->buildRequest($recipient, $shipmentDateDTO);

        $this->assertNull($request->numberOfLocations);
        $this->assertEquals([
            PostnlPickUpLocationType::Retail,
            PostnlPickUpLocationType::ParcelLocker,
        ], $request->locationTypes);
        $this->assertSame(Country::NL, $request->receiverAddress->countryIso);
        $this->assertSame('1000AA', $request->receiverAddress->postalCode);
        $this->assertSame('2026-10-02', $request->pickupDate);
    }

    public function testGetPickupLocationsHandlesException(): void
    {
        $exception = new class('API error') extends \Exception implements PostnlExceptionInterface {};

        $pickupService = $this->createStub(PickupLocationsServiceInterface::class);
        $pickupService->method('nearAddress')->willThrowException($exception);

        $client = $this->createPostnlClient([
            PickupLocationsServiceInterface::class => $pickupService,
        ]);
        $service = new PickupLocationService($client, new NullLogger());

        $recipient = new AddressDTO(countryIso: 'NL', postalCode: '1000AA');
        $shipmentDateDTO = new ShipmentDateDTO(
            cutoffTime: '17:00:00',
            handoverDays: [1, 2, 3],
            deliveryDate: new \DateTimeImmutable('2026-10-02')
        );

        $collection = $service->getPickupLocations($recipient, $shipmentDateDTO);

        $this->assertCount(0, $collection);
    }

    public function testGetPickupLocationsTransformResponse(): void
    {
        $locRetail = (object)[
            'pickupLocationId' => 'LOC-RETAIL',
            'name' => 'AH Store',
            'locationType' => PostnlPickUpLocationType::Retail->value,
            'address' => (object)[
                'countryIso' => Country::NL,
                'postalCode' => '1000AA',
                'street' => 'Hoofdstraat',
                'houseNumber' => '10',
                'houseNumberAddition' => 'A',
                'city' => 'Amsterdam',
                'companyName' => 'AH',
                'departmentName' => 'Desk',
            ],
            'distance' => 350,
            'coordinates' => (object)[
                'latitude' => 52.3702,
                'longitude' => 4.8951,
            ],
            'sustainability' => (object)[
                'code' => '01',
                'description' => 'Green',
            ],
        ];

        $locLocker = (object)[
            'pickupLocationId' => 'LOC-LOCKER',
            'name' => 'PBA Locker',
            'locationType' => PostnlPickUpLocationType::ParcelLocker->value,
            'address' => (object)[
                'countryIso' => Country::NL,
                'postalCode' => '1000AB',
                'street' => 'Pakketstraat',
                'houseNumber' => '20',
                'houseNumberAddition' => 'PBA',
                'city' => 'Amsterdam',
                'companyName' => null,
                'departmentName' => null,
            ],
            'distance' => 600,
            'coordinates' => (object)[
                'latitude' => 52.3800,
                'longitude' => 4.9000,
            ],
            'sustainability' => (object)[
                'code' => '02',
                'description' => 'Neutral',
            ],
        ];

        $locationsCollection = $this->createSdkCollection(PickUpLocationsCollection::class, [$locRetail, $locLocker]);

        $response = $this->createStub(PickUpLocationsResponseInterface::class);
        $response->method('locations')->willReturn($locationsCollection);

        $pickupService = $this->createStub(PickupLocationsServiceInterface::class);
        $pickupService->method('nearAddress')->willReturn($response);

        $client = $this->createPostnlClient([
            PickupLocationsServiceInterface::class => $pickupService,
        ]);
        $service = new PickupLocationService($client, new NullLogger());

        $recipient = new AddressDTO(countryIso: 'NL', postalCode: '1000AA');
        $shipmentDateDTO = new ShipmentDateDTO(
            cutoffTime: '17:00:00',
            handoverDays: [1, 2, 3],
            deliveryDate: new \DateTimeImmutable('2026-10-02')
        );

        $collection = $service->getPickupLocations($recipient, $shipmentDateDTO);

        $this->assertCount(2, $collection);

        $first = $collection->first();
        $this->assertSame('LOC-RETAIL', $first->getId());
        $this->assertSame('AH Store', $first->getName());
        $this->assertSame(PickupLocationType::Retail, $first->getLocationType());
        $this->assertSame('A', $first->getAddress()->getHouseNumberAddition());
        $this->assertSame(350, $first->getDistance());
        $this->assertSame(52.3702, $first->getLatitude());
        $this->assertSame(4.8951, $first->getLongitude());
        $this->assertSame('01', $first->getSustainability()->getCode());

        $last = $collection->last();
        $this->assertSame('LOC-LOCKER', $last->getId());
        $this->assertSame(PickupLocationType::ParcelLocker, $last->getLocationType());
        $this->assertNull($last->getAddress()->getHouseNumberAddition());
        $this->assertSame(600, $last->getDistance());
    }
}

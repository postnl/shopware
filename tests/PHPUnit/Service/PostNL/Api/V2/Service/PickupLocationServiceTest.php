<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\V2\Service;

use Firstred\PostNL\Entity\Address;
use Firstred\PostNL\Entity\Request\GetNearestLocations;
use Firstred\PostNL\Entity\Response\GetLocationsResult;
use Firstred\PostNL\Entity\Response\GetNearestLocationsResponse;
use Firstred\PostNL\Entity\Response\ResponseLocation;
use Firstred\PostNL\Entity\Sustainability;
use Firstred\PostNL\PostNL;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Collection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentDateDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\PickupLocationCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\PickupLocationDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\SustainabilityDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\PickupLocationType;
use PostNL\Shopware6\Service\PostNL\Api\V2\Service\PickupLocationService;
use Psr\Log\NullLogger;

#[CoversClass(PickupLocationService::class)]
#[UsesClass(Collection::class)]
#[UsesClass(AddressDTO::class)]
#[UsesClass(ShipmentDateDTO::class)]
#[UsesClass(PickupLocationCollection::class)]
#[UsesClass(PickupLocationDTO::class)]
#[UsesClass(SustainabilityDTO::class)]
#[UsesClass(PickupLocationType::class)]
class PickupLocationServiceTest extends TestCase
{
    private PostNL $postNL;
    private PickupLocationService $service;

    protected function setUp(): void
    {
        $this->postNL = $this->createStub(PostNL::class);
        $this->service = new PickupLocationService($this->postNL, new NullLogger());
    }

    public function testBuildRequest(): void
    {
        $recipient = new AddressDTO(countryIso: 'NL', postalCode: '1000AA');
        $deliveryDate = new \DateTimeImmutable('2026-10-02');
        $shipmentDateDTO = new ShipmentDateDTO(
            cutoffTime: '17:00:00',
            handoverDays: [1, 2, 3],
            deliveryDate: $deliveryDate
        );

        $request = $this->service->buildRequest($recipient, $shipmentDateDTO);

        $this->assertInstanceOf(GetNearestLocations::class, $request);
        $this->assertSame('NL', $request->getCountrycode());
        $this->assertSame('1000AA', $request->getLocation()->getPostalcode());
        $this->assertSame($deliveryDate, $request->getLocation()->getDeliveryDate());
    }

    public function testGetPickupLocationsWithRetailAndPBA(): void
    {
        $addrRetail = new Address();
        $addrRetail->setCountrycode('NL');
        $addrRetail->setZipcode('1000AA');
        $addrRetail->setStreet('Hoofdstraat');
        $addrRetail->setHouseNr('10');
        $addrRetail->setHouseNrExt('A');
        $addrRetail->setCity('Amsterdam');
        $addrRetail->setCompanyName('AH');
        $addrRetail->setDepartment('Service Desk');

        $locRetail = new ResponseLocation();
        $locRetail->setLocationCode('LOC-RETAIL');
        $locRetail->setName('AH Store');
        $locRetail->setAddress($addrRetail);
        $locRetail->setDistance('350');
        $locRetail->setLatitude('52.3702');
        $locRetail->setLongitude('4.8951');
        $locRetail->setSustainability(new Sustainability(Code: '01', Description: 'Green'));

        $addrPBA = new Address();
        $addrPBA->setCountrycode('NL');
        $addrPBA->setZipcode('1000AB');
        $addrPBA->setStreet('Pakketstraat');
        $addrPBA->setHouseNr('20');
        $addrPBA->setHouseNrExt('PBA');
        $addrPBA->setCity('Amsterdam');

        $locPBA = new ResponseLocation();
        $locPBA->setLocationCode('LOC-PBA');
        $locPBA->setName('PBA Locker');
        $locPBA->setAddress($addrPBA);
        $locPBA->setDistance('600');
        $locPBA->setLatitude('52.3800');
        $locPBA->setLongitude('4.9000');
        $locPBA->setSustainability(new Sustainability(Code: '02', Description: 'Neutral'));

        $responseResult = new GetLocationsResult(ResponseLocation: [$locRetail, $locPBA]);
        $response = new GetNearestLocationsResponse(GetLocationsResult: $responseResult);

        $this->postNL->method('getNearestLocations')->willReturn($response);

        $recipient = new AddressDTO(countryIso: 'NL', postalCode: '1000AA');
        $shipmentDateDTO = new ShipmentDateDTO(
            cutoffTime: '17:00:00',
            handoverDays: [1, 2, 3],
            deliveryDate: new \DateTimeImmutable('2026-10-02')
        );

        $collection = $this->service->getPickupLocations($recipient, $shipmentDateDTO);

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
        $this->assertSame('LOC-PBA', $last->getId());
        $this->assertSame(PickupLocationType::ParcelLocker, $last->getLocationType());
        $this->assertNull($last->getAddress()->getHouseNumberAddition());
        $this->assertSame(600, $last->getDistance());
    }
}

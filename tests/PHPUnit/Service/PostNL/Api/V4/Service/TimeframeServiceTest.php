<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\V4\Service;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Postnl\Sdk\Enums\Payload\Country;
use Postnl\Sdk\Enums\Payload\DeliveryWindowService;
use Postnl\Sdk\Enums\Payload\ShipmentType;
use Postnl\Sdk\Service\Timeframes\Response\MultipleServicesTimeframeCollection;
use Postnl\Sdk\Service\Timeframes\Response\MultipleServicesTimeframeResponseInterface;
use Postnl\Sdk\Service\Timeframes\TimeframesServiceInterface;
use PostNL\Shopware6\PHPUnit\Service\PostNL\Api\V4\PostnlClientTestHelper;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Collection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentDateDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\SustainabilityDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\TimeframeCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\TimeframeDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\TimeSlotCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\TimeSlotDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\DeliveryWindow;
use PostNL\Shopware6\Service\PostNL\Api\V4\Service\TimeframeService;
use Psr\Log\NullLogger;

#[CoversClass(TimeframeService::class)]
#[UsesClass(AddressDTO::class)]
#[UsesClass(ShipmentDateDTO::class)]
#[UsesClass(TimeframeDTO::class)]
#[UsesClass(TimeSlotDTO::class)]
#[UsesClass(TimeframeCollection::class)]
#[UsesClass(TimeSlotCollection::class)]
#[UsesClass(SustainabilityDTO::class)]
#[UsesClass(DeliveryWindow::class)]
#[UsesClass(Collection::class)]
class TimeframeServiceTest extends TestCase
{
    use PostnlClientTestHelper;

    public function testBuildRequest(): void
    {
        $client = $this->createPostnlClient();
        $service = new TimeframeService($client, new NullLogger());

        $handoverDate = new \DateTimeImmutable('2026-10-01 10:00:00');
        $shipmentDateDTO = new ShipmentDateDTO(
            cutoffTime: '17:00:00',
            handoverDays: [1, 2, 3],
            deliveryWindows: [
                DeliveryWindow::DayTime,
                DeliveryWindow::Evening,
                DeliveryWindow::Guaranteed_1000,
                DeliveryWindow::Guaranteed_1200,
                DeliveryWindow::Guaranteed_1700,
            ],
            handoverDate: $handoverDate
        );
        $recipient = new AddressDTO(
            countryIso: 'NL',
            postalCode: '1000AA',
            fullAddress: 'Hoofdstraat 1',
            city: 'Amsterdam'
        );

        $reflection = new \ReflectionMethod($service, 'buildRequest');
        $reflection->setAccessible(true);
        $request = $reflection->invoke($service, $shipmentDateDTO, $recipient);

        $this->assertSame($handoverDate, $request->handoverDate);
        $this->assertSame(Country::NL, $request->receiverAddress->countryIso);
        $this->assertSame('1000AA', $request->receiverAddress->postalCode);
        $this->assertSame('Hoofdstraat 1', $request->receiverAddress->street);
        $this->assertSame('Amsterdam', $request->receiverAddress->city);
        $this->assertSame(ShipmentType::Parcel, $request->shipmentType);
        $this->assertSame(14, $request->numberOfDays);
        $this->assertSame([
            DeliveryWindowService::Daytime,
            DeliveryWindowService::Evening,
            DeliveryWindowService::GuaranteedBefore10,
            DeliveryWindowService::GuaranteedBefore12,
            DeliveryWindowService::GuaranteedBefore17,
        ], $request->services);
    }

    public function testGetTimeframesTransformResponseWithAvailableAndUnavailable(): void
    {
        $tfItem1 = (object)[
            'deliveryDate' => '2026-10-02',
            'service' => DeliveryWindowService::Daytime->value,
            'availability' => true,
            'timeFrame' => (object)[
                'from' => '09:00:00',
                'until' => '17:00:00',
            ],
            'sustainability' => (object)[
                'code' => '01',
                'description' => 'Green',
            ],
        ];

        $tfItem2 = (object)[
            'deliveryDate' => '2026-10-02',
            'service' => DeliveryWindowService::Evening->value,
            'availability' => false,
            'reason' => 'No evening delivery',
            'sustainability' => (object)[
                'code' => '02',
                'description' => 'Eco',
            ],
        ];

        $tfItem3 = (object)[
            'deliveryDate' => '2026-10-03',
            'service' => DeliveryWindowService::GuaranteedBefore10->value,
            'availability' => false,
            'reason' => 'Not available',
            'sustainability' => null,
        ];

        $timeframeCollection = $this->createSdkCollection(MultipleServicesTimeframeCollection::class, [$tfItem1, $tfItem2, $tfItem3]);

        $response = $this->createStub(MultipleServicesTimeframeResponseInterface::class);
        $response->method('timeframes')->willReturn($timeframeCollection);

        $timeframesService = $this->createStub(TimeframesServiceInterface::class);
        $timeframesService->method('forMultipleServices')->willReturn($response);

        $client = $this->createPostnlClient([
            TimeframesServiceInterface::class => $timeframesService,
        ]);
        $service = new TimeframeService($client, new NullLogger());

        $shipmentDateDTO = new ShipmentDateDTO(
            cutoffTime: '17:00:00',
            handoverDays: [1, 2, 3],
            deliveryDate: new \DateTimeImmutable('2026-10-02')
        );
        $recipient = new AddressDTO(countryIso: 'NL', postalCode: '1000AA');

        $collection = $service->getTimeframes($shipmentDateDTO, $recipient);

        $this->assertCount(2, $collection);

        $tfDay1 = $collection->get('2026-10-02');
        $this->assertNotNull($tfDay1);
        $this->assertTrue($tfDay1->hasAvailableSlots());
        $this->assertCount(2, $tfDay1->getTimeSlots());
        $this->assertCount(1, $tfDay1->getAvailableSlots());

        $tfDay2 = $collection->get('2026-10-03');
        $this->assertNotNull($tfDay2);
        $this->assertFalse($tfDay2->hasAvailableSlots());
        $this->assertCount(1, $tfDay2->getTimeSlots());

        $slot3 = $tfDay2->getTimeSlots()->first();
        $this->assertSame('00', $slot3->getSustainability()->getCode());
        $this->assertSame('Not available', $slot3->getSustainability()->getDescription());
    }
}

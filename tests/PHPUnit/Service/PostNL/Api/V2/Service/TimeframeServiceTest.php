<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\V2\Service;

use Firstred\PostNL\Entity\ReasonNoTimeframe;
use Firstred\PostNL\Entity\Request\GetTimeframes;
use Firstred\PostNL\Entity\Response\ResponseTimeframes;
use Firstred\PostNL\Entity\Sustainability;
use Firstred\PostNL\Entity\Timeframe;
use Firstred\PostNL\Entity\TimeframeTimeFrame;
use Firstred\PostNL\PostNL;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Collection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentDateDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\SustainabilityDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\TimeframeCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\TimeframeDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\TimeSlotCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\TimeSlotDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\DeliveryWindow;
use PostNL\Shopware6\Service\PostNL\Api\V2\Service\TimeframeService;
use Psr\Log\NullLogger;

#[CoversClass(TimeframeService::class)]
#[UsesClass(AddressDTO::class)]
#[UsesClass(ShipmentDateDTO::class)]
#[UsesClass(TimeframeDTO::class)]
#[UsesClass(TimeSlotDTO::class)]
#[UsesClass(SustainabilityDTO::class)]
#[UsesClass(TimeframeCollection::class)]
#[UsesClass(TimeSlotCollection::class)]
#[UsesClass(DeliveryWindow::class)]
#[UsesClass(Collection::class)]
class TimeframeServiceTest extends TestCase
{
    private PostNL $postNL;
    private TimeframeService $service;

    protected function setUp(): void
    {
        $this->postNL = $this->createStub(PostNL::class);
        $this->service = new TimeframeService($this->postNL, new NullLogger());
    }

    public function testBuildRequest(): void
    {
        $deliveryDate = new \DateTimeImmutable('2026-10-02');
        $shipmentDateDTO = new ShipmentDateDTO(
            cutoffTime: '17:00:00',
            handoverDays: [1, 2, 3, 7],
            deliveryWindows: [
                DeliveryWindow::DayTime,
                DeliveryWindow::Evening,
                DeliveryWindow::Guaranteed_1000,
                DeliveryWindow::Guaranteed_1200,
                DeliveryWindow::Guaranteed_1700,
            ],
            deliveryDate: $deliveryDate
        );
        $recipient = new AddressDTO(
            countryIso: 'NL',
            postalCode: '1000AA',
            fullAddress: 'Hoofdstraat 1',
            city: 'Amsterdam'
        );

        $reflection = new \ReflectionMethod($this->service, 'buildRequest');
        $reflection->setAccessible(true);
        /** @var GetTimeframes $request */
        $request = $reflection->invoke($this->service, $shipmentDateDTO, $recipient);

        $this->assertInstanceOf(GetTimeframes::class, $request);
        $timeframes = $request->getTimeframes();
        $this->assertCount(1, $timeframes);
        $tf = $timeframes[0];
        $this->assertSame('Amsterdam', $tf->getCity());
        $this->assertSame('NL', $tf->getCountryCode());
        $this->assertSame('1000AA', $tf->getPostalCode());
        $this->assertTrue($tf->getSundaySorting());
        $this->assertSame(['Daytime', 'Evening', 'Morning', 'Noon', 'Afternoon'], $tf->getOptions());
    }

    public function testGetTimeframesTransformResponseWithAvailableAndUnavailable(): void
    {
        $date1 = new \DateTime('2026-10-02 00:00:00', new \DateTimeZone('Europe/Amsterdam'));
        $reasonNoTimeframe = new ReasonNoTimeframe();
        $reasonNoTimeframe->setDate($date1);
        $reasonNoTimeframe->setDescription('Delivery not possible');
        $reasonNoTimeframe->setOptions(['Daytime', 'Evening']);
        $reasonNoTimeframe->setSustainability(new Sustainability(Code: '00', Description: 'None'));

        $date2 = new \DateTime('2026-10-03 00:00:00', new \DateTimeZone('Europe/Amsterdam'));
        $timeframeSlot1 = new TimeframeTimeFrame(
            From: '09:00:00',
            To: '12:00:00',
            Options: ['Daytime', 'Morning'],
            Sustainability: new Sustainability(Code: '01', Description: 'Green')
        );
        $timeframeSlot2 = new TimeframeTimeFrame(
            From: '18:00:00',
            To: '21:00:00',
            Options: ['Evening'],
            Sustainability: new Sustainability(Code: '02', Description: 'Eco')
        );
        $availableTimeframe = new Timeframe();
        $availableTimeframe->setDate($date2);
        $availableTimeframe->setTimeframes([$timeframeSlot1, $timeframeSlot2]);

        $response = new ResponseTimeframes(
            ReasonNoTimeframes: [$reasonNoTimeframe],
            Timeframes: [$availableTimeframe]
        );

        $this->postNL->method('getTimeframes')->willReturn($response);

        $shipmentDateDTO = new ShipmentDateDTO(
            cutoffTime: '17:00:00',
            handoverDays: [1, 2, 3],
            deliveryDate: new \DateTimeImmutable('2026-10-02')
        );
        $recipient = new AddressDTO(countryIso: 'NL', postalCode: '1000AA');

        $collection = $this->service->getTimeframes($shipmentDateDTO, $recipient);

        $this->assertCount(2, $collection);

        $tf1 = $collection->get('2026-10-02');
        $this->assertNotNull($tf1);
        $this->assertFalse($tf1->hasAvailableSlots());
        $this->assertCount(1, $tf1->getTimeSlots());

        $tf2 = $collection->get('2026-10-03');
        $this->assertNotNull($tf2);
        $this->assertTrue($tf2->hasAvailableSlots());
        $this->assertCount(2, $tf2->getTimeSlots());
        $this->assertCount(2, $tf2->getAvailableSlots());
    }
}

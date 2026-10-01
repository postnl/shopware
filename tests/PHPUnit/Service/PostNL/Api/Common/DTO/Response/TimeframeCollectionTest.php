<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\DTO\Response;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Collection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\SustainabilityDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\TimeframeCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\TimeframeDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\TimeSlotCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\TimeSlotDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\DeliveryWindow;

#[CoversClass(TimeframeCollection::class)]
#[UsesClass(Collection::class)]
#[UsesClass(TimeframeDTO::class)]
#[UsesClass(TimeSlotDTO::class)]
#[UsesClass(TimeSlotCollection::class)]
#[UsesClass(SustainabilityDTO::class)]
#[UsesClass(DeliveryWindow::class)]
class TimeframeCollectionTest extends TestCase
{
    public function testAddAndKeying(): void
    {
        $collection = new TimeframeCollection();
        $timeframe = new TimeframeDTO(new \DateTimeImmutable('2026-10-01 00:00:00'));

        $collection->add($timeframe);
        $this->assertCount(1, $collection);
        $this->assertTrue($collection->has('2026-10-01'));
        $this->assertSame($timeframe, $collection->get('2026-10-01'));
    }

    public function testSortByDate(): void
    {
        $collection = new TimeframeCollection();
        $tfLater = new TimeframeDTO(new \DateTimeImmutable('2026-10-05'));
        $tfEarlier = new TimeframeDTO(new \DateTimeImmutable('2026-10-02'));

        $collection->add($tfLater);
        $collection->add($tfEarlier);

        $collection->sortByDate();
        $this->assertSame($tfEarlier, $collection->first());
        $this->assertSame($tfLater, $collection->last());
    }

    public function testFilterAvailable(): void
    {
        $collection = new TimeframeCollection();

        $tfWithAvailable = new TimeframeDTO(new \DateTimeImmutable('2026-10-01'));
        $slotAvailable = new TimeSlotDTO(
            from: new \DateTimeImmutable('2026-10-01 10:00:00'),
            until: new \DateTimeImmutable('2026-10-01 12:00:00'),
            deliveryWindow: DeliveryWindow::DayTime,
            isAvailable: true,
            sustainability: new SustainabilityDTO('01', 'Eco')
        );
        $tfWithAvailable->addTimeslot($slotAvailable);

        $tfWithoutAvailable = new TimeframeDTO(new \DateTimeImmutable('2026-10-02'));
        $slotUnavailable = new TimeSlotDTO(
            from: new \DateTimeImmutable('2026-10-02 10:00:00'),
            until: new \DateTimeImmutable('2026-10-02 12:00:00'),
            deliveryWindow: DeliveryWindow::DayTime,
            isAvailable: false,
            unavailableReason: 'Closed',
            sustainability: new SustainabilityDTO('00', 'None')
        );
        $tfWithoutAvailable->addTimeslot($slotUnavailable);

        $collection->add($tfWithAvailable);
        $collection->add($tfWithoutAvailable);

        $filtered = $collection->filterAvailable();
        $this->assertCount(1, $filtered);
        $this->assertSame($tfWithAvailable->getDate(), $filtered->first()->getDate());
        $this->assertTrue($filtered->first()->hasAvailableSlots());
    }

    public function testInvalidTypeThrowsException(): void
    {
        $collection = new TimeframeCollection();
        $this->expectException(\Throwable::class);
        $collection->add('invalid');
    }
}

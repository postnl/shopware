<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\DTO\Response;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Collection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\SustainabilityDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\TimeSlotCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\TimeSlotDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\DeliveryWindow;

#[CoversClass(TimeSlotCollection::class)]
#[UsesClass(Collection::class)]
#[UsesClass(TimeSlotDTO::class)]
#[UsesClass(SustainabilityDTO::class)]
#[UsesClass(DeliveryWindow::class)]
class TimeSlotCollectionTest extends TestCase
{
    public function testAddAndKeying(): void
    {
        $collection = new TimeSlotCollection();
        $from = new \DateTimeImmutable('2026-10-01 10:00:00');
        $slot1 = new TimeSlotDTO(
            from: $from,
            until: new \DateTimeImmutable('2026-10-01 12:00:00'),
            deliveryWindow: DeliveryWindow::DayTime,
            isAvailable: true,
            sustainability: new SustainabilityDTO('01', 'Eco')
        );

        $collection->add($slot1);
        $this->assertCount(1, $collection);
        $expectedKey = $from->format('Y-m-d H:is');
        $this->assertTrue($collection->has($expectedKey));
        $this->assertSame($slot1, $collection->get($expectedKey));
    }

    public function testSortByDate(): void
    {
        $collection = new TimeSlotCollection();
        $slotLater = new TimeSlotDTO(
            from: new \DateTimeImmutable('2026-10-01 14:00:00'),
            until: new \DateTimeImmutable('2026-10-01 16:00:00'),
            deliveryWindow: DeliveryWindow::DayTime,
            isAvailable: true,
            sustainability: new SustainabilityDTO('01', 'Eco')
        );
        $slotEarlier = new TimeSlotDTO(
            from: new \DateTimeImmutable('2026-10-01 09:00:00'),
            until: new \DateTimeImmutable('2026-10-01 11:00:00'),
            deliveryWindow: DeliveryWindow::DayTime,
            isAvailable: true,
            sustainability: new SustainabilityDTO('01', 'Eco')
        );

        $collection->add($slotLater);
        $collection->add($slotEarlier);

        $collection->sortByDate();
        $this->assertSame($slotEarlier, $collection->first());
        $this->assertSame($slotLater, $collection->last());
    }

    public function testFilterAvailable(): void
    {
        $collection = new TimeSlotCollection();
        $slotAvailable = new TimeSlotDTO(
            from: new \DateTimeImmutable('2026-10-01 10:00:00'),
            until: new \DateTimeImmutable('2026-10-01 12:00:00'),
            deliveryWindow: DeliveryWindow::DayTime,
            isAvailable: true,
            sustainability: new SustainabilityDTO('01', 'Eco')
        );
        $slotUnavailable = new TimeSlotDTO(
            from: new \DateTimeImmutable('2026-10-01 18:00:00'),
            until: new \DateTimeImmutable('2026-10-01 21:00:00'),
            deliveryWindow: DeliveryWindow::Evening,
            isAvailable: false,
            unavailableReason: 'Out of capacity',
            sustainability: new SustainabilityDTO('00', 'None')
        );

        $collection->add($slotAvailable);
        $collection->add($slotUnavailable);

        $availableOnly = $collection->filterAvailable();
        $this->assertCount(1, $availableOnly);
        $this->assertSame($slotAvailable, $availableOnly->first());
    }

    public function testInvalidTypeThrowsException(): void
    {
        $collection = new TimeSlotCollection();
        $this->expectException(\Throwable::class);
        $collection->add('invalid');
    }
}

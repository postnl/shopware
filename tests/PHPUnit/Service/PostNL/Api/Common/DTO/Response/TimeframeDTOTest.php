<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\DTO\Response;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Collection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\SustainabilityDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\TimeframeDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\TimeSlotCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\TimeSlotDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\DeliveryWindow;

#[CoversClass(TimeframeDTO::class)]
#[UsesClass(Collection::class)]
#[UsesClass(SustainabilityDTO::class)]
#[UsesClass(TimeSlotDTO::class)]
#[UsesClass(TimeSlotCollection::class)]
#[UsesClass(DeliveryWindow::class)]
class TimeframeDTOTest extends TestCase
{
    public function testGettersAndTimeslots(): void
    {
        $date = new \DateTimeImmutable('2026-10-01');
        $timeframe = new TimeframeDTO($date);

        $this->assertSame($date, $timeframe->getDate());
        $this->assertFalse($timeframe->hasAvailableSlots());
        $this->assertCount(0, $timeframe->getAvailableSlots());

        $slotAvailable = new TimeSlotDTO(
            from: new \DateTimeImmutable('2026-10-01 14:00:00'),
            until: new \DateTimeImmutable('2026-10-01 16:00:00'),
            deliveryWindow: DeliveryWindow::DayTime,
            isAvailable: true,
            sustainability: new SustainabilityDTO('01', 'Eco')
        );
        $slotUnavailable = new TimeSlotDTO(
            from: new \DateTimeImmutable('2026-10-01 09:00:00'),
            until: new \DateTimeImmutable('2026-10-01 11:00:00'),
            deliveryWindow: DeliveryWindow::DayTime,
            isAvailable: false,
            unavailableReason: 'Full',
            sustainability: new SustainabilityDTO('00', 'None')
        );

        $timeframe->addTimeslot($slotAvailable);
        $timeframe->addTimeslot($slotUnavailable);

        $this->assertTrue($timeframe->hasAvailableSlots());
        $availableSlots = $timeframe->getAvailableSlots();
        $this->assertCount(1, $availableSlots);
        $this->assertSame($slotAvailable, $availableSlots->first());

        $timeframe->sortTimeSlots();
        $allSlots = $timeframe->getTimeSlots();
        $this->assertSame($slotUnavailable, $allSlots->first());
        $this->assertSame($slotAvailable, $allSlots->last());
    }
}

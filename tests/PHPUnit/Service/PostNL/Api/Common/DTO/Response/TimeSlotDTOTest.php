<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\DTO\Response;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\SustainabilityDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\TimeSlotDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\DeliveryWindow;

#[CoversClass(TimeSlotDTO::class)]
#[UsesClass(SustainabilityDTO::class)]
#[UsesClass(DeliveryWindow::class)]
class TimeSlotDTOTest extends TestCase
{
    public function testGettersAndKey(): void
    {
        $from = new \DateTimeImmutable('2026-10-01 10:00:00');
        $until = new \DateTimeImmutable('2026-10-01 12:00:00');
        $sustainability = new SustainabilityDTO('01', 'Eco');

        $dto = new TimeSlotDTO(
            from: $from,
            until: $until,
            deliveryWindow: DeliveryWindow::DayTime,
            isAvailable: true,
            unavailableReason: null,
            sustainability: $sustainability
        );

        $this->assertSame($from, $dto->getFrom());
        $this->assertSame($until, $dto->getUntil());
        $this->assertSame(DeliveryWindow::DayTime, $dto->getDeliveryWindow());
        $this->assertTrue($dto->isAvailable());
        $this->assertNull($dto->getUnavailableReason());
        $this->assertSame($sustainability, $dto->getSustainability());

        $expectedKey = md5((string)json_encode([
            $from->format('Y-m-d H:i:s'),
            $until->format('Y-m-d H:i:s'),
            DeliveryWindow::DayTime->value,
        ]));
        $this->assertSame($expectedKey, $dto->getKey());
    }

    public function testKeyWithoutUntil(): void
    {
        $from = new \DateTimeImmutable('2026-10-01 10:00:00');

        $dto = new TimeSlotDTO(
            from: $from,
            until: null,
            deliveryWindow: DeliveryWindow::Evening
        );

        $expectedKey = md5((string)json_encode([
            $from->format('Y-m-d H:i:s'),
            null,
            DeliveryWindow::Evening->value,
        ]));
        $this->assertSame($expectedKey, $dto->getKey());
    }
}

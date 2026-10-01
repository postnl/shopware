<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\V4\Service;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentDateDTO;
use PostNL\Shopware6\Service\PostNL\Api\V4\Service\ShipmentDateService;
use Psr\Log\NullLogger;

#[CoversClass(ShipmentDateService::class)]
#[UsesClass(ShipmentDateDTO::class)]
class ShipmentDateServiceTest extends TestCase
{
    private ShipmentDateService $service;

    protected function setUp(): void
    {
        $this->service = new ShipmentDateService(new NullLogger());
    }

    public function testHydrateShipmentDatesWhenDeliveryDateIsNull(): void
    {
        $dto = new ShipmentDateDTO(
            cutoffTime: '23:59:59',
            handoverDays: [1, 2, 3, 4, 5],
            handoverDelayInDays: 0
        );

        $this->service->hydrateShipmentDates($dto);

        $this->assertInstanceOf(\DateTimeImmutable::class, $dto->getDeliveryDate());
        $this->assertInstanceOf(\DateTimeImmutable::class, $dto->getHandoverDate());
        $this->assertSame(
            $dto->getDeliveryDate()->modify('-1 day')->setTime(0, 0, 0)->format('Y-m-d H:i:s'),
            $dto->getHandoverDate()->format('Y-m-d H:i:s')
        );
    }

    public function testHydrateShipmentDatesWhenDeliveryDateAlreadySet(): void
    {
        $deliveryDate = new \DateTimeImmutable('2026-10-10 15:30:00');
        $dto = new ShipmentDateDTO(
            cutoffTime: '17:00:00',
            handoverDays: [1, 2, 3],
            deliveryDate: $deliveryDate
        );

        $this->service->hydrateShipmentDates($dto);

        $this->assertSame($deliveryDate, $dto->getDeliveryDate());
        $this->assertSame('2026-10-09 00:00:00', $dto->getHandoverDate()->format('Y-m-d H:i:s'));
    }

    public function testCalculateDeliveryDateDelayOutOfBounds(): void
    {
        $dtoNegative = new ShipmentDateDTO(
            cutoffTime: '17:00:00',
            handoverDays: [1, 2, 3, 4, 5],
            handoverDelayInDays: -1
        );

        $reflection = new \ReflectionMethod($this->service, 'calculateDeliveryDate');
        $reflection->setAccessible(true);
        $resultNegative = $reflection->invoke($this->service, $dtoNegative);
        $this->assertNull($resultNegative);

        $dtoHugeDelay = new ShipmentDateDTO(
            cutoffTime: '17:00:00',
            handoverDays: [1, 2, 3, 4, 5],
            handoverDelayInDays: 999
        );
        $resultHuge = $reflection->invoke($this->service, $dtoHugeDelay);
        $this->assertNull($resultHuge);
    }

    public function testCalculateDeliveryDatePastCutoffTime(): void
    {
        $dtoNotPast = new ShipmentDateDTO(
            cutoffTime: '23:59:59',
            handoverDays: [1, 2, 3, 4, 5, 6, 7],
            handoverDelayInDays: 0
        );
        $dtoPast = new ShipmentDateDTO(
            cutoffTime: '00:00:01',
            handoverDays: [1, 2, 3, 4, 5, 6, 7],
            handoverDelayInDays: 0
        );

        $reflection = new \ReflectionMethod($this->service, 'calculateDeliveryDate');
        $reflection->setAccessible(true);

        /** @var \DateTimeImmutable $dateNotPast */
        $dateNotPast = $reflection->invoke($this->service, $dtoNotPast);
        /** @var \DateTimeImmutable $datePast */
        $datePast = $reflection->invoke($this->service, $dtoPast);

        $this->assertNotNull($dateNotPast);
        $this->assertNotNull($datePast);
        $this->assertGreaterThan($dateNotPast, $datePast);
    }

    public function testCalculateDeliveryDateExcludesSunday(): void
    {
        $dto = new ShipmentDateDTO(
            cutoffTime: '17:00:00',
            handoverDays: [6], // Saturday handover -> would deliver Sunday, but Sunday is dropped
            handoverDelayInDays: 0
        );

        $reflection = new \ReflectionMethod($this->service, 'calculateDeliveryDate');
        $reflection->setAccessible(true);
        /** @var \DateTimeImmutable|null $deliveryDate */
        $deliveryDate = $reflection->invoke($this->service, $dto);

        $this->assertNotNull($deliveryDate);
        $this->assertSame(1, (int)$deliveryDate->format('N')); // Monday
    }
}

<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\DTO\Request;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentDateDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\DeliveryWindow;

#[CoversClass(ShipmentDateDTO::class)]
#[UsesClass(DeliveryWindow::class)]
class ShipmentDateDTOTest extends TestCase
{
    public function testConstructDefaultsAndTimezones(): void
    {
        $dto = new ShipmentDateDTO(
            cutoffTime: '17:00:00',
            handoverDays: [1, 2, 3, 4, 5]
        );

        $this->assertSame('17:00:00', $dto->getCutoffTime());
        $this->assertInstanceOf(\DateTimeImmutable::class, $dto->getNow());
        $this->assertSame('Europe/Amsterdam', $dto->getNow()->getTimezone()->getName());
        $this->assertInstanceOf(\DateTimeImmutable::class, $dto->getCutoff());
        $this->assertSame('Europe/Amsterdam', $dto->getCutoff()->getTimezone()->getName());
        $this->assertSame([1, 2, 3, 4, 5], $dto->getHandoverDays());
        $this->assertSame(0, $dto->getHandoverDelayInDays());
        $this->assertSame([DeliveryWindow::DayTime], $dto->getDeliveryWindows());
        $this->assertNull($dto->getHandoverDate());
        $this->assertNull($dto->getDeliveryDate());
    }

    public function testIsPastCutoffTime(): void
    {
        $dtoPast = new ShipmentDateDTO(
            cutoffTime: '00:00:01',
            handoverDays: [1, 2, 3]
        );
        $this->assertTrue($dtoPast->isPastCutoffTime());

        $dtoFuture = new ShipmentDateDTO(
            cutoffTime: '23:59:59',
            handoverDays: [1, 2, 3]
        );
        $this->assertFalse($dtoFuture->isPastCutoffTime());
    }

    public function testGettersAndSetters(): void
    {
        $dto = new ShipmentDateDTO(
            cutoffTime: '16:00:00',
            handoverDays: [1, 2, 3]
        );

        $handover = new \DateTime('2026-10-02 10:00:00');
        $delivery = new \DateTime('2026-10-03 14:00:00');

        $dto->setHandoverDate($handover);
        $dto->setDeliveryDate($delivery);

        $this->assertSame($handover, $dto->getHandoverDate());
        $this->assertSame($delivery, $dto->getDeliveryDate());
    }
}

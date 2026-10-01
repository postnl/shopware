<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\Enum;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\DeliveryWindow;

#[CoversClass(DeliveryWindow::class)]
class DeliveryWindowTest extends TestCase
{
    public function testValues(): void
    {
        $this->assertSame('DayTime', DeliveryWindow::DayTime->value);
        $this->assertSame('Evening', DeliveryWindow::Evening->value);
        $this->assertSame('Guaranteed_Before_10_00', DeliveryWindow::Guaranteed_1000->value);
        $this->assertSame('Guaranteed_Before_12_00', DeliveryWindow::Guaranteed_1200->value);
        $this->assertSame('Guaranteed_Before_17_00', DeliveryWindow::Guaranteed_1700->value);
    }
}

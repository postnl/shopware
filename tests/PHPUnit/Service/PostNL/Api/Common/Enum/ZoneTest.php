<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\Enum;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\Zone;

#[CoversClass(Zone::class)]
class ZoneTest extends TestCase
{
    public function testCases(): void
    {
        $this->assertSame('NL', Zone::DOMESTIC_NL->value);
        $this->assertSame('BE', Zone::DOMESTIC_BE->value);
        $this->assertSame('EU', Zone::INTERNATIONAL_EU->value);
        $this->assertSame('ROW', Zone::INTERNATIONAL_ROW->value);
    }

    public function testIsDomestic(): void
    {
        $this->assertTrue(Zone::isDomestic('NL'));
        $this->assertTrue(Zone::isDomestic('BE'));
        $this->assertFalse(Zone::isDomestic('DE'));
        $this->assertFalse(Zone::isDomestic('US'));
    }

    public function testIsEU(): void
    {
        $this->assertTrue(Zone::isEU('DE'));
        $this->assertTrue(Zone::isEU('FR'));
        $this->assertTrue(Zone::isEU('MC'));
        $this->assertTrue(Zone::isEU('ES'));
        $this->assertFalse(Zone::isEU('NL'));
        $this->assertFalse(Zone::isEU('BE'));
        $this->assertFalse(Zone::isEU('GB'));
        $this->assertFalse(Zone::isEU('US'));
    }

    public function testIsROW(): void
    {
        $this->assertTrue(Zone::isROW('US'));
        $this->assertTrue(Zone::isROW('GB'));
        $this->assertTrue(Zone::isROW('CN'));
        $this->assertTrue(Zone::isROW('IC'));
        $this->assertFalse(Zone::isROW('NL'));
        $this->assertFalse(Zone::isROW('BE'));
        $this->assertFalse(Zone::isROW('DE'));
    }
}

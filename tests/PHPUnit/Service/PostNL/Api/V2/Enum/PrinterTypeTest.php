<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\V2\Enum;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\V2\Enum\PrinterType;

#[CoversClass(PrinterType::class)]
class PrinterTypeTest extends TestCase
{
    public function testCasesAndValues(): void
    {
        $this->assertSame('GraphicFile|PDF', PrinterType::PDF->value);
        $this->assertSame('Zebra|Generic ZPL II', PrinterType::ZPL->value);
        $this->assertSame('GraphicFile|GIF', PrinterType::GIF->value);
        $this->assertSame('GraphicFile|JPG', PrinterType::JPG->value);
    }

    public function testSupportsResolution(): void
    {
        $this->assertFalse(PrinterType::PDF->supportsResolution());
        $this->assertTrue(PrinterType::ZPL->supportsResolution());
        $this->assertTrue(PrinterType::GIF->supportsResolution());
        $this->assertTrue(PrinterType::JPG->supportsResolution());
    }
}

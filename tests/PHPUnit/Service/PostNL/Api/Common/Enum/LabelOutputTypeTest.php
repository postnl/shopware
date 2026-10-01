<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\Enum;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelOutputType;

#[CoversClass(LabelOutputType::class)]
class LabelOutputTypeTest extends TestCase
{
    public function testCases(): void
    {
        $cases = LabelOutputType::cases();
        $this->assertCount(5, $cases);
        $this->assertContains(LabelOutputType::PDF, $cases);
        $this->assertContains(LabelOutputType::ZPL, $cases);
        $this->assertContains(LabelOutputType::JPG, $cases);
        $this->assertContains(LabelOutputType::PNG, $cases);
        $this->assertContains(LabelOutputType::GIF, $cases);
    }
}

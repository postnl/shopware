<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\Enum;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelPosition;

#[CoversClass(LabelPosition::class)]
class LabelPositionTest extends TestCase
{
    public function testCases(): void
    {
        $cases = LabelPosition::cases();
        $this->assertCount(4, $cases);
        $this->assertContains(LabelPosition::TopLeft, $cases);
        $this->assertContains(LabelPosition::TopRight, $cases);
        $this->assertContains(LabelPosition::BottomLeft, $cases);
        $this->assertContains(LabelPosition::BottomRight, $cases);
    }
}

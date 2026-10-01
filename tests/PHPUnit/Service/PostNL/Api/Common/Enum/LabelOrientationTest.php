<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\Enum;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelOrientation;

#[CoversClass(LabelOrientation::class)]
class LabelOrientationTest extends TestCase
{
    public function testCases(): void
    {
        $cases = LabelOrientation::cases();
        $this->assertCount(2, $cases);
        $this->assertContains(LabelOrientation::Portrait, $cases);
        $this->assertContains(LabelOrientation::Landscape, $cases);
    }
}

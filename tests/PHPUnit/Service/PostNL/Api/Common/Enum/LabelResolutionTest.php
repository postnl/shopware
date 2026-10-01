<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\Enum;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelResolution;

#[CoversClass(LabelResolution::class)]
class LabelResolutionTest extends TestCase
{
    public function testCases(): void
    {
        $cases = LabelResolution::cases();
        $this->assertCount(3, $cases);
        $this->assertContains(LabelResolution::DPI_200, $cases);
        $this->assertContains(LabelResolution::DPI_300, $cases);
        $this->assertContains(LabelResolution::DPI_600, $cases);
    }
}

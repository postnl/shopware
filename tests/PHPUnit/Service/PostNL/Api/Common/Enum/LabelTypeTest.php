<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\Enum;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelType;

#[CoversClass(LabelType::class)]
class LabelTypeTest extends TestCase
{
    public function testCases(): void
    {
        $cases = LabelType::cases();
        $this->assertCount(3, $cases);
        $this->assertContains(LabelType::Label, $cases);
        $this->assertContains(LabelType::ReturnLabel, $cases);
        $this->assertContains(LabelType::PrintcodeLabel, $cases);
    }
}

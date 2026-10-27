<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\Enum;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\PackageType;

#[CoversClass(PackageType::class)]
class PackageTypeTest extends TestCase
{
    public function testCases(): void
    {
        $cases = PackageType::cases();
        $this->assertCount(3, $cases);
        $this->assertContains(PackageType::LetterBox, $cases);
        $this->assertContains(PackageType::Packet, $cases);
        $this->assertContains(PackageType::Parcel, $cases);
    }
}

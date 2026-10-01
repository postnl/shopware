<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\Enum;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\PickupLocationType;

#[CoversClass(PickupLocationType::class)]
class PickupLocationTypeTest extends TestCase
{
    public function testCases(): void
    {
        $cases = PickupLocationType::cases();
        $this->assertCount(2, $cases);
        $this->assertContains(PickupLocationType::Retail, $cases);
        $this->assertContains(PickupLocationType::ParcelLocker, $cases);
    }
}

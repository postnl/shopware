<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\Enum;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\InternationalTrackingType;

#[CoversClass(InternationalTrackingType::class)]
class InternationalTrackingTypeTest extends TestCase
{
    public function testValues(): void
    {
        $this->assertSame('untracked', InternationalTrackingType::Untracked->value);
        $this->assertSame('track_trace', InternationalTrackingType::TrackTrace->value);
        $this->assertSame('insured', InternationalTrackingType::Insured->value);
        $this->assertSame('insured_plus', InternationalTrackingType::InsuredPlus->value);
    }
}

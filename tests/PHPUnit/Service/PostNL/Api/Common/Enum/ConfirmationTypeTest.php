<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\Enum;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\ConfirmationType;

#[CoversClass(ConfirmationType::class)]
class ConfirmationTypeTest extends TestCase
{
    public function testCases(): void
    {
        $cases = ConfirmationType::cases();
        $this->assertCount(2, $cases);
        $this->assertContains(ConfirmationType::Signature, $cases);
        $this->assertContains(ConfirmationType::DeliveryCode, $cases);
    }
}

<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\DTO\Request\ShipmentType;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentType\PickupPoint;

#[CoversClass(PickupPoint::class)]
class PickupPointTest extends TestCase
{
    public function testGetLocationId(): void
    {
        $pickup = new PickupPoint('LOC-999');
        $this->assertSame('LOC-999', $pickup->getLocationId());
    }
}

<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\DTO\Request\ShipmentType;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentType\StandardShipment;

#[CoversClass(StandardShipment::class)]
class StandardShipmentTest extends TestCase
{
    public function testInstantiation(): void
    {
        $shipment = new StandardShipment();
        $this->assertInstanceOf(StandardShipment::class, $shipment);
    }
}

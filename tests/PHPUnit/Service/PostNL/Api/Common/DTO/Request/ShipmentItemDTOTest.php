<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\DTO\Request;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentItemDTO;

#[CoversClass(ShipmentItemDTO::class)]
class ShipmentItemDTOTest extends TestCase
{
    public function testGettersAndSetters(): void
    {
        $item = new ShipmentItemDTO(
            label: 'T-Shirt',
            quantity: 2,
            weightInGrams: 250,
            hsCode: '61091000',
            countryOfOrigin: 'NL',
            value: 19.99
        );

        $this->assertSame('T-Shirt', $item->getLabel());
        $this->assertSame(2, $item->getQuantity());
        $this->assertSame(250, $item->getWeightInGrams());
        $this->assertSame('61091000', $item->getHsCode());
        $this->assertSame('NL', $item->getCountryOfOrigin());
        $this->assertSame(19.99, $item->getValue());

        $item->setLabel('Hoodie');
        $item->setQuantity(1);
        $item->setWeightInGrams(600);
        $item->setValue(49.95);
        $item->setCountryOfOrigin('BE');
        $item->setHsCode('61102000');

        $this->assertSame('Hoodie', $item->getLabel());
        $this->assertSame(1, $item->getQuantity());
        $this->assertSame(600, $item->getWeightInGrams());
        $this->assertSame(49.95, $item->getValue());
        $this->assertSame('BE', $item->getCountryOfOrigin());
        $this->assertSame('61102000', $item->getHsCode());
    }

    public function testDefaults(): void
    {
        $item = new ShipmentItemDTO(
            label: 'Item',
            quantity: 1,
            weightInGrams: 100
        );

        $this->assertSame(0.0, $item->getValue());
        $this->assertNull($item->getCountryOfOrigin());
        $this->assertNull($item->getHsCode());
    }
}

<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\DTO\Request;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentType\PickupPoint;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentType\StandardShipment;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\PackageType;

#[CoversClass(ShipmentDTO::class)]
#[UsesClass(PickupPoint::class)]
#[UsesClass(StandardShipment::class)]
#[UsesClass(PackageType::class)]
class ShipmentDTOTest extends TestCase
{
    public function testActionBitwiseFlags(): void
    {
        $handover = new \DateTimeImmutable('2026-10-01 10:00:00');
        $delivery = new \DateTimeImmutable('2026-10-02 14:00:00');

        $shipmentConfirm = new ShipmentDTO(
            shipmentType: new StandardShipment(),
            packageType: PackageType::Parcel,
            action: ShipmentDTO::CREATE_LABEL | ShipmentDTO::PREANNOUNCE,
            handoverDate: $handover,
            deliveryDate: $delivery
        );
        $this->assertTrue($shipmentConfirm->isPreAnnounce());
        $this->assertTrue($shipmentConfirm->isCreateLabel());
        $this->assertSame(ShipmentDTO::CREATE_LABEL | ShipmentDTO::PREANNOUNCE, $shipmentConfirm->getActions());

        $shipmentLabel = new ShipmentDTO(
            shipmentType: new StandardShipment(),
            packageType: PackageType::Parcel,
            action: ShipmentDTO::CREATE_LABEL,
            handoverDate: $handover,
            deliveryDate: $delivery
        );
        $this->assertFalse($shipmentLabel->isPreAnnounce());
        $this->assertTrue($shipmentLabel->isCreateLabel());

        $shipmentPreAnnounce = new ShipmentDTO(
            shipmentType: new StandardShipment(),
            packageType: PackageType::Parcel,
            action: ShipmentDTO::PREANNOUNCE,
            handoverDate: $handover,
            deliveryDate: $delivery
        );
        $this->assertTrue($shipmentPreAnnounce->isPreAnnounce());
        $this->assertFalse($shipmentPreAnnounce->isCreateLabel());
    }

    public function testGettersAndSetters(): void
    {
        $handover = new \DateTimeImmutable('2026-10-01 10:00:00');
        $delivery = new \DateTimeImmutable('2026-10-02 14:00:00');
        $shipmentType = new StandardShipment();

        $shipment = new ShipmentDTO(
            shipmentType: $shipmentType,
            packageType: PackageType::Parcel,
            action: ShipmentDTO::CREATE_LABEL | ShipmentDTO::PREANNOUNCE,
            handoverDate: $handover,
            deliveryDate: $delivery,
            barcode: '3S123456',
            reference: 'REF-001'
        );

        $this->assertSame('3S123456', $shipment->getBarcode());
        $this->assertSame($handover, $shipment->getHandoverDate());
        $this->assertSame($delivery, $shipment->getDeliveryDate());
        $this->assertSame('REF-001', $shipment->getReference());
        $this->assertSame($shipmentType, $shipment->getShipmentType());
        $this->assertSame(PackageType::Parcel, $shipment->getPackageType());

        $newHandover = new \DateTimeImmutable('2026-10-03 10:00:00');
        $newDelivery = new \DateTimeImmutable('2026-10-04 14:00:00');
        $newShipmentType = new PickupPoint('LOC-123');

        $shipment->setBarcode('3S987654');
        $shipment->setHandoverDate($newHandover);
        $shipment->setDeliveryDate($newDelivery);
        $shipment->setReference('REF-002');
        $shipment->setShipmentType($newShipmentType);
        $shipment->setPackageType(PackageType::LetterBox);
        $shipment->setAction(ShipmentDTO::CREATE_LABEL);

        $this->assertSame('3S987654', $shipment->getBarcode());
        $this->assertSame($newHandover, $shipment->getHandoverDate());
        $this->assertSame($newDelivery, $shipment->getDeliveryDate());
        $this->assertSame('REF-002', $shipment->getReference());
        $this->assertSame($newShipmentType, $shipment->getShipmentType());
        $this->assertSame(PackageType::LetterBox, $shipment->getPackageType());
        $this->assertSame(ShipmentDTO::CREATE_LABEL, $shipment->getActions());
    }
}

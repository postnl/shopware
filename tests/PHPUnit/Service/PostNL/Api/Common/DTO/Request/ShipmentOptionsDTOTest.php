<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\DTO\Request;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentOptionsDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\AgeCheck;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\ConfirmationType;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\DeliveryWindow;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\MailboxDuration;

#[CoversClass(ShipmentOptionsDTO::class)]
#[UsesClass(AgeCheck::class)]
#[UsesClass(ConfirmationType::class)]
#[UsesClass(DeliveryWindow::class)]
#[UsesClass(MailboxDuration::class)]
class ShipmentOptionsDTOTest extends TestCase
{
    public function testGettersAndSetters(): void
    {
        $options = new ShipmentOptionsDTO(
            productCode: '3085',
            statedAddressOnly: true,
            returnWhenNotHome: true,
            adrLq: true,
            registered: true,
            deliveryWindow: DeliveryWindow::Evening,
            ageCheck: AgeCheck::Age18Plus,
            confirmation: ConfirmationType::Signature,
            insuredValue: 500.0,
            mailboxDuration: MailboxDuration::In24Hours,
        );

        $this->assertSame('3085', $options->getProductCode());
        $this->assertTrue($options->getStatedAddressOnly());
        $this->assertTrue($options->getReturnWhenNotHome());
        $this->assertTrue($options->getAdrLq());
        $this->assertTrue($options->getRegistered());
        $this->assertSame(DeliveryWindow::Evening, $options->getDeliveryWindow());
        $this->assertSame(AgeCheck::Age18Plus, $options->getAgeCheck());
        $this->assertSame(ConfirmationType::Signature, $options->getConfirmation());
        $this->assertSame(500.0, $options->getInsuredValue());
        $this->assertSame(MailboxDuration::In24Hours, $options->getMailboxDuration());

        $options->setProductCode('3089');
        $options->setStatedAddressOnly(false);
        $options->setReturnWhenNotHome(false);
        $options->setAdrLq(false);
        $options->setRegistered(false);
        $options->setDeliveryWindow(DeliveryWindow::DayTime);
        $options->setAgeCheck(AgeCheck::Age16Plus);
        $options->setConfirmation(ConfirmationType::DeliveryCode);
        $options->setInsuredValue(1000.0);
        $options->setMailboxDuration(MailboxDuration::In48Hours);

        $this->assertSame('3089', $options->getProductCode());
        $this->assertFalse($options->getStatedAddressOnly());
        $this->assertFalse($options->getReturnWhenNotHome());
        $this->assertFalse($options->getAdrLq());
        $this->assertFalse($options->getRegistered());
        $this->assertSame(DeliveryWindow::DayTime, $options->getDeliveryWindow());
        $this->assertSame(AgeCheck::Age16Plus, $options->getAgeCheck());
        $this->assertSame(ConfirmationType::DeliveryCode, $options->getConfirmation());
        $this->assertSame(1000.0, $options->getInsuredValue());
        $this->assertSame(MailboxDuration::In48Hours, $options->getMailboxDuration());
    }

    public function testDefaults(): void
    {
        $options = new ShipmentOptionsDTO(productCode: '3085');

        $this->assertSame('3085', $options->getProductCode());
        $this->assertNull($options->getStatedAddressOnly());
        $this->assertNull($options->getReturnWhenNotHome());
        $this->assertNull($options->getAdrLq());
        $this->assertNull($options->getRegistered());
        $this->assertNull($options->getDeliveryWindow());
        $this->assertNull($options->getAgeCheck());
        $this->assertNull($options->getConfirmation());
        $this->assertNull($options->getInsuredValue());
        $this->assertNull($options->getMailboxDuration());
    }
}

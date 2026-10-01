<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\DTO\Request;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\InternationalShipmentDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\InternationalTrackingType;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\TransactionCode;

#[CoversClass(InternationalShipmentDTO::class)]
#[UsesClass(InternationalTrackingType::class)]
#[UsesClass(TransactionCode::class)]
class InternationalShipmentDTOTest extends TestCase
{
    public function testGettersAndDefaults(): void
    {
        $dto = new InternationalShipmentDTO(
            trackingType: InternationalTrackingType::TrackTrace,
            currency: 'EUR',
            documentNumber: 'DOC-12345',
            transactionCode: TransactionCode::Gift,
        );

        $this->assertSame(InternationalTrackingType::TrackTrace, $dto->getTrackingType());
        $this->assertSame('EUR', $dto->getCurrency());
        $this->assertSame('DOC-12345', $dto->getDocumentNumber());
        $this->assertSame(TransactionCode::Gift, $dto->getTransactionCode());
    }

    public function testOptionalDefaults(): void
    {
        $dto = new InternationalShipmentDTO(
            trackingType: null,
            currency: null,
            documentNumber: null,
        );

        $this->assertNull($dto->getTrackingType());
        $this->assertNull($dto->getCurrency());
        $this->assertNull($dto->getDocumentNumber());
        $this->assertSame(TransactionCode::SaleOfGoods, $dto->getTransactionCode());
    }
}

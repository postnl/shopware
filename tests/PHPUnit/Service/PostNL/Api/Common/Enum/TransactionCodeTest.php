<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\Enum;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\TransactionCode;

#[CoversClass(TransactionCode::class)]
class TransactionCodeTest extends TestCase
{
    public function testCasesAndValues(): void
    {
        $cases = TransactionCode::cases();
        $this->assertCount(5, $cases);
        $this->assertSame(11, TransactionCode::SaleOfGoods->value);
        $this->assertSame(21, TransactionCode::ReturnedGoods->value);
        $this->assertSame(31, TransactionCode::Gift->value);
        $this->assertSame(32, TransactionCode::CommercialSample->value);
        $this->assertSame(91, TransactionCode::Documents->value);
    }
}

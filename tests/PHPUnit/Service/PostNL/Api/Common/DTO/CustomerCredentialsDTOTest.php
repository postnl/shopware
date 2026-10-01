<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\DTO;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\CustomerCredentialsDTO;

#[CoversClass(CustomerCredentialsDTO::class)]
class CustomerCredentialsDTOTest extends TestCase
{
    public function testGetters(): void
    {
        $dto = new CustomerCredentialsDTO(
            customerNumber: '11223344',
            customerCode: 'TEST',
        );

        $this->assertSame('11223344', $dto->getCustomerNumber());
        $this->assertSame('TEST', $dto->getCustomerCode());
    }
}

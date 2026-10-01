<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\V2\DTO;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\CustomerCredentialsDTO as CommonCustomerCredentialsDTO;
use PostNL\Shopware6\Service\PostNL\Api\V2\DTO\CustomerCredentialsDTO;

#[CoversClass(CustomerCredentialsDTO::class)]
#[UsesClass(CommonCustomerCredentialsDTO::class)]
class CustomerCredentialsDTOTest extends TestCase
{
    public function testGettersAndInheritance(): void
    {
        $dto = new CustomerCredentialsDTO(
            customerNumber: '11223344',
            customerCode: 'ABCD',
            globalPackCustomerCode: 'GP123',
            globalPackBarcodeType: 'CD'
        );

        $this->assertInstanceOf(CommonCustomerCredentialsDTO::class, $dto);
        $this->assertSame('11223344', $dto->getCustomerNumber());
        $this->assertSame('ABCD', $dto->getCustomerCode());
        $this->assertSame('GP123', $dto->getGlobalPackCustomerCode());
        $this->assertSame('CD', $dto->getGlobalPackBarcodeType());
    }
}

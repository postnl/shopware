<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\DTO\Response;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\PostalCodeResultDTO;

#[CoversClass(PostalCodeResultDTO::class)]
#[UsesClass(AddressDTO::class)]
class PostalCodeResultDTOTest extends TestCase
{
    public function testGetters(): void
    {
        $dto = new PostalCodeResultDTO(
            countryIso: 'NL',
            postalCode: '1234AB',
            street: 'Hoofdstraat',
            houseNumber: '10',
            houseNumberAddition: 'A',
            fullAddress: 'Hoofdstraat 10 A',
            city: 'Amsterdam',
            companyName: 'Company',
            departmentName: 'Sales',
            formattedAddress: ['Hoofdstraat 10 A', '1234AB Amsterdam']
        );

        $this->assertSame('NL', $dto->getCountryIso());
        $this->assertSame('1234AB', $dto->getPostalCode());
        $this->assertSame('Hoofdstraat', $dto->getStreet());
        $this->assertSame('10', $dto->getHouseNumber());
        $this->assertSame('A', $dto->getHouseNumberAddition());
        $this->assertSame('Hoofdstraat 10 A', $dto->getFullAddress());
        $this->assertSame('Amsterdam', $dto->getCity());
        $this->assertSame('Company', $dto->getCompanyName());
        $this->assertSame('Sales', $dto->getDepartmentName());
        $this->assertSame(['Hoofdstraat 10 A', '1234AB Amsterdam'], $dto->getFormattedAddress());
    }
}

<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\DTO\Request;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\AddressDTO;

#[CoversClass(AddressDTO::class)]
class AddressDTOTest extends TestCase
{
    public function testGettersAndSetters(): void
    {
        $address = new AddressDTO(
            countryIso: 'NL',
            postalCode: '1000AA',
            street: 'Hoofdstraat',
            houseNumber: '1',
            houseNumberAddition: 'A',
            fullAddress: 'Hoofdstraat 1 A',
            city: 'Amsterdam',
            companyName: 'Test Corp',
            departmentName: 'IT'
        );

        $this->assertSame('NL', $address->getCountryIso());
        $this->assertSame('1000AA', $address->getPostalCode());
        $this->assertSame('Hoofdstraat', $address->getStreet());
        $this->assertSame('1', $address->getHouseNumber());
        $this->assertSame('A', $address->getHouseNumberAddition());
        $this->assertSame('Amsterdam', $address->getCity());
        $this->assertSame('Test Corp', $address->getCompanyName());
        $this->assertSame('IT', $address->getDepartmentName());
        $this->assertSame('Hoofdstraat 1 A', $address->getFullAddress());

        $address->setCountryIso('BE');
        $address->setPostalCode('2000');
        $address->setStreet('Kerkstraat');
        $address->setHouseNumber('2');
        $address->setHouseNumberAddition('B');
        $address->setCity('Antwerpen');
        $address->setCompanyName('Corp BE');
        $address->setDepartmentName('Sales');
        $address->setFullAddress('Kerkstraat 2 B');

        $this->assertSame('BE', $address->getCountryIso());
        $this->assertSame('2000', $address->getPostalCode());
        $this->assertSame('Kerkstraat', $address->getStreet());
        $this->assertSame('2', $address->getHouseNumber());
        $this->assertSame('B', $address->getHouseNumberAddition());
        $this->assertSame('Antwerpen', $address->getCity());
        $this->assertSame('Corp BE', $address->getCompanyName());
        $this->assertSame('Sales', $address->getDepartmentName());
        $this->assertSame('Kerkstraat 2 B', $address->getFullAddress());
    }

    #[DataProvider('nlAddressProvider')]
    public function testParseFullAddressNL(
        string $fullAddress,
        ?string $expectedStreet,
        ?string $expectedHouseNr,
        ?string $expectedHouseNrExt
    ): void {
        $address = new AddressDTO(
            countryIso: 'NL',
            fullAddress: $fullAddress
        );

        $this->assertSame($expectedStreet, $address->getStreet());
        $this->assertSame($expectedHouseNr, $address->getHouseNumber());
        $this->assertSame($expectedHouseNrExt, $address->getHouseNumberAddition());
    }

    public static function nlAddressProvider(): array
    {
        return [
            'standard number' => [
                'Dorpstraat 123',
                'Dorpstraat',
                '123',
                null,
            ],
            'number with space and letter' => [
                'Dorpstraat 123 a',
                'Dorpstraat',
                '123 a',
                null,
            ],
            'number with dash and letter' => [
                'Dorpstraat 123-a',
                'Dorpstraat',
                '123-a',
                null,
            ],
            'number with toevoeging' => [
                'Dorpstraat 123 toev A',
                'Dorpstraat',
                '123',
                'A',
            ],
            'street with leading number' => [
                '1e Constantijn Huygensstraat 45 B',
                '1e Constantijn Huygensstraat',
                '45 B',
                null,
            ],
            'no house number' => [
                'Kerkstraat',
                null,
                null,
                null,
            ],
        ];
    }

    #[DataProvider('beAddressProvider')]
    public function testParseFullAddressBE(
        string $fullAddress,
        ?string $expectedStreet,
        ?string $expectedHouseNr,
        ?string $expectedHouseNrExt
    ): void {
        $address = new AddressDTO(
            countryIso: 'BE',
            fullAddress: $fullAddress
        );

        $this->assertSame($expectedStreet, $address->getStreet());
        $this->assertSame($expectedHouseNr, $address->getHouseNumber());
        $this->assertSame($expectedHouseNrExt, $address->getHouseNumberAddition());
    }

    public static function beAddressProvider(): array
    {
        return [
            'standard with bus' => [
                'Dorpstraat 123 bus 4',
                'Dorpstraat',
                '123',
                '4',
            ],
            'standard with b space' => [
                'Dorpstraat 123 b 4',
                'Dorpstraat 123 b',
                '4',
                null,
            ],
            'standard with letter addition' => [
                'Dorpstraat 123 b',
                'Dorpstraat',
                '123 b',
                null,
            ],
            'standard with dash' => [
                'Dorpstraat 123-a',
                'Dorpstraat',
                '123-a',
                null,
            ],
            'no house number' => [
                'Kerkstraat',
                null,
                null,
                null,
            ],
        ];
    }

    public function testParseFullAddressNonNLBE(): void
    {
        $address = new AddressDTO(
            countryIso: 'DE',
            street: 'Musterstrasse',
            houseNumber: '10',
            fullAddress: 'Musterstrasse 10'
        );

        $this->assertSame('Musterstrasse', $address->getStreet());
        $this->assertSame('10', $address->getHouseNumber());
    }

    public function testParseFullAddressNullOrEmpty(): void
    {
        $address = new AddressDTO(
            countryIso: 'NL',
            street: 'Hoofdstraat',
            houseNumber: '5',
            fullAddress: null
        );

        $this->assertSame('Hoofdstraat', $address->getStreet());
        $this->assertSame('5', $address->getHouseNumber());
    }
}

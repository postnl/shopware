<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\DTO\Request;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\PostalCodeDTO;

#[CoversClass(PostalCodeDTO::class)]
class PostalCodeDTOTest extends TestCase
{
    public function testGetters(): void
    {
        $dto = new PostalCodeDTO(
            postcode: '1234AB',
            houseNumber: '10',
            houseNumberAddition: 'A'
        );

        $this->assertSame('1234AB', $dto->getPostcode());
        $this->assertSame('10', $dto->getHouseNumber());
        $this->assertSame('A', $dto->getHouseNumberAddition());
    }

    public function testGettersWithNullAddition(): void
    {
        $dto = new PostalCodeDTO(
            postcode: '1234AB',
            houseNumber: '10'
        );

        $this->assertSame('1234AB', $dto->getPostcode());
        $this->assertSame('10', $dto->getHouseNumber());
        $this->assertNull($dto->getHouseNumberAddition());
    }
}

<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\V2\Service;

use Firstred\PostNL\PostNL;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Collection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\PostalCodeDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\PostalCodeResultCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\PostalCodeResultDTO;
use PostNL\Shopware6\Service\PostNL\Api\V2\SDK\Extension\PostcodeCheck\Entity\Response\PostalCodeResponse;
use PostNL\Shopware6\Service\PostNL\Api\V2\SDK\Extension\PostcodeCheck\Entity\Response\PostalCodeResult;
use PostNL\Shopware6\Service\PostNL\Api\V2\SDK\Extension\PostcodeCheck\PostcodeCheckExtension;
use PostNL\Shopware6\Service\PostNL\Api\V2\Service\PostalCodeService;
use Psr\Log\NullLogger;

#[CoversClass(PostalCodeService::class)]
#[UsesClass(Collection::class)]
#[UsesClass(PostalCodeDTO::class)]
#[UsesClass(PostalCodeResultDTO::class)]
#[UsesClass(PostalCodeResultCollection::class)]
#[UsesClass(AddressDTO::class)]
class PostalCodeServiceTest extends TestCase
{
    public function testCheckPostcode(): void
    {
        $mockResult = new PostalCodeResult(
            city: 'Amsterdam',
            postalCode: '1000AA',
            streetName: 'Hoofdstraat',
            houseNumber: 10,
            formattedAddress: ['Hoofdstraat 10 A', '1000AA Amsterdam'],
            houseNumberAddition: 'A'
        );

        $response = new PostalCodeResponse([$mockResult]);

        $client = new class($response) extends PostNL {
            public function __construct(private PostalCodeResponse $mockResponse) {}
            public function getPostalCode(string $postalCode, string $houseNumber, ?string $houseNumberAddition = null): PostalCodeResponse
            {
                return $this->mockResponse;
            }
        };

        $service = new PostalCodeService($client, new NullLogger());

        $dto = new PostalCodeDTO(
            postcode: '1000AA',
            houseNumber: '10',
            houseNumberAddition: 'A'
        );

        $collection = $service->checkPostcode($dto);

        $this->assertCount(1, $collection);
        $first = $collection->first();
        $this->assertInstanceOf(PostalCodeResultDTO::class, $first);
        $this->assertSame('1000AA', $first->getPostalCode());
        $this->assertSame('Hoofdstraat', $first->getStreet());
        $this->assertSame('10', $first->getHouseNumber());
        $this->assertSame('A', $first->getHouseNumberAddition());
        $this->assertSame('Amsterdam', $first->getCity());
        $this->assertSame('Hoofdstraat 10 A', $first->getFullAddress());
        $this->assertSame(['Hoofdstraat 10 A', '1000AA Amsterdam'], $first->getFormattedAddress());
    }
}

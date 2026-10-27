<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\V4\Service;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\PHPUnit\Service\PostNL\Api\V4\PostnlClientTestHelper;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Collection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\PostalCodeDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\PostalCodeResultCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\PostalCodeResultDTO;
use PostNL\Shopware6\Service\PostNL\Api\V4\Service\PostalCodeService;
use Psr\Log\NullLogger;

#[CoversClass(PostalCodeService::class)]
#[UsesClass(Collection::class)]
#[UsesClass(PostalCodeDTO::class)]
#[UsesClass(PostalCodeResultDTO::class)]
#[UsesClass(PostalCodeResultCollection::class)]
#[UsesClass(AddressDTO::class)]
class PostalCodeServiceTest extends TestCase
{
    use PostnlClientTestHelper;

    public function testCheckPostcode(): void
    {
        $mockAddress = (object)[
            'postalCode' => '1000AA',
            'streetName' => 'Hoofdstraat',
            'houseNumber' => 10,
            'city' => 'Amsterdam',
            'formattedAddress' => ['Hoofdstraat 10', '1000AA Amsterdam'],
        ];

        $response = new class([$mockAddress]) {
            public function __construct(private array $addresses) {}
            public function postalCodeAddresses(): array {
                return $this->addresses;
            }
        };

        $action = new class($response) {
            public function __construct(private object $response) {}
            public function execute(object $payload): object {
                return $this->response;
            }
        };

        $extensions = new class($action) implements \Postnl\Sdk\Extension\ClientExtensionsInterface {
            public function __construct(private object $action) {}
            public function has(string $id): bool { return true; }
            public function get(string $id): object { return $this->action; }
            public function names(): array { return ['postal-code-check']; }
        };

        $client = $this->createPostnlClient([], $extensions);

        $service = new PostalCodeService($client, new NullLogger());

        $dto = new PostalCodeDTO(
            postcode: '1000AA',
            houseNumber: '10',
            houseNumberAddition: null
        );

        $collection = $service->checkPostcode($dto);

        $this->assertCount(1, $collection);
        $first = $collection->first();
        $this->assertInstanceOf(PostalCodeResultDTO::class, $first);
        $this->assertSame('1000AA', $first->getPostalCode());
        $this->assertSame('Hoofdstraat', $first->getStreet());
        $this->assertSame('10', $first->getHouseNumber());
        $this->assertSame('Amsterdam', $first->getCity());
        $this->assertSame('Hoofdstraat 10', $first->getFullAddress());
        $this->assertSame(['Hoofdstraat 10', '1000AA Amsterdam'], $first->getFormattedAddress());
    }
}

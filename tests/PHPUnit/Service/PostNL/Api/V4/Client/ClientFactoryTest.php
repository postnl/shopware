<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\V4\Client;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\CustomerCredentialsDTO;
use PostNL\Shopware6\Service\PostNL\Api\V4\Client\Client;
use PostNL\Shopware6\Service\PostNL\Api\V4\Client\ClientFactory;
use PostNL\Shopware6\Service\PostNL\VersionProvider;
use Psr\Log\NullLogger;

#[CoversClass(ClientFactory::class)]
#[UsesClass(Client::class)]
#[UsesClass(CustomerCredentialsDTO::class)]
class ClientFactoryTest extends TestCase
{
    private VersionProvider $versionProvider;
    private ClientFactory $factory;

    protected function setUp(): void
    {
        $this->versionProvider = $this->createStub(VersionProvider::class);
        $this->versionProvider->method('getAllAsString')->willReturn('Shopware/6.7.0 PostNL/4.0.0');
        $this->factory = new ClientFactory($this->versionProvider, new NullLogger());
    }

    public function testCreateWithSandboxAndDebug(): void
    {
        $credentials = new CustomerCredentialsDTO(
            customerNumber: '11223344',
            customerCode: 'TEST'
        );

        $client = $this->factory->create('test-api-key', $credentials, true, true);

        $this->assertInstanceOf(Client::class, $client);
    }

    public function testCreateWithProductionAndNoDebug(): void
    {
        $credentials = new CustomerCredentialsDTO(
            customerNumber: '11223344',
            customerCode: 'TEST'
        );

        $client = $this->factory->create('test-api-key', $credentials, false, false);

        $this->assertInstanceOf(Client::class, $client);
    }
}

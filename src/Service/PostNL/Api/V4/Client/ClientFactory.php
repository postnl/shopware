<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\V4\Client;

use Postnl\Sdk\Client\Postnl;
use Postnl\Sdk\Enums\LoggerLevel;
use Postnl\Sdk\Service\Checkout\V1\Extension\PostalCodeCheckExtension;
use PostNL\Shopware6\Service\PostNL\Api\Common\Client\ClientFactoryInterface;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\CustomerCredentialsDTO;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

class ClientFactory implements ClientFactoryInterface
{
    public function create(
        #[\SensitiveParameter] string $apiKey,
        CustomerCredentialsDTO        $credentials,
        bool                          $sandbox = false,
        bool                          $debug = false,
        array                         $httpHeaders = [],
        LoggerInterface               $logger = new NullLogger(),
    ): Client
    {
        $factory = Postnl
            ::factory()
            ->withApiKey(apiKey: $apiKey)
            ->withSandbox(isSandbox: $sandbox)
            ->withMinLogLevel(minLogLevel: $debug ? LoggerLevel::Debug : LoggerLevel::Info)
            ->withLogger(logger: $logger);

        $factory->withCustomerCredentials(
            customerNumber: $credentials->getCustomerNumber(),
            customerCode: $credentials->getCustomerCode()
        );

        foreach ($httpHeaders as $key => $value) {
            $factory->withHttpHeader(name: $key, value: $value);
        }

        $factory->withExtension(id: 'postal-code-check', extension: PostalCodeCheckExtension::class);

        return new Client(client: $factory->make(), logger: $logger);
    }
}
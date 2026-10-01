<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\V4\Client;

use Postnl\Sdk\Client\Postnl;
use Postnl\Sdk\Enums\LoggerLevel;
use PostNL\Shopware6\Service\PostNL\Api\Common\Client\ClientFactoryInterface;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\CustomerCredentialsDTO;
use PostNL\Shopware6\Service\PostNL\VersionProvider;
use Psr\Log\LoggerInterface;

class ClientFactory implements ClientFactoryInterface
{
    public function __construct(
        protected VersionProvider $versionProvider,
        protected LoggerInterface $logger
    ) {}

    public function create(
        #[\SensitiveParameter] string $apiKey,
        CustomerCredentialsDTO        $credentials,
        bool                          $sandbox = false,
        bool                          $debug = false,
    ): Client
    {
        $factory = Postnl
            ::factory()
            ->withApiKey($apiKey)
            ->withSandbox($sandbox)
            ->withMinLogLevel($debug ? LoggerLevel::Debug : LoggerLevel::Info)
            ->withLogger($this->logger)
            ->withSourceSystem('25')
            ->withHttpHeader('X-PostNL-Client-Versions', $this->versionProvider->getAllAsString())
            ->withHttpHeader('X-PostNL-Client-Info', php_uname());

        $factory->withCustomerCredentials($credentials->getCustomerNumber(), $credentials->getCustomerCode());

        return new Client($factory->make(), $this->logger);
    }
}
<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\V4\Api;

use Postnl\Sdk\Auth\Method\ApiKeyAuth;
use Postnl\Sdk\Client\Postnl;
use Postnl\Sdk\Enums\LoggerLevel;
use PostNL\Shopware6\Service\PostNL\VersionProvider;
use PostNL\Shopware6\Service\PostNLNew\Common\Api\ClientFactoryInterface;
use PostNL\Shopware6\Service\Shopware\ConfigService;
use PostNL\Shopware6\Struct\Config\CustomerDataStruct;
use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\Context;

class ClientFactory implements ClientFactoryInterface
{
    public function __construct(
        protected ConfigService   $configService,
        protected VersionProvider $versionProvider,
        protected LoggerInterface $logger
    ) {}

    public function createClient(
        string              $apiKey,
        bool                $sandbox = false,
        bool                $debug = false,
        ?CustomerDataStruct $customerData = null
    ): Client
    {
        $factory = Postnl
            ::factory()
            ->withAuth(new ApiKeyAuth($apiKey))
            ->withSandbox($sandbox)
            ->withMinLogLevel($debug ? LoggerLevel::Debug : LoggerLevel::Info)
            ->withHttpHeader('X-PostNL-Client-Versions', $this->versionProvider->getAllAsString(Context::createDefaultContext()))
            ->withHttpHeader('X-PostNL-Client-Info', php_uname())
            ->withSourceSystem('25')
            ->withLogger($this->logger);

        if ($customerData instanceof CustomerDataStruct) {
            $factory->withCustomerCredentials($customerData->getCustomerNumber(), $customerData->getCustomerCode());
        }

        return new Client($factory->make());
    }

    public function createClientForSalesChannel(string $salesChannelId, Context $context): Client
    {
        $config = $this->configService->getConfiguration($salesChannelId, $context);

        return $this->createClient(
            $config->isSandboxMode()
                ? $config->getSandboxApiKey()
                : $config->getProductionApiKey(),
            $config->isSandboxMode(),
            $config->isDebugMode(),
            $config->getCustomerData(),
        );
    }
}
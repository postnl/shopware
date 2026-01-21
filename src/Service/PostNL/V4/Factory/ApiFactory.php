<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\V4\Factory;

use Postnl\Sdk\Auth\Config\AuthenticationConfig;
use Postnl\Sdk\Client\Postnl;
use Postnl\Sdk\Config\ClientConfig;
use Postnl\Sdk\Enums\AuthenticationTypeEnum;
use Postnl\Sdk\Middlewares\CustomMiddlewareStack;
use PostNL\Shopware6\Service\PostNL\VersionProvider;
use PostNL\Shopware6\Service\Shopware\ConfigService;
use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\Context;

class ApiFactory
{
    public function __construct(
        protected ConfigService   $configService,
        protected VersionProvider $versionProvider,
        protected LoggerInterface $logger
    ) {}

    public function createClient(
        string $apiKey,
        bool   $sandbox = false,
        bool   $debug = false,
    ): Postnl
    {
        // TODO: Add version middleware
        $middleware = new CustomMiddlewareStack();

        return new Postnl(
            config: new ClientConfig(
                authenticationConfig: new AuthenticationConfig(AuthenticationTypeEnum::API_KEY, $apiKey),
                isSandbox: $sandbox,
                debug: $debug,
                sourceSystem: '25'
            ),
            customMiddlewareStack: $middleware
        );
    }

    public function createClientForSalesChannel(string $salesChannelId, Context $context): Postnl
    {
        $config = $this->configService->getConfiguration($salesChannelId, $context);

        return $this->createClient(
            $config->isSandboxMode()
                ? $config->getSandboxApiKey()
                : $config->getProductionApiKey(),
            $config->isSandboxMode(),
            $config->isDebugMode()
        );
    }
}
<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Factory;

use PostNL\Shopware6\Service\PostNL\Api\Common\Client\ClientInterface;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\CustomerCredentialsDTO;
use PostNL\Shopware6\Service\PostNL\Api\V2\Client\ClientFactory as V2ClientFactory;
use PostNL\Shopware6\Service\PostNL\Api\V2\DTO\CustomerCredentialsDTO as V2CustomerCredentials;
use PostNL\Shopware6\Service\PostNL\Api\V4\Client\ClientFactory as V4ClientFactory;
use PostNL\Shopware6\Service\PostNL\VersionProvider;
use PostNL\Shopware6\Service\Shopware\ConfigService;
use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\Context;

class ClientFactory
{
    public function __construct(
        protected ConfigService   $configService,
        protected VersionProvider $versionProvider,
        protected LoggerInterface $logger,
    ) {}

    public function createClientForSalesChannel(string $salesChannelId, Context $context, ?ApiVersion $apiVersion = null): ClientInterface
    {
        $config = $this->configService->getConfiguration($salesChannelId, $context);

        // TODO: Make version selection available through config?
        $apiVersion ??= ApiVersion::V4;

        $clientFactory = match ($apiVersion) {
            ApiVersion::V2 => new V2ClientFactory(),
            ApiVersion::V4 => new V4ClientFactory(),
            default => throw new \RuntimeException('Invalid API version'),
        };

        $customerData = $config->getCustomerData();
        $customerCredentials = match ($apiVersion) {
            ApiVersion::V2 => new V2CustomerCredentials(
                $customerData->getCustomerNumber(),
                $customerData->getCustomerCode(),
                $customerData->getGlobalPackCustomerCode(),
                $customerData->getGlobalPackBarcodeType()
            ),
            default => new CustomerCredentialsDTO(
                $customerData->getCustomerNumber(),
                $customerData->getCustomerCode()
            ),
        };

        return $clientFactory->create(
            apiKey: $config->isSandboxMode()
                ? $config->getSandboxApiKey()
                : $config->getProductionApiKey(),
            credentials: $customerCredentials,
            sandbox: $config->isSandboxMode(),
            debug: $config->isDebugMode(),
            httpHeaders: [
                'SourceSystem' => '25',
                'X-PostNL-Client-Info' => php_uname(),
                'X-PostNL-Client-Versions' => $this->versionProvider->getAllAsString()
            ],
            logger: $this->logger,
        );
    }
}
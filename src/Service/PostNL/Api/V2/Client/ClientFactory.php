<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\V2\Client;

use Firstred\PostNL\Entity\Customer;
use PostNL\Shopware6\Service\PostNL\Api\Common\Client\ClientFactoryInterface;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\CustomerCredentialsDTO;
use PostNL\Shopware6\Service\PostNL\Api\V2\DTO\CustomerCredentialsDTO as CustomerCredentialsV2;
use PostNL\Shopware6\Service\PostNL\Api\V2\SDK\Factory\GuzzleRequestFactory;
use PostNL\Shopware6\Service\PostNL\Api\V2\SDK\PostNL;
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
        $customer = new Customer(
            CustomerNumber: $credentials->getCustomerNumber(),
            CustomerCode: $credentials->getCustomerCode(),
            CollectionLocation: '123456',
            GlobalPackCustomerCode: $credentials instanceof CustomerCredentialsV2 ? $credentials->getGlobalPackCustomerCode() : null,
            GlobalPackBarcodeType: $credentials instanceof CustomerCredentialsV2 ? $credentials->getGlobalPackBarcodeType() : null,
        );

        $requestFactory = new GuzzleRequestFactory();
        $requestFactory->addHeader('SourceSystem', 25);
        $requestFactory->addHeader('X-PostNL-Client-Versions', $this->versionProvider->getAllAsString());
        $requestFactory->addHeader('X-PostNL-Client-Info', php_uname());

        $postNL = new PostNL($customer, $apiKey, $sandbox);
        $postNL->setRequestFactory($requestFactory);

        return new Client($postNL, $this->logger);
    }
}

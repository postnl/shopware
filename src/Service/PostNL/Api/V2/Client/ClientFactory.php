<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\V2\Client;

use Firstred\PostNL\Entity\Customer;
use PostNL\Shopware6\Service\PostNL\Api\Common\Client\ClientFactoryInterface;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\CustomerCredentialsDTO;
use PostNL\Shopware6\Service\PostNL\Api\V2\DTO\CustomerCredentialsDTO as CustomerCredentialsV2;
use PostNL\Shopware6\Service\PostNL\Api\V2\SDK\Extension\ActivateReturn\ActivateReturnExtension;
use PostNL\Shopware6\Service\PostNL\Api\V2\SDK\Extension\PostcodeCheck\PostcodeCheckExtension;
use PostNL\Shopware6\Service\PostNL\Api\V2\SDK\Factory\GuzzleRequestFactory;
use PostNL\Shopware6\Service\PostNL\Api\V2\SDK\PostNL;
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
        $customer = new Customer(
            CustomerNumber: $credentials->getCustomerNumber(),
            CustomerCode: $credentials->getCustomerCode(),
            CollectionLocation: '123456',
            GlobalPackCustomerCode: $credentials instanceof CustomerCredentialsV2 ? $credentials->getGlobalPackCustomerCode() : null,
            GlobalPackBarcodeType: $credentials instanceof CustomerCredentialsV2 ? $credentials->getGlobalPackBarcodeType() : null,
        );

        $requestFactory = new GuzzleRequestFactory();
        foreach ($httpHeaders as $key => $value) {
            $requestFactory->addHeader(header: $key, value: $value);
        }

        $postNL = new PostNL(customer: $customer, apiKey: $apiKey, sandbox: $sandbox);
        $postNL->setRequestFactory(requestFactory: $requestFactory);
        $postNL->registerExtension(extension: new PostcodeCheckExtension());
        $postNL->registerExtension(extension: new ActivateReturnExtension());

        return new Client(client: $postNL, logger: $logger);
    }
}

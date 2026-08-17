<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\V2\Api;

use Firstred\PostNL\Entity\Address;
use Firstred\PostNL\Entity\Customer;
use Firstred\PostNL\Exception\InvalidArgumentException;
use PostNL\Shopware6\Component\PostNL\Factory\GuzzleRequestFactory;
use PostNL\Shopware6\Component\PostNL\PostNL;
use PostNL\Shopware6\Exception\PostNL\ClientCreationException;
use PostNL\Shopware6\Service\Memo\StringHelper;
use PostNL\Shopware6\Service\PostNL\VersionProvider;
use PostNL\Shopware6\Service\PostNLNew\Common\Api\ClientFactoryInterface;
use PostNL\Shopware6\Service\Shopware\ConfigService;
use PostNL\Shopware6\Struct\Config\CustomerDataStruct;
use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\Context;

class ClientFactory implements ClientFactoryInterface
{
    public function __construct(
        protected ConfigService $configService,
        protected VersionProvider $versionProvider,
        protected LoggerInterface $logger
    ) {}

    public function createClient(
        string $apiKey,
        bool   $sandbox = false,
        bool   $debug = false,
        CustomerDataStruct $customerData = null,
//        array  $senderAddress = []
    ): Client
    {
        $this->logger->debug("Creating API client", [
            'apiKey' => StringHelper::obfuscate($apiKey),
            'sandbox' => $sandbox,
            'customerData' => $customerData,
//            'senderAddress' => $senderAddress,
        ]);

        try {
            $customer = Customer::create($customerData->getVarsForApi());
            $customer->setCollectionLocation('123456');
//            $customer->setAddress((Address::create($senderAddress))->setAddressType('02'));

            $requestFactory = new GuzzleRequestFactory();
            $requestFactory->addHeader('SourceSystem', 25);
            $requestFactory->addHeader('X-PostNL-Client-Versions', $this->versionProvider->getAllAsString(Context::createDefaultContext()));

            if (function_exists("php_uname")) {
                $requestFactory->addHeader('X-PostNL-Client-Info', php_uname());
            }

            $postNL = new PostNL($customer, $apiKey, $sandbox);
            $postNL->setRequestFactory($requestFactory);

            return new Client($postNL,$this->logger);
        } catch (InvalidArgumentException $e) {
            $this->logger->critical($e->getMessage(), [
                'apiKey' => StringHelper::obfuscate($apiKey),
                'sandbox' => $sandbox,
                'customerData' => $customerData,
//                'senderAddress' => $senderAddress,
            ]);

            throw new ClientCreationException([
                'apiKey' => StringHelper::obfuscate($apiKey),
                'sandbox' => $sandbox,
                'customerData' => $customerData,
//                'senderAddress' => $senderAddress,
            ], $e);
        }
    }

    public function createClientForSalesChannel(string $salesChannelId, Context $context): Client
    {
        $this->logger->debug("Creating API client for saleschannel", [
            'salesChannelId' => $salesChannelId,
        ]);

        $config = $this->configService->getConfiguration($salesChannelId, $context);

        return $this->createClient(
            $config->isSandboxMode()
                ? $config->getSandboxApiKey()
                : $config->getProductionApiKey(),
            $config->isSandboxMode(),
            $config->isDebugMode(),
            $config->getCustomerData(),
//            $config->getSenderAddress()
        );
    }
}

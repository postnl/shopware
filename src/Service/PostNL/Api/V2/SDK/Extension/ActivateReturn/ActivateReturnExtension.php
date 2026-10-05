<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\V2\SDK\Extension\ActivateReturn;

use Firstred\PostNL\Exception\CifDownException;
use Firstred\PostNL\Exception\CifException;
use Firstred\PostNL\Exception\HttpClientException;
use Firstred\PostNL\Exception\InvalidArgumentException;
use Firstred\PostNL\Exception\InvalidConfigurationException;
use Firstred\PostNL\Exception\ResponseException;
use ParagonIE\HiddenString\HiddenString;
use PostNL\Shopware6\Service\PostNL\Api\V2\SDK\Extension\ActivateReturn\Entity\Request\ActivateReturn;
use PostNL\Shopware6\Service\PostNL\Api\V2\SDK\Extension\ActivateReturn\Entity\Response\ActivateReturnResponse;
use PostNL\Shopware6\Service\PostNL\Api\V2\SDK\Extension\ActivateReturn\Service\ActivateReturnService;
use PostNL\Shopware6\Service\PostNL\Api\V2\SDK\Extension\ActivateReturn\Service\ActivateReturnServiceInterface;
use PostNL\Shopware6\Service\PostNL\Api\V2\SDK\Extension\Extension;
use PostNL\Shopware6\Service\PostNL\Api\V2\SDK\PostNL;

class ActivateReturnExtension extends Extension
{
    protected PostNL       $client;
    protected HiddenString $apiKey;

    protected ActivateReturnServiceInterface $activateReturnService;

    /**
     * @return ActivateReturnServiceInterface
     * @throws \Firstred\PostNL\Exception\InvalidArgumentException
     */
    public function getActivateReturnService(): ActivateReturnServiceInterface
    {
        if (!isset($this->activateReturnService)) {
            $this->setActivateReturnService(
                activateReturnService: new ActivateReturnService(
                    apiKey: $this->apiKey,
                    sandbox: $this->client->getSandbox(),
                    httpClient: $this->client->getHttpClient(),
                    requestFactory: $this->client->getRequestFactory(),
                    streamFactory: $this->client->getStreamFactory(),
                )
            );
        }
        return $this->activateReturnService;
    }

    /**
     * @param ActivateReturnServiceInterface $activateReturnService
     * @return void
     */
    public function setActivateReturnService(ActivateReturnServiceInterface $activateReturnService): void
    {
        $this->activateReturnService = $activateReturnService;
    }

    /**
     * @param string $barcode
     * @return ActivateReturnResponse
     * @throws CifDownException
     * @throws CifException
     * @throws HttpClientException
     * @throws InvalidArgumentException
     * @throws InvalidConfigurationException
     * @throws ResponseException
     */
    public function activateReturn(string $barcode): ActivateReturnResponse
    {
        return $this->getActivateReturnService()->activateReturn(
            activateReturn: new ActivateReturn(
                customerNumber: $this->client->getCustomer()->getCustomerNumber(),
                customerCode: $this->client->getCustomer()->getCustomerCode(),
                barcode: $barcode
            )
        );
    }

    protected function getServices(): \Generator
    {
        yield $this->getActivateReturnService();
    }
}
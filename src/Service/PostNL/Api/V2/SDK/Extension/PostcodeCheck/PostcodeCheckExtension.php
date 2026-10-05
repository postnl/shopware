<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\V2\SDK\Extension\PostcodeCheck;

use Firstred\PostNL\Exception\CifDownException;
use Firstred\PostNL\Exception\CifException;
use Firstred\PostNL\Exception\HttpClientException;
use Firstred\PostNL\Exception\InvalidArgumentException;
use Firstred\PostNL\Exception\InvalidConfigurationException;
use Firstred\PostNL\Exception\ResponseException;
use PostNL\Shopware6\Service\PostNL\Api\V2\SDK\Extension\Extension;
use PostNL\Shopware6\Service\PostNL\Api\V2\SDK\Extension\PostcodeCheck\Entity\Request\PostalCode;
use PostNL\Shopware6\Service\PostNL\Api\V2\SDK\Extension\PostcodeCheck\Entity\Response\PostalCodeResponse;
use PostNL\Shopware6\Service\PostNL\Api\V2\SDK\Extension\PostcodeCheck\Service\PostalcodeCheckService;
use PostNL\Shopware6\Service\PostNL\Api\V2\SDK\Extension\PostcodeCheck\Service\PostalcodeCheckServiceInterface;

class PostcodeCheckExtension extends Extension
{
    protected ?PostalcodeCheckServiceInterface $postalcodeCheckService = null;

    /**
     * @return PostalcodeCheckServiceInterface
     * @throws \Firstred\PostNL\Exception\InvalidArgumentException
     */
    public function getPostalcodeCheckService(): PostalcodeCheckServiceInterface
    {
        if (!isset($this->postalcodeCheckService)) {
            $this->setPostalCodeCheckService(
                postalcodeCheckService: new PostalcodeCheckService(
                    apiKey: $this->apiKey,
                    sandbox: $this->client->getSandbox(),
                    httpClient: $this->client->getHttpClient(),
                    requestFactory: $this->client->getRequestFactory(),
                    streamFactory: $this->client->getStreamFactory(),
                )
            );
        }
        return $this->postalcodeCheckService;
    }

    /**
     * @param PostalcodeCheckServiceInterface $postalcodeCheckService
     * @return void
     */
    public function setPostalcodeCheckService(PostalcodeCheckServiceInterface $postalcodeCheckService): void
    {
        $this->postalcodeCheckService = $postalcodeCheckService;
    }

    /**
     * @param string      $postalCode
     * @param string      $houseNumber
     * @param string|null $houseNumberAddition
     * @return PostalCodeResponse
     * @throws CifDownException
     * @throws CifException
     * @throws HttpClientException
     * @throws InvalidArgumentException
     * @throws InvalidConfigurationException
     * @throws ResponseException
     */
    public function getPostalCode(string $postalCode, string $houseNumber, ?string $houseNumberAddition = null): PostalCodeResponse
    {
        return $this->getPostalcodeCheckService()->postalcodeCheck(
            postalCode: new PostalCode(
                postalCode: $postalCode,
                houseNumber: $houseNumber,
                houseNumberAddition: $houseNumberAddition
            )
        );
    }

    protected function getServices(): \Generator
    {
        yield $this->getPostalcodeCheckService();
    }
}
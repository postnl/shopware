<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\V2\SDK\Extension;

use Firstred\PostNL\HttpClient\HttpClientInterface;
use Firstred\PostNL\Service\AbstractService;
use ParagonIE\HiddenString\HiddenString;
use PostNL\Shopware6\Service\PostNL\Api\V2\SDK\PostNL;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

abstract class Extension implements ExtensionInterface
{
    protected PostNL       $client;
    protected HiddenString $apiKey;

    /**
     * @return \Generator<AbstractService>
     */
    abstract protected function getServices(): \Generator;

    public function setClient(PostNL $client): void
    {
        $this->client = $client;
    }

    public function setApiKey(HiddenString $apiKey): void
    {
        $this->apiKey = $apiKey;
        foreach ($this->getServices() as $service) {
            $service->setApiKey(apiKey: $this->apiKey);
        }
    }

    public function setSandbox(bool $sandbox): void
    {
        foreach ($this->getServices() as $service) {
            $service->setSandbox(sandbox: $sandbox);
        }
    }

    public function setHttpClient(HttpClientInterface $httpClient): void
    {
        foreach ($this->getServices() as $service) {
            $service->setHttpClient(httpClient: $httpClient);
        }
    }

    public function setRequestFactory(RequestFactoryInterface $requestFactory): void
    {
        foreach ($this->getServices() as $service) {
            $service->setRequestFactory(requestFactory: $requestFactory);
        }
    }

    public function setStreamFactory(StreamFactoryInterface $streamFactory): void
    {
        foreach ($this->getServices() as $service) {
            $service->setStreamFactory(streamFactory: $streamFactory);
        }
    }
}
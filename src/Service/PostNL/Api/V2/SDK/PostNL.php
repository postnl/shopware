<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\V2\SDK;

use Firstred\PostNL\HttpClient\HttpClientInterface;
use Firstred\PostNL\PostNL as BaseClient;
use ParagonIE\HiddenString\HiddenString;
use PostNL\Shopware6\Service\PostNL\Api\V2\SDK\Extension\ExtensionInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

class PostNL extends BaseClient
{
    /** @var array<class-string, ExtensionInterface> */
    protected array $extensions = [];

    public function registerExtension(ExtensionInterface $extension): self
    {
        $extension->setClient($this);
        $extension->setApiKey($this->apiKey);

        $this->extensions[$extension::class] = $extension;
        return $this;
    }

    public function __call(string $name, array $arguments)
    {
        foreach ($this->extensions as $extension) {
            if (method_exists($extension, $name)) {
                return $extension->$name(...$arguments);
            }
        }

        throw new \BadMethodCallException("Method {$name} not found in client or plugins.");
    }

    public function setApiKey(HiddenString|string $apiKey): static
    {
        parent::setApiKey($apiKey);

        foreach ($this->extensions as $extension) {
            $extension->setApiKey($this->apiKey);
        }

        return $this;
    }

    public function setSandbox(bool $sandbox): static
    {
        parent::setSandbox($sandbox);

        foreach ($this->extensions as $extension) {
            $extension->setSandbox(sandbox: $sandbox);
        }

        return $this;
    }

    public function setHttpClient(HttpClientInterface $httpClient): static
    {
        parent::setHttpClient($httpClient);

        foreach ($this->extensions as $extension) {
            $extension->setHttpClient(httpClient: $httpClient);
        }

        return $this;
    }

    public function setRequestFactory(RequestFactoryInterface $requestFactory): static
    {
        parent::setRequestFactory($requestFactory);

        foreach ($this->extensions as $extension) {
            $extension->setRequestFactory(requestFactory: $requestFactory);
        }

        return $this;
    }

    public function setStreamFactory(StreamFactoryInterface $streamFactory): static
    {
        parent::setStreamFactory($streamFactory);

        foreach ($this->extensions as $extension) {
            $extension->setStreamFactory(streamFactory: $streamFactory);
        }

        return $this;
    }
}

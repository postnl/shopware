<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\V2\SDK\Extension;

use Firstred\PostNL\HttpClient\HttpClientInterface;
use ParagonIE\HiddenString\HiddenString;
use PostNL\Shopware6\Service\PostNL\Api\V2\SDK\PostNL;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

interface ExtensionInterface
{
    public function setClient(PostNL $client): void;

    public function setApiKey(HiddenString $apiKey): void;

    public function setSandbox(bool $sandbox): void;

    public function setHttpClient(HttpClientInterface $httpClient): void;

    public function setRequestFactory(RequestFactoryInterface $requestFactory): void;

    public function setStreamFactory(StreamFactoryInterface $streamFactory): void;
}
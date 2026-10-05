<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\Client;

use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\CustomerCredentialsDTO;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

interface ClientFactoryInterface
{
    /**
     * @param array<string, string> $httpHeaders
     */
    public function create(
        #[\SensitiveParameter] string $apiKey,
        CustomerCredentialsDTO        $credentials,
        bool                          $sandbox = false,
        bool                          $debug = false,
        array                         $httpHeaders = [],
        LoggerInterface               $logger = new NullLogger(),
    ): ClientInterface;
}
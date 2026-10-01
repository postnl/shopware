<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\Client;

use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\CustomerCredentialsDTO;

interface ClientFactoryInterface
{
    public function create(
        #[\SensitiveParameter] string $apiKey,
        CustomerCredentialsDTO        $credentials,
        bool                          $sandbox = false,
        bool                          $debug = false,
    ): ClientInterface;
}
<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\V4\Api;

use PostNL\Shopware6\Service\PostNL\Common\Api\ClientInterface;

class Client implements ClientInterface
{
    public function __construct(
        protected \Postnl\Sdk\Client\Client $client
    ) {}
}
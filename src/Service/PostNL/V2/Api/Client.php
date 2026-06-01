<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\V2\Api;

use Firstred\PostNL\PostNL;
use PostNL\Shopware6\Service\PostNL\Common\Api\ClientInterface;

class Client implements ClientInterface
{
    public function __construct(
        protected PostNL $client
    ) {}
}
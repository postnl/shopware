<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\VersionProvider;

use PostNL\Shopware6\Service\PostNL\Factory\ApiVersion;

class ShopwareVersionProvider implements VersionProviderInterface
{
    public function __construct(
        protected string $shopwareVersion
    ) {}

    public function getName(): string
    {
        return 'Shopware';
    }

    public function getVersion(): string
    {
        return $this->shopwareVersion;
    }

    public function supports(ApiVersion $apiVersion): bool
    {
        return true;
    }
}

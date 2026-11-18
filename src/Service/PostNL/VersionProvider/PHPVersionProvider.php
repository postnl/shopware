<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\VersionProvider;

use PostNL\Shopware6\Service\PostNL\Factory\ApiVersion;

class PHPVersionProvider implements VersionProviderInterface
{
    public function getName(): string
    {
        return 'PHP';
    }

    public function getVersion(): string
    {
        return phpversion();
    }

    public function supports(ApiVersion $apiVersion): bool
    {
        return true;
    }
}

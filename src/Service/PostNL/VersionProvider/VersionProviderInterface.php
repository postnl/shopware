<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\VersionProvider;

use PostNL\Shopware6\Service\PostNL\Factory\ApiVersion;

interface VersionProviderInterface
{
    public function getName(): string;

    public function getVersion(): string;

    public function supports(ApiVersion $apiVersion): bool;
}

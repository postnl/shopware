<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\VersionProvider;

use PostNL\Shopware6\Service\PostNL\Factory\ApiVersion;

class PostNLV4SDKVersionProvider extends AbstractComposerPackageVersionProvider
{
    public const PACKAGE_NAME = 'postnl/api-client-sdk';

    public function getPackageName(): string
    {
        return self::PACKAGE_NAME;
    }

    public function supports(ApiVersion $apiVersion): bool
    {
        return $apiVersion === ApiVersion::V4;
    }
}

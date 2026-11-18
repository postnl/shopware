<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL;

use PostNL\Shopware6\Service\PostNL\Factory\ApiVersion;
use PostNL\Shopware6\Service\PostNL\VersionProvider\VersionProviderInterface;

class VersionProvider
{
    /**
     * @param iterable<VersionProviderInterface> $providers
     */
    public function __construct(
        protected iterable $providers
    ) {}

    public function getAllAsString(?ApiVersion $apiVersion = null): string
    {
        $versions = [];

        foreach ($this->getAll($apiVersion) as $key => $version) {
            $versions[] = sprintf('%s/%s', $key, $version);
        }

        return implode(' ', $versions);
    }

    public function getAll(?ApiVersion $apiVersion = null): array
    {
        $apiVersion ??= ApiVersion::V4;
        $versions = [];

        foreach ($this->providers as $provider) {
            if (!$provider->supports($apiVersion)) {
                continue;
            }

            $version = $provider->getVersion();
            if ($version === '') {
                continue;
            }

            $versions[$provider->getName()] = $version;
        }

        return array_filter($versions);
    }
}
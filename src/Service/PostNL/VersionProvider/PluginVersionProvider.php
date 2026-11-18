<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\VersionProvider;

use PostNL\Shopware6\Service\PostNL\Factory\ApiVersion;
use PostNL\Shopware6\Service\Shopware\PluginService;
use Shopware\Core\Framework\Context;

class PluginVersionProvider implements VersionProviderInterface
{
    public function __construct(
        protected PluginService $pluginService
    ) {}

    public function getName(): string
    {
        return $this->pluginService->getPluginName();
    }

    public function getVersion(): string
    {
        return $this->pluginService->getVersion(Context::createCLIContext());
    }

    public function supports(ApiVersion $apiVersion): bool
    {
        return true;
    }
}

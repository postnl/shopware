<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\VersionProvider;

use PostNL\Shopware6\Service\PostNL\Factory\ApiVersion;
use PostNL\Shopware6\Service\Shopware\PluginService;
use Shopware\Core\Framework\Context;

abstract class AbstractComposerPackageVersionProvider implements VersionProviderInterface
{
    private array $composerPackages = [];

    public function __construct(
        protected string $shopwareRootPath,
        protected PluginService $pluginService
    ) {}

    public function getName(): string
    {
        return 'SDK';
    }

    abstract public function getPackageName(): string;

    public function getVersion(): string
    {
        if (empty($this->composerPackages)) {
            $path = $this->pluginService->getPath(Context::createCLIContext());
            $fullPath = sprintf(
                '%s/%s/%s',
                rtrim($this->shopwareRootPath, '/'),
                rtrim($path, '/'),
                'vendor/composer/installed.php'
            );

            if (!file_exists($fullPath)) {
                return '';
            }

            try {
                $this->composerPackages = include $fullPath;
            } catch (\Throwable $exception) {
                return '';
            }
        }

        $packageName = $this->getPackageName();
        if (!isset($this->composerPackages['versions'][$packageName]['pretty_version'])) {
            return '';
        }

        return (string) $this->composerPackages['versions'][$packageName]['pretty_version'];
    }

    abstract public function supports(ApiVersion $apiVersion): bool;
}

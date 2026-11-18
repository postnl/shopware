<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\VersionProvider;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Factory\ApiVersion;
use PostNL\Shopware6\Service\PostNL\VersionProvider\PluginVersionProvider;
use PostNL\Shopware6\Service\Shopware\PluginService;
use Shopware\Core\Framework\Context;

#[CoversClass(PluginVersionProvider::class)]
class PluginVersionProviderTest extends TestCase
{
    public function testGetName(): void
    {
        $pluginService = $this->createMock(PluginService::class);
        $pluginService->method('getPluginName')->willReturn('PostNLShopware');

        $provider = new PluginVersionProvider($pluginService);

        $this->assertSame('PostNLShopware', $provider->getName());
    }

    public function testGetVersion(): void
    {
        $pluginService = $this->createMock(PluginService::class);
        $pluginService->method('getVersion')
            ->with($this->isInstanceOf(Context::class))
            ->willReturn('6.0.0-beta3');

        $provider = new PluginVersionProvider($pluginService);

        $this->assertSame('6.0.0-beta3', $provider->getVersion());
    }

    public function testSupports(): void
    {
        $pluginService = $this->createMock(PluginService::class);
        $provider = new PluginVersionProvider($pluginService);

        $this->assertTrue($provider->supports(ApiVersion::V2));
        $this->assertTrue($provider->supports(ApiVersion::V4));
    }
}

<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\VersionProvider;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Factory\ApiVersion;
use PostNL\Shopware6\Service\PostNL\VersionProvider\AbstractComposerPackageVersionProvider;
use PostNL\Shopware6\Service\PostNL\VersionProvider\PostNLV4SDKVersionProvider;
use PostNL\Shopware6\Service\Shopware\PluginService;
use Shopware\Core\Framework\Context;

#[CoversClass(PostNLV4SDKVersionProvider::class)]
#[CoversClass(AbstractComposerPackageVersionProvider::class)]
class PostNLV4SDKVersionProviderTest extends TestCase
{
    public function testGetName(): void
    {
        $pluginService = $this->createMock(PluginService::class);
        $provider = new PostNLV4SDKVersionProvider('/root/path', $pluginService);

        $this->assertSame('SDK', $provider->getName());
    }

    public function testGetPackageName(): void
    {
        $pluginService = $this->createMock(PluginService::class);
        $provider = new PostNLV4SDKVersionProvider('/root/path', $pluginService);

        $this->assertSame('postnl/api-client-sdk', $provider->getPackageName());
    }

    public function testSupports(): void
    {
        $pluginService = $this->createMock(PluginService::class);
        $provider = new PostNLV4SDKVersionProvider('/root/path', $pluginService);

        $this->assertTrue($provider->supports(ApiVersion::V4));
        $this->assertFalse($provider->supports(ApiVersion::V2));
    }

    public function testGetVersionReturnsEmptyWhenFileNotFound(): void
    {
        $pluginService = $this->createMock(PluginService::class);
        $pluginService->method('getPath')
            ->with($this->isInstanceOf(Context::class))
            ->willReturn('custom/plugins/NonExistent');

        $provider = new PostNLV4SDKVersionProvider('/non/existent/path', $pluginService);

        $this->assertSame('', $provider->getVersion());
    }
}

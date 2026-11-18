<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Factory\ApiVersion;
use PostNL\Shopware6\Service\PostNL\VersionProvider;
use PostNL\Shopware6\Service\PostNL\VersionProvider\VersionProviderInterface;

#[CoversClass(VersionProvider::class)]
class VersionProviderTest extends TestCase
{
    public function testGetAllWithApiVersionV2(): void
    {
        $provider1 = $this->createMock(VersionProviderInterface::class);
        $provider1->method('supports')->with(ApiVersion::V2)->willReturn(true);
        $provider1->method('getName')->willReturn('Shopware');
        $provider1->method('getVersion')->willReturn('6.7.0.0');

        $provider2 = $this->createMock(VersionProviderInterface::class);
        $provider2->method('supports')->with(ApiVersion::V2)->willReturn(true);
        $provider2->method('getName')->willReturn('SDK');
        $provider2->method('getVersion')->willReturn('2.0.14');

        $provider3 = $this->createMock(VersionProviderInterface::class);
        $provider3->method('supports')->with(ApiVersion::V2)->willReturn(false);
        $provider3->method('getName')->willReturn('SDK');
        $provider3->method('getVersion')->willReturn('4.1.0');

        $versionProvider = new VersionProvider([$provider1, $provider2, $provider3]);

        $result = $versionProvider->getAll(ApiVersion::V2);

        $this->assertEquals([
            'Shopware' => '6.7.0.0',
            'SDK' => '2.0.14',
        ], $result);
    }

    public function testGetAllWithApiVersionV4(): void
    {
        $provider1 = $this->createMock(VersionProviderInterface::class);
        $provider1->method('supports')->with(ApiVersion::V4)->willReturn(true);
        $provider1->method('getName')->willReturn('Shopware');
        $provider1->method('getVersion')->willReturn('6.7.0.0');

        $provider2 = $this->createMock(VersionProviderInterface::class);
        $provider2->method('supports')->with(ApiVersion::V4)->willReturn(false);
        $provider2->method('getName')->willReturn('SDK');
        $provider2->method('getVersion')->willReturn('2.0.14');

        $provider3 = $this->createMock(VersionProviderInterface::class);
        $provider3->method('supports')->with(ApiVersion::V4)->willReturn(true);
        $provider3->method('getName')->willReturn('SDK');
        $provider3->method('getVersion')->willReturn('4.1.0');

        $versionProvider = new VersionProvider([$provider1, $provider2, $provider3]);

        $result = $versionProvider->getAll(ApiVersion::V4);

        $this->assertEquals([
            'Shopware' => '6.7.0.0',
            'SDK' => '4.1.0',
        ], $result);
    }

    public function testGetAllDefaultsToV4(): void
    {
        $provider = $this->createMock(VersionProviderInterface::class);
        $provider->expects($this->once())->method('supports')->with(ApiVersion::V4)->willReturn(true);
        $provider->method('getName')->willReturn('Shopware');
        $provider->method('getVersion')->willReturn('6.7.0.0');

        $versionProvider = new VersionProvider([$provider]);

        $result = $versionProvider->getAll();

        $this->assertEquals(['Shopware' => '6.7.0.0'], $result);
    }

    public function testGetAllExcludesEmptyVersion(): void
    {
        $provider1 = $this->createMock(VersionProviderInterface::class);
        $provider1->method('supports')->willReturn(true);
        $provider1->method('getName')->willReturn('Shopware');
        $provider1->method('getVersion')->willReturn('6.7.0.0');

        $provider2 = $this->createMock(VersionProviderInterface::class);
        $provider2->method('supports')->willReturn(true);
        $provider2->method('getName')->willReturn('SDK');
        $provider2->method('getVersion')->willReturn('');

        $versionProvider = new VersionProvider([$provider1, $provider2]);

        $result = $versionProvider->getAll(ApiVersion::V4);

        $this->assertEquals(['Shopware' => '6.7.0.0'], $result);
    }

    public function testGetAllAsString(): void
    {
        $provider1 = $this->createMock(VersionProviderInterface::class);
        $provider1->method('supports')->willReturn(true);
        $provider1->method('getName')->willReturn('Shopware');
        $provider1->method('getVersion')->willReturn('6.7.0.0');

        $provider2 = $this->createMock(VersionProviderInterface::class);
        $provider2->method('supports')->willReturn(true);
        $provider2->method('getName')->willReturn('PostNLShopware');
        $provider2->method('getVersion')->willReturn('6.0.0');

        $provider3 = $this->createMock(VersionProviderInterface::class);
        $provider3->method('supports')->willReturn(true);
        $provider3->method('getName')->willReturn('SDK');
        $provider3->method('getVersion')->willReturn('4.1.0');

        $provider4 = $this->createMock(VersionProviderInterface::class);
        $provider4->method('supports')->willReturn(true);
        $provider4->method('getName')->willReturn('PHP');
        $provider4->method('getVersion')->willReturn('8.2.20');

        $versionProvider = new VersionProvider([$provider1, $provider2, $provider3, $provider4]);

        $result = $versionProvider->getAllAsString(ApiVersion::V4);

        $this->assertSame('Shopware/6.7.0.0 PostNLShopware/6.0.0 SDK/4.1.0 PHP/8.2.20', $result);
    }
}

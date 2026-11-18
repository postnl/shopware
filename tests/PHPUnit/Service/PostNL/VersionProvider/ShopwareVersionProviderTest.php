<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\VersionProvider;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Factory\ApiVersion;
use PostNL\Shopware6\Service\PostNL\VersionProvider\ShopwareVersionProvider;

#[CoversClass(ShopwareVersionProvider::class)]
class ShopwareVersionProviderTest extends TestCase
{
    public function testGetName(): void
    {
        $provider = new ShopwareVersionProvider('6.7.0.0');

        $this->assertSame('Shopware', $provider->getName());
    }

    public function testGetVersion(): void
    {
        $provider = new ShopwareVersionProvider('6.7.0.0');

        $this->assertSame('6.7.0.0', $provider->getVersion());
    }

    public function testSupports(): void
    {
        $provider = new ShopwareVersionProvider('6.7.0.0');

        $this->assertTrue($provider->supports(ApiVersion::V2));
        $this->assertTrue($provider->supports(ApiVersion::V4));
    }
}

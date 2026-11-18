<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\VersionProvider;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Factory\ApiVersion;
use PostNL\Shopware6\Service\PostNL\VersionProvider\PHPVersionProvider;

#[CoversClass(PHPVersionProvider::class)]
class PHPVersionProviderTest extends TestCase
{
    public function testGetName(): void
    {
        $provider = new PHPVersionProvider();

        $this->assertSame('PHP', $provider->getName());
    }

    public function testGetVersion(): void
    {
        $provider = new PHPVersionProvider();

        $this->assertSame(phpversion(), $provider->getVersion());
    }

    public function testSupports(): void
    {
        $provider = new PHPVersionProvider();

        $this->assertTrue($provider->supports(ApiVersion::V2));
        $this->assertTrue($provider->supports(ApiVersion::V4));
    }
}

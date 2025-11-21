<?php

declare(strict_types=1);

namespace Tests\Feature\Config;

use InvalidArgumentException;
use LogicException;
use Postnl\Sdk\Config\ApiKeySecret;
use Tests\Feature\AbstractTestCase;

final class ApiKeySecretTest extends AbstractTestCase
{
    public function testRejectsEmptyApiKey(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new ApiKeySecret('');
    }

    public function testRejectsWhitespaceOnlyApiKey(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new ApiKeySecret('   ');
    }

    public function testGetApiKeyReturnsRawValue(): void
    {
        $secret = new ApiKeySecret('abc123');
        $this->assertSame('abc123', $secret->getApiKey());
    }

    public function testStringIsMasked(): void
    {
        $secret = new ApiKeySecret('abc123');
        $this->assertSame(ApiKeySecret::REDACT_PLACEHOLDER, (string) $secret);
    }

    public function testDebugInfoIsRedacted(): void
    {
        $secret = new ApiKeySecret('abc123');
        $debug = $secret->__debugInfo();
        $this->assertIsArray($debug);
        $this->assertArrayHasKey('value', $debug);
        $this->assertSame(ApiKeySecret::REDACT_PLACEHOLDER, $debug['value']);
    }

    public function testSerializeReturnsEmptyArray(): void
    {
        $secret = new ApiKeySecret('abc123');

        $this->assertSame([], $secret->__serialize());
    }

    public function testSetStateAlwaysThrowsException(): void
    {
        $this->expectException(LogicException::class);

        ApiKeySecret::__set_state(['value' => 'nope']);
    }
}

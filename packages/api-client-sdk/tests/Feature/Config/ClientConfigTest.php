<?php

declare(strict_types=1);

namespace Tests\Feature\Config;

use Tests\Feature\AbstractTestCase;
use InvalidArgumentException;
use Postnl\Sdk\Config\ClientConfig;

final class ClientConfigTest extends AbstractTestCase
{
    /**
     * @return array<string, array{isSandbox: bool, expectedBaseUri: string}>
     */
    public static function sandboxProvider(): array
    {
        return [
            'sandbox' => ['isSandbox' => true, 'expectedBaseUri' => 'https://api-sandbox.postnl.nl/'],
            'prod'    => ['isSandbox' => false, 'expectedBaseUri' => 'https://api.postnl.nl/'],
        ];
    }

    /**
     * @dataProvider sandboxProvider
     */
    public function testBaseUriDependsOnEnvironment(bool $isSandbox, string $expectedBaseUri): void
    {
        $config = new ClientConfig(apiKey: 'api-key', isSandbox: $isSandbox);
        $this->assertSame($expectedBaseUri, $config->baseUri);
    }

    public function testApiKeyAccessorReturnsRawSecret(): void
    {
        $config = new ClientConfig(apiKey: 'very-secret-key');

        $this->assertSame('very-secret-key', $config->apiKey());
    }

    public function testConstructorThrowsOnEmptyApiKey(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new ClientConfig(apiKey: '');

        $this->expectException(InvalidArgumentException::class);
        new ClientConfig(apiKey: '   ');
    }

    public function testFromArrayUsesDefaultsAndOverrides(): void
    {
        $config = ClientConfig::fromArray([
            'apiKey'         => 'api-key',
            'isSandbox'      => false,
            'timeout'        => 20,
            'connectTimeout' => 7,
            'maxRetries'     => 5,
            'retryDelayMs'   => 1500,
            'verifySsl'      => false,
            // debug/log* left unset → defaults
            'sourceSystem'   => '35',
        ]);

        // overrides
        $this->assertSame('api-key', $config->apiKey());
        $this->assertFalse($config->isSandbox);
        $this->assertSame('https://api.postnl.nl/', $config->baseUri);
        $this->assertSame(20, $config->timeout);
        $this->assertSame(7, $config->connectTimeout);
        $this->assertSame(5, $config->maxRetries);
        $this->assertSame(1500, $config->retryDelayMs);
        $this->assertFalse($config->verifySsl);
        $this->assertSame('35', $config->sourceSystem);

        // defaults
        $this->assertFalse($config->debug);
        $this->assertFalse($config->logRequest);
        $this->assertFalse($config->logResponse);
    }

    public function testFromArrayThrowsOnMissingOrEmptyApiKey(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ClientConfig::fromArray([]);
    }

    public function testFromEnvReadsValuesWhenSet(): void // TODO:
    {
        $backup = [
            'POSTNL_API_KEY'         => getenv('POSTNL_API_KEY') ?: null,
            'POSTNL_ENVIRONMENT'     => getenv('POSTNL_ENVIRONMENT') ?: null,
            'POSTNL_HTTP_TIMEOUT'    => getenv('POSTNL_HTTP_TIMEOUT') ?: null,
            'POSTNL_CONNECT_TIMEOUT' => getenv('POSTNL_CONNECT_TIMEOUT') ?: null,
            'POSTNL_MAX_RETRIES'     => getenv('POSTNL_MAX_RETRIES') ?: null,
            'POSTNL_RETRY_DELAY_MS'  => getenv('POSTNL_RETRY_DELAY_MS') ?: null,
            'POSTNL_VERIFY_SSL'      => getenv('POSTNL_VERIFY_SSL') ?: null,
            'POSTNL_DEBUG'           => getenv('POSTNL_DEBUG') ?: null,
            'POSTNL_LOG_REQUEST'     => getenv('POSTNL_LOG_REQUEST') ?: null,
            'POSTNL_LOG_RESPONSE'    => getenv('POSTNL_LOG_RESPONSE') ?: null,
            'POSTNL_SOURCE_SYSTEM'   => getenv('POSTNL_SOURCE_SYSTEM') ?: null,
        ];

        try {
            putenv('POSTNL_API_KEY=env-key');
            putenv('POSTNL_ENVIRONMENT=production'); // -> isSandbox=false
            putenv('POSTNL_HTTP_TIMEOUT=22');
            putenv('POSTNL_CONNECT_TIMEOUT=6');
            putenv('POSTNL_MAX_RETRIES=4');
            putenv('POSTNL_RETRY_DELAY_MS=1200');
            putenv('POSTNL_VERIFY_SSL=true');
            putenv('POSTNL_DEBUG=true');
            putenv('POSTNL_LOG_REQUEST=true');
            putenv('POSTNL_LOG_RESPONSE=true');
            putenv('POSTNL_SOURCE_SYSTEM=25');

            $config = ClientConfig::fromEnv();

            $this->assertSame('env-key', $config->apiKey());
            $this->assertFalse($config->isSandbox);
            $this->assertSame('https://api.postnl.nl/', $config->baseUri);
            $this->assertSame(22, $config->timeout);
            $this->assertSame(6, $config->connectTimeout);
            $this->assertSame(4, $config->maxRetries);
            $this->assertSame(1200, $config->retryDelayMs);
            $this->assertTrue($config->verifySsl);
            $this->assertTrue($config->debug);
            $this->assertTrue($config->logRequest);
            $this->assertTrue($config->logResponse);
            $this->assertSame('25', $config->sourceSystem);
        } finally {
            foreach ($backup as $key => $val) {
                if ($val === null) {
                    putenv($key); // unset
                } else {
                    putenv($key . '=' . $val);
                }
            }
        }
    }
}

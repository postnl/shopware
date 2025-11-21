<?php

namespace Tests\Unit\Middlewares;

use Closure;
use GuzzleHttp\Psr7\Request;
use Postnl\Sdk\Config\ClientConfig;
use Postnl\Sdk\Enums\HttpHeader;
use Postnl\Sdk\Middlewares\ApiKeyAuthMiddleware;
use Psr\Http\Message\RequestInterface;
use Tests\Feature\AbstractTestCase;

class ApiKeyAuthMiddlewareTest extends AbstractTestCase
{
    private Closure $handler;

    private const DEFAULT_API_KEY = 'test-api-key-123';
    private const TEST_ENDPOINT = 'https://api.example.com/users';

    protected function setUp(): void
    {
        parent::setUp();

        $nextHandler = function (RequestInterface $request, array $options) {
            return $request;
        };

        $middlewareCallable = (new ApiKeyAuthMiddleware(
            new ClientConfig(
                apiKey: self::DEFAULT_API_KEY,
                isSandbox: true
            ),
            HttpHeader::API_KEY->value
        ))->create();

        $this->handler = $middlewareCallable($nextHandler);
    }

    public function testAddsApiKeyWhenHeaderMissing(): void
    {
        $request = new Request('GET', self::TEST_ENDPOINT);

        $modifiedRequest = ($this->handler)($request, []);

        $this->assertTrue(
            $modifiedRequest->hasHeader(HttpHeader::API_KEY->value)
        );
        $this->assertSame(
            self::DEFAULT_API_KEY,
            $modifiedRequest->getHeaderLine(HttpHeader::API_KEY->value)
        );
    }

    public function testPreservesExistingApiKeyHeader(): void
    {
        $customKey = 'custom-override-key';
        $request = new Request('GET', self::TEST_ENDPOINT, [
            HttpHeader::API_KEY->value => $customKey
        ]);

        $modifiedRequest = ($this->handler)($request, []);

        $this->assertSame($customKey, $modifiedRequest->getHeaderLine(HttpHeader::API_KEY->value));
    }
}

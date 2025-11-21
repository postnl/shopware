<?php

declare(strict_types=1);

namespace Unit\Middlewares;

use Closure;
use GuzzleHttp\Psr7\Request;
use Postnl\Sdk\Config\ClientConfig;
use Postnl\Sdk\Enums\HttpMethod;
use Postnl\Sdk\Middlewares\SourceSystemMiddleware;
use Psr\Http\Message\RequestInterface;
use Tests\Feature\AbstractTestCase;

final class SourceSystemMiddlewareTest extends AbstractTestCase
{
    private Closure $handler;

    protected function setUp(): void
    {
        parent::setUp();

        $nextHandler = function (RequestInterface $request, array $options) {
            return $request;
        };

        $middlewareCallable = (new SourceSystemMiddleware(
            new ClientConfig(
                apiKey: 'test-api-key',
                isSandbox: true
            )
        ))->create();
        $this->handler = $middlewareCallable($nextHandler);
    }

    public function testOverridesExistingHeader(): void
    {
        $request = (new Request(HttpMethod::POST->value, 'https://example.com'))
            ->withHeader('SourceSystem', 'OldValue');

        $resultRequest = ($this->handler)($request, []);

        $this->assertEquals(ClientConfig::SOURCE_SYSTEM, $resultRequest->getHeaderLine('SourceSystem'));
    }

    public function testAddsHeaderWhenNoneExists(): void
    {
        $request = new Request(HttpMethod::POST->value, 'https://example.com');
        $resultRequest = ($this->handler)($request, []);

        $this->assertEquals(ClientConfig::SOURCE_SYSTEM, $resultRequest->getHeaderLine('SourceSystem'));
    }
}

<?php

declare(strict_types=1);

namespace Tests\Unit\Middlewares;

use Closure;
use GuzzleHttp\Psr7\Request;
use Postnl\Sdk\Config\ClientConfig;
use Postnl\Sdk\Enums\HttpMethod;
use Postnl\Sdk\Middlewares\UserAgentMiddleware;
use Psr\Http\Message\RequestInterface;
use Tests\Feature\AbstractTestCase;

final class UserAgentMiddlewareTest extends AbstractTestCase
{
    private Closure $handler;

    protected function setUp(): void
    {
        parent::setUp();

        $nextHandler = function (RequestInterface $request, array $options) {
            return $request;
        };

        $middlewareCallable = (new UserAgentMiddleware(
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
            ->withHeader('User-Agent', 'Foo/1.0');
        $resultRequest = ($this->handler)($request, []);

        $this->assertStringStartsWith('PostNL-SDK-PHP/', $resultRequest->getHeaderLine('User-Agent'));
    }

    public function testGeneratesExpectedFormatOfHeaderName(): void
    {
        $request = new Request(HttpMethod::POST->value, 'https://example.com');
        $resultRequest = ($this->handler)($request, []);

        $userAgent = $resultRequest->getHeaderLine('User-Agent');
        $this->assertStringContainsString("PostNL-SDK-PHP", $userAgent);
    }
}

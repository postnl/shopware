<?php

declare(strict_types=1);

namespace Tests\Unit\Middlewares;

use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use Postnl\Sdk\Middlewares\TraceIdMiddleware;
use Tests\Feature\AbstractTestCase;

final class TraceIdMiddlewareTest extends AbstractTestCase
{
    public function testAddsTraceHeadersAndForwardsRequest(): void
    {
        $idGenerator = static function (): array {
            return [
                'traceId'  => str_repeat('a', 32), // 32 hex
                'parentId' => str_repeat('b', 16), // 16 hex
            ];
        };

        $middlewareFactory = (new TraceIdMiddleware($idGenerator))->create();

        $capturedRequest = null;
        $handlerCalled = false;

        $handler = function (RequestInterface $request, array $options) use (&$capturedRequest, &$handlerCalled) {
            $handlerCalled = true;
            $capturedRequest = $request;
            return new Response(200);
        };

        $next = $middlewareFactory($handler);

        $request = new Request('POST', 'https://example.test/hello');
        $res = $next($request, []);

        $this->assertTrue($handlerCalled);
        $this->assertSame(200, $res->getStatusCode());

        $this->assertSame(
            ['00-' . str_repeat('a', 32) . '-' . str_repeat('b', 16) . '-01'],
            $capturedRequest->getHeader('traceparent')
        );

        $this->assertSame([str_repeat('a', 32)], $capturedRequest->getHeader('X-Trace-Id'));
        $this->assertSame([str_repeat('a', 32)], $capturedRequest->getHeader('X-Correlation-Id'));
    }

    public function testOverridesExistingHeaders(): void
    {
        $idGenerator = static function (): array {
            return [
                'traceId'  => '0123456789abcdef0123456789abcdef',
                'parentId' => 'fedcba9876543210',
            ];
        };

        $middlewareFactory = (new TraceIdMiddleware($idGenerator))->create();

        $capturedRequest = null;
        $handler = static function (RequestInterface $request, array $options) use (&$capturedRequest) {
            $capturedRequest = $request;
            return new Response(204);
        };
        $next = $middlewareFactory($handler);

        $request = (new Request('GET', 'https://example.test/'))
            ->withHeader('traceparent', 'should-be-overwritten')
            ->withHeader('X-Trace-Id', 'old')
            ->withHeader('X-Correlation-Id', 'old');

        $response = $next($request, []);
        $this->assertSame(204, $response->getStatusCode());

        $this->assertNotSame(['should-be-overwritten'], $capturedRequest->getHeader('traceparent'));
        $this->assertNotSame(['old'], $capturedRequest->getHeader('X-Trace-Id'));

        $this->assertSame(
            ['00-0123456789abcdef0123456789abcdef-fedcba9876543210-01'],
            $capturedRequest->getHeader('traceparent')
        );

        $this->assertSame(['0123456789abcdef0123456789abcdef'], $capturedRequest->getHeader('X-Trace-Id'));
        $this->assertSame(['0123456789abcdef0123456789abcdef'], $capturedRequest->getHeader('X-Correlation-Id'));

        $this->assertSame(['should-be-overwritten'], $request->getHeader('traceparent'));
    }


    public function testFormatAndLengthsAreValid(): void
    {
        $idGenerator = static function (): array {
            return [
                'traceId'  => bin2hex(random_bytes(16)), // 32 hex
                'parentId' => bin2hex(random_bytes(8)),  // 16 hex
            ];
        };

        $middlewareFactory = (new TraceIdMiddleware($idGenerator))->create();

        $captured = null;
        $handler = function (RequestInterface $request) use (&$captured) {
            $captured = $request;
            return new Response(200);
        };

        $next = $middlewareFactory($handler);
        $next(new Request('POST', 'https://example.test/'), []);

        $traceparentHeader = $captured->getHeaderLine('traceparent');

        $this->assertMatchesRegularExpression(
            '/^00-[0-9a-f]{32}-[0-9a-f]{16}-01$/',
            $traceparentHeader,
            'traceparent must follow the format: 00-<32hex>-<16hex>-01'
        );

        $traceId = $captured->getHeaderLine('X-Trace-Id');
        $correlationId  = $captured->getHeaderLine('X-Correlation-Id');

        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $traceId);
        $this->assertSame($traceId, $correlationId, 'Correlation should equal TraceId');
    }

    public function testGeneratesNewIdsPerEachRequest(): void
    {
        $calls = 0;

        $idGenerator = static function () use (&$calls): array {
            $calls++;
            $trace  = str_pad(dechex($calls), 32, '0');
            $parent = str_pad(dechex($calls + 100), 16, '0');

            return ['traceId' => $trace, 'parentId' => $parent];
        };

        $historyContainer = [];

        $handler = function (RequestInterface $request) use (&$historyContainer) {
            $historyContainer[] = [
                'traceparent'   => $request->getHeaderLine('traceparent'),
                'traceId'       => $request->getHeaderLine('X-Trace-Id'),
            ];

            return new Response(200);
        };

        $middlewareFactory = (new TraceIdMiddleware($idGenerator))->create();
        $next = $middlewareFactory($handler);

        $next(new Request('GET', 'https://example.test/a'), []);
        $next(new Request('GET', 'https://example.test/b'), []);

        $this->assertCount(2, $historyContainer);
        $this->assertNotSame($historyContainer[0]['traceId'], $historyContainer[1]['traceId']);
        $this->assertNotSame($historyContainer[0]['traceparent'], $historyContainer[1]['traceparent']);
    }
}

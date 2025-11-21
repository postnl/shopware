<?php

declare(strict_types=1);

namespace Tests\Feature\Middlewares;

use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Postnl\Sdk\Middlewares\TraceIdMiddleware;
use Tests\Feature\TestClientBuilder;

final class TraceIdMiddlewareHandlerTest extends TestCase
{
    /**
     * @var array<array<string, mixed>>
     */
    private array $history = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->history = [];
    }

    public function testHeadersArePresentInRealRequest(): void
    {
        $idGenerator = static fn(): array => [
            'traceId'  => str_repeat('a', 32), // 32 hex
            'parentId' => str_repeat('b', 16), // 16 hex
        ];

        $client = TestClientBuilder::create()
            ->withQueue([new Response(200, [], '{}')])
            ->unshiftMiddleware((new TraceIdMiddleware($idGenerator))->create(), TraceIdMiddleware::NAME)
            ->withHistoryContainer($this->history)
            ->build();

        $response = $client->post('/ping');
        $this->assertSame(200, $response->getStatusCode());

        $this->assertCount(1, $this->history);
        $request = $this->history[0]['request'];

        $this->assertSame(
            '00-aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa-bbbbbbbbbbbbbbbb-01',
            $request->getHeaderLine('traceparent')
        );

        $this->assertSame(str_repeat('a', 32), $request->getHeaderLine('X-Trace-Id'));
        $this->assertSame(str_repeat('a', 32), $request->getHeaderLine('X-Correlation-Id'));
    }

    public function testOverridesExistingHeaders(): void
    {
        $idGenerator = static fn(): array => [
            'traceId'  => '0123456789abcdef0123456789abcdef',
            'parentId' => 'fedcba9876543210',
        ];

        $client = TestClientBuilder::create()
            ->withQueue([new Response(204)])
            ->unshiftMiddleware((new TraceIdMiddleware($idGenerator))->create(), TraceIdMiddleware::NAME)
            ->withHistoryContainer($this->history)
            ->build();

        // Pre-seed conflicting headers; middleware must overwrite them
        $response = $client->get('/overwrite', [
            'headers' => [
                'traceparent'      => 'should-be-overwritten',
                'X-Trace-Id'       => 'old',
                'X-Correlation-Id' => 'old',
            ],
        ]);

        $this->assertSame(204, $response->getStatusCode());

        $this->assertCount(1, $this->history);
        $request = $this->history[0]['request'];

        $this->assertSame(
            '00-0123456789abcdef0123456789abcdef-fedcba9876543210-01',
            $request->getHeaderLine('traceparent')
        );
        $this->assertSame('0123456789abcdef0123456789abcdef', $request->getHeaderLine('X-Trace-Id'));
        $this->assertSame('0123456789abcdef0123456789abcdef', $request->getHeaderLine('X-Correlation-Id'));
    }

    public function testGeneratesNewIdsPerRequest(): void
    {
        $calls = 0;

        $gen = static function () use (&$calls): array {
            $calls++;
            $trace = str_pad(dechex($calls), 32, '0');
            $parent = str_pad(dechex($calls + 100), 16, '0');

            return ['traceId' => $trace, 'parentId' => $parent];
        };

        $client = TestClientBuilder::create()
            ->withQueue([
                new Response(200),
                new Response(200),
            ])
            ->unshiftMiddleware((new TraceIdMiddleware($gen))->create(), TraceIdMiddleware::NAME)
            ->withHistoryContainer($this->history)
            ->build();

        $this->assertSame(200, $client->get('/a')->getStatusCode());
        $this->assertSame(200, $client->get('/b')->getStatusCode());

        $this->assertCount(2, $this->history);

        $firstRequest  = $this->history[0]['request'];
        $secondRequest = $this->history[1]['request'];

        $this->assertNotSame($firstRequest->getHeaderLine('X-Trace-Id'), $secondRequest->getHeaderLine('X-Trace-Id'));
        $this->assertNotSame($firstRequest->getHeaderLine('traceparent'), $secondRequest->getHeaderLine('traceparent'));

        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $firstRequest->getHeaderLine('X-Trace-Id'));
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $secondRequest->getHeaderLine('X-Trace-Id'));

        $this->assertMatchesRegularExpression(
            '/^00-[0-9a-f]{32}-[0-9a-f]{16}-01$/',
            $firstRequest->getHeaderLine('traceparent')
        );
        $this->assertMatchesRegularExpression(
            '/^00-[0-9a-f]{32}-[0-9a-f]{16}-01$/',
            $secondRequest->getHeaderLine('traceparent')
        );
    }
}

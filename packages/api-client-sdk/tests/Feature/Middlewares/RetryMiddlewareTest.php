<?php

declare(strict_types=1);

namespace Feature\Feature\Middlewares;

use Tests\Feature\AbstractTestCase;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Postnl\Sdk\Middlewares\MiddlewareInterface;
use Postnl\Sdk\Middlewares\RetryMiddleware;
use Psr\Log\NullLogger;

final class RetryMiddlewareTest extends AbstractTestCase
{
    protected MiddlewareInterface $middleware;

    private int $maxRetries = 3;

    protected function setUp(): void
    {
        parent::setUp();

        $this->middleware = new RetryMiddleware(
            logger: new NullLogger(),
            maxRetries: $this->maxRetries,
            baseDelayMs: 5,
            maxDelayMs: 50
        );
    }

    public function testRetriesOnConnectExceptionThenSucceeds(): void
    {
        $history = [];

        $client = $this->makeClientWithMiddleware(
            queue: [
                // First attempt: network failure
                new ConnectException('oops', new Request('GET', '/foo')),
                // Second attempt: 200 OK
                new Response(200, [], 'ok'),
            ],
            middleware: $this->middleware,
            historyContainer: $history
        );

        $response = $client->get('/foo');
        $this->assertSame(200, $response->getStatusCode(), 'Should succeed after retry.');
        $this->assertCount(2, $history, 'Two attempts expected.');
    }

    public function testRetriesOnRequestExceptionWithoutResponse(): void
    {
        $history = [];

        $client = $this->makeClientWithMiddleware(
            queue: [
                // Transient RequestException (no response)
                new RequestException('no resp', new Request('GET', '/bar')),
                new Response(200, [], 'ok'),
            ],
            middleware: $this->middleware,
            historyContainer: $history
        );

        $response = $client->get('/bar');
        $this->assertSame(200, $response->getStatusCode());
        $this->assertCount(2, $history);
    }

    public function testRetriesOnRetryableStatusThenSucceeds(): void
    {
        $history = [];
        $client = $this->makeClientWithMiddleware(
            queue: [
                new Response(503, [], 'service unavailable'),
                new Response(200, [], 'ok'),
            ],
            middleware: $this->middleware,
            historyContainer: $history
        );

        $response = $client->get('/baz');
        $this->assertSame(200, $response->getStatusCode());
        $this->assertCount(2, $history, 'Should retry once for 503 then succeed.');
    }

    public function testDoesNotRetryOnNonRetryable4xx(): void
    {
        $history = [];
        $client = $this->makeClientWithMiddleware(
            queue: [
            new Response(400, [], 'bad request'),
            ],
            middleware: $this->middleware,
            historyContainer: $history
        );

        $response = $client->get('/no-retry');
        $this->assertSame(400, $response->getStatusCode());
        $this->assertCount(1, $history, 'No retry for 400.');
    }

    public function testRetriesPostOnRetryableStatusThenSucceeds(): void
    {
        $history = [];

        $client = $this->makeClientWithMiddleware(
            queue: [
            new Response(503, [], 'service unavailable'), // first attempt
            new Response(200, [], 'ok'),                   // retry succeeds
            ],
            middleware: $this->middleware,
            historyContainer: $history
        );

        $response = $client->post('/submit', ['json' => ['foo' => 'bar']]);

        $this->assertSame(200, $response->getStatusCode(), 'POST should retry and then succeed.');
        $this->assertCount(2, $history, 'Two attempts expected for POST (503 → 200).');

        // optional: verify body is identical across retries
        $this->assertSame(
            (string) $history[0]['request']->getBody(),
            (string) $history[1]['request']->getBody(),
            'POST body should be identical across retries'
        );
    }

    public function testRespectsMaxRetriesForPersistentErrors(): void
    {
        $history = [];

        $client = $this->makeClientWithMiddleware(
            queue: [
            new Response(503),
            new Response(503),
            new Response(503),
            new Response(503),
            new Response(200),
            ],
            middleware: $this->middleware,
            historyContainer: $history
        );

        $response = $client->post('/persistent');
        $this->assertSame(503, $response->getStatusCode());
        $this->assertCount($this->maxRetries + 1, $history, 'initial + maxRetries attempts only');
    }

    public function testRetriesOnResponse500WhenHttpErrorsFalse(): void
    {
        $history = [];

        $client = $this->makeClientWithMiddleware(
            queue: [
                new Response(500),  // first attempt: 500
                new Response(200),  // retry succeeds
            ],
            middleware: $this->middleware,
            historyContainer: $history
        );

        $response = $client->post('/mix');
        $this->assertSame(200, $response->getStatusCode());
        $this->assertCount(2, $history, 'Should have retried once due to 500.');
    }

    public function testZeroMaxRetriesDisablesRetry(): void
    {
        $history = [];
        $zeroMaxRetries = 0;

        $zeroRetriesMiddleware = new RetryMiddleware(
            logger: new NullLogger(),
            maxRetries: $zeroMaxRetries,
            baseDelayMs: 5,
            maxDelayMs: 50
        );

        $client = $this->makeClientWithMiddleware(
            queue: [new Response(503)],
            middleware: $zeroRetriesMiddleware,
            historyContainer: $history
        );
        $response = $client->post('/once');

        $this->assertSame(503, $response->getStatusCode());
        $this->assertCount(1, $history);
    }

    public function testDoesNotRetryOnForbidden(): void
    {
        $history = [];

        $client = $this->makeClientWithMiddleware(
            queue: [new Response(403)],
            middleware: $this->middleware,
            historyContainer: $history
        );

        $response = $client->post('/forbidden');

        $this->assertSame(403, $response->getStatusCode());
        $this->assertCount(1, $history);
    }

    public function testRetriesOn429AndStopsAtSuccess(): void
    {
        $history = [];

        $client = $this->makeClientWithMiddleware(
            queue: [new Response(429), new Response(200)],
            middleware: $this->middleware,
            historyContainer: $history
        );

        $response = $client->get('/rate');
        $this->assertSame(200, $response->getStatusCode());
        $this->assertCount(2, $history);
    }


    public function testPreservesHeadersAcrossRetries(): void
    {
        $history = [];

        $client = $this->makeClientWithMiddleware(
            queue: [new Response(503), new Response(200)],
            middleware: $this->middleware,
            historyContainer: $history
        );

        $client->post('/submit', [
            'headers' => ['X-Foo' => 'Bar'],
            'json'    => ['buzz' => 'bar'],
        ]);

        $this->assertSame('Bar', $history[0]['request']->getHeaderLine('X-Foo'));
        $this->assertSame('Bar', $history[1]['request']->getHeaderLine('X-Foo'));
    }

    public function testDoesNotRetryOn413PayloadTooLarge(): void
    {
        $history = [];

        $client = $this->makeClientWithMiddleware(
            queue: [new Response(413), new Response(200)],
            middleware: $this->middleware, // second response should never be reached
            historyContainer: $history
        );

        $response = $client->post('/too-large', ['body' => 'really large body']);

        $this->assertSame(413, $response->getStatusCode(), 'Should not retry on 413 Payload Too Large');
        $this->assertCount(1, $history, 'Only one attempt expected since 413 is not retryable.');
    }
}

<?php

declare(strict_types=1);

namespace Feature\Middlewares;

use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Response;
use Postnl\Sdk\Config\ClientConfig;
use Postnl\Sdk\Enums\HttpMethod;
use Postnl\Sdk\Middlewares\SourceSystemMiddleware;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Tests\Feature\AbstractTestCase;

/**
 * @phpstan-type HistoryEntry array{
 *     request: RequestInterface,
 *     response?: ResponseInterface,
 *     options: array<string, mixed>
 * }
 */
final class SourceSystemMiddlewareIntegrationTest extends AbstractTestCase
{
    /**
     * @var list<HistoryEntry>
     */
    private array $history = [];

    private SourceSystemMiddleware $middleware;

    protected function setUp(): void
    {
        parent::setUp();
        $this->history = [];
        $this->middleware = new SourceSystemMiddleware(
            new ClientConfig(
                apiKey: 'test-api-key',
                isSandbox: true,
                sourceSystem: '35'
            )
        );
    }

    public function testSourceSystemHeaderIsSetWithCorrectValue(): void
    {
        $client = $this->createTestClient();
        $this->makeRequest($client);

        $this->assertNotEmpty($this->history);
        $request = $this->history[0]['request'];

        $this->assertTrue($request->hasHeader(SourceSystemMiddleware::HEADER_NAME));
        $this->assertSame('35', $request->getHeaderLine(SourceSystemMiddleware::HEADER_NAME));
    }

    public function testSourceSystemHeaderOverwritesExistingValue(): void
    {
        $client = $this->makeClientWithMiddleware(
            [new Response(200)],
            $this->middleware,
            $this->history,
            ['headers' => [SourceSystemMiddleware::HEADER_NAME => 'old-value']]
        );

        $this->makeRequest($client);

        $request = $this->history[0]['request'];
        $this->assertSame('35', $request->getHeaderLine(SourceSystemMiddleware::HEADER_NAME));
    }

    public function testSourceSystemHeaderIsNotDuplicated(): void
    {
        $client = $this->createTestClient();
        $this->makeRequest($client);

        $request = $this->history[0]['request'];
        $this->assertCount(
            1,
            $request->getHeader(SourceSystemMiddleware::HEADER_NAME)
        );
        $this->assertSame('35', $request->getHeaderLine(SourceSystemMiddleware::HEADER_NAME));
    }

    public function testSourceSystemHeaderIsConsistentAcrossMultipleRequests(): void
    {
        $client = $this->makeClientWithMiddleware(
            [new Response(200), new Response(200)],
            $this->middleware,
            $this->history
        );

        $this->makeRequest($client, 'https://example.com/one');
        $this->makeRequest($client, 'https://example.com/two');

        $this->assertCount(2, $this->history);

        foreach ($this->history as $entry) {
            $request = $entry['request'];
            $this->assertSame('35', $request->getHeaderLine(SourceSystemMiddleware::HEADER_NAME));
        }
    }

    private function createTestClient(): Client
    {
        return $this->makeClientWithMiddleware(
            [new Response(200)],
            $this->middleware,
            $this->history
        );
    }

    private function makeRequest(Client $client, string $url = 'https://example.com'): void
    {
        $client->request(HttpMethod::POST->value, $url);
    }
}

<?php

declare(strict_types=1);

namespace Feature\Middlewares;

use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Response;
use Postnl\Sdk\Config\ClientConfig;
use Postnl\Sdk\Enums\HttpMethod;
use Postnl\Sdk\Middlewares\MiddlewareInterface;
use Postnl\Sdk\Middlewares\UserAgentMiddleware;
use Tests\Feature\AbstractTestCase;

final class UserAgentMiddlewareIntegrationTest extends AbstractTestCase
{
    /**
     * @var array<array<string, mixed>>
     */
    private array $history;
    private MiddlewareInterface $middleware;

    protected function setUp(): void
    {
        parent::setUp();

        $this->history = [];

        $this->middleware = new UserAgentMiddleware(new ClientConfig(apiKey: 'test-api-key', isSandbox: true));
    }

    private function makeRequest(Client $client, string $url = 'https://example.com'): void
    {
        $client->request(HttpMethod::POST->value, $url);
    }

    public function testUserAgentHeaderIsSetInIntegration(): void
    {
        $client = $this->makeClientWithMiddleware(
            [new Response(200)],
            $this->middleware,
            $this->history
        );

        $this->makeRequest($client);

        $this->assertNotEmpty($this->history, 'History should contain at least one request');
        $request = $this->history[0]['request'];
        $this->assertTrue($request->hasHeader('User-Agent'));
        $this->assertStringStartsWith('PostNL-SDK-PHP/', $request->getHeaderLine('User-Agent'));
    }

    public function testUserAgentHeaderIsNotDuplicated(): void
    {
        $client = $this->makeClientWithMiddleware(
            [new Response(200)],
            $this->middleware,
            $this->history
        );

        $this->makeRequest($client);

        $request = $this->history[0]['request'];
        $this->assertCount(1, $request->getHeader('User-Agent'));
        $this->assertStringStartsWith('PostNL-SDK-PHP/', $request->getHeaderLine('User-Agent'));
    }

    public function testUserAgentHeaderIsSetForMultipleRequests(): void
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
            $this->assertTrue($request->hasHeader('User-Agent'));
            $this->assertStringStartsWith('PostNL-SDK-PHP/', $request->getHeaderLine('User-Agent'));
        }
    }
}

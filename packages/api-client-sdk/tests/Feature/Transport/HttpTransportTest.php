<?php

namespace Tests\Feature\Transport;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Postnl\Sdk\Enums\HttpHeader;
use Postnl\Sdk\Enums\HttpMethod;
use Postnl\Sdk\Transport\HttpTransport;

final class HttpTransportTest extends TestCase
{
    private MockHandler $mockHandler;
    private Client $client;
    private HttpTransport $transport;

    protected function setUp(): void
    {
        $this->mockHandler = new MockHandler();
        $handlerStack = HandlerStack::create($this->mockHandler);
        $this->client = new Client(['handler' => $handlerStack]);
        $this->transport = new HttpTransport($this->client);
    }

    public function testRequestWithGetMethod(): void
    {
        $this->mockHandler->append(
            new Response(200, ['Content-Type' => HttpHeader::CONTENT_TYPE->commonValue()], '{"success": true}')
        );

        $response = $this->transport->request(HttpMethod::GET, 'https://example.com/api');

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('{"success": true}', (string) $response->getBody());
        $this->assertEquals('application/json', $response->getHeaderLine('Content-Type'));
    }

    public function testRequestWithPostMethod(): void
    {
        $this->mockHandler->append(
            new Response(201, ['Content-Type' => HttpHeader::CONTENT_TYPE->commonValue()], '{"id": 123}')
        );

        $response = $this->transport->request(HttpMethod::POST, 'https://example.com/api');

        $this->assertEquals(201, $response->getStatusCode());
        $this->assertEquals('{"id": 123}', (string) $response->getBody());
    }

    public function testRequestWithPutMethod(): void
    {
        $this->mockHandler->append(
            new Response(200, [], '{"updated": true}')
        );

        $response = $this->transport->request(HttpMethod::PUT, 'https://example.com/api/resource/1');

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('{"updated": true}', (string) $response->getBody());
    }

    public function testRequestWithDeleteMethod(): void
    {
        $this->mockHandler->append(
            new Response(204, [], '')
        );

        $response = $this->transport->request(HttpMethod::DELETE, 'https://example.com/api/resource/1');

        $this->assertEquals(204, $response->getStatusCode());
        $this->assertEmpty((string) $response->getBody());
    }

    public function testRequestWithHeaders(): void
    {
        $this->mockHandler->append(
            new Response(200, [], '{"success": true}')
        );

        $options = [
            'headers' => [
                'Authorization' => 'Bearer token123',
                'Content-Type' => 'application/json',
                'X-Custom-Header' => 'custom-value',
            ],
        ];

        $response = $this->transport->request(HttpMethod::GET, 'https://example.com/api', $options);

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function testRequestWithQueryParameters(): void
    {
        $this->mockHandler->append(
            new Response(200, [], '{"results": []}')
        );

        $options = [
            'query' => [
                'page' => 1,
                'limit' => 10,
                'sort' => 'created_at',
            ],
        ];

        $response = $this->transport->request(
            HttpMethod::GET,
            'https://example.com/api/items',
            $options
        );

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('{"results": []}', (string) $response->getBody());
    }

    public function testRequestWithBody(): void
    {
        $this->mockHandler->append(
            new Response(201, [], '{"id": 456}')
        );

        $options = [
            'body' => '{"name": "Test Item", "description": "Test Description"}',
        ];

        $response = $this->transport->request(HttpMethod::POST, 'https://example.com/api/items', $options);

        $this->assertEquals(201, $response->getStatusCode());
        $this->assertEquals('{"id": 456}', (string) $response->getBody());
    }

    public function testRequestWithAllOptions(): void
    {
        $this->mockHandler->append(
            new Response(200, ['X-Response-Header' => 'response-value'], '{"data": "combined"}')
        );

        $options = [
            'headers' => [
                'Authorization' => 'Bearer token123',
                'Content-Type' => 'application/json',
            ],
            'query' => [
                'filter' => 'active',
            ],
            'body' => '{"action": "update"}',
        ];

        $response = $this->transport->request(
            HttpMethod::POST,
            'https://example.com/api/resource',
            $options
        );

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('{"data": "combined"}', (string) $response->getBody());
        $this->assertEquals('response-value', $response->getHeaderLine('X-Response-Header'));
    }

    public function testRequestHandlesMultipleRequests(): void
    {
        $this->mockHandler->append(
            new Response(200, [], '{"result": 1}'),
            new Response(200, [], '{"result": 2}'),
            new Response(200, [], '{"result": 3}')
        );

        $response1 = $this->transport->request(HttpMethod::GET, 'https://example.com/api/1');
        $response2 = $this->transport->request(HttpMethod::GET, 'https://example.com/api/2');
        $response3 = $this->transport->request(HttpMethod::GET, 'https://example.com/api/3');

        $this->assertEquals('{"result": 1}', (string) $response1->getBody());
        $this->assertEquals('{"result": 2}', (string) $response2->getBody());
        $this->assertEquals('{"result": 3}', (string) $response3->getBody());
    }

    public function testRequestWithDifferentStatusCodes(): void
    {
        $this->mockHandler->append(
            new Response(200, [], '{"status": "ok"}'),
            new Response(201, [], '{"status": "created"}'),
            new Response(204, [], ''),
            new Response(304, [], '')
        );

        $response200 = $this->transport->request(HttpMethod::GET, 'https://example.com/api');
        $this->assertEquals(200, $response200->getStatusCode());

        $response201 = $this->transport->request(HttpMethod::POST, 'https://example.com/api');
        $this->assertEquals(201, $response201->getStatusCode());

        $response204 = $this->transport->request(HttpMethod::DELETE, 'https://example.com/api/1');
        $this->assertEquals(204, $response204->getStatusCode());

        $response304 = $this->transport->request(HttpMethod::GET, 'https://example.com/api/cached');
        $this->assertEquals(304, $response304->getStatusCode());
    }

    public function testRequestWithComplexQueryString(): void
    {
        $this->mockHandler->append(
            new Response(200, [], '{"filtered": true}')
        );

        $options = [
            'query' => [
                'filters' => [
                    'status' => 'active',
                    'type' => 'premium',
                ],
                'sort' => 'name',
                'order' => 'asc',
            ],
        ];

        $response = $this->transport->request(HttpMethod::GET, 'https://example.com/api/search', $options);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('{"filtered": true}', (string) $response->getBody());
    }

    public function testRequestWithEmptyOptions(): void
    {
        $this->mockHandler->append(
            new Response(200, [], '{"default": true}')
        );

        $response = $this->transport->request(HttpMethod::GET, 'https://example.com/api', []);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('{"default": true}', (string) $response->getBody());
    }

    public function testRequestWithPatchMethod(): void
    {
        $this->mockHandler->append(
            new Response(200, [], '{"patched": true}')
        );

        $options = [
            'body' => '{"field": "new value"}',
        ];

        $response = $this->transport->request(HttpMethod::PATCH, 'https://example.com/api/resource/1', $options);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('{"patched": true}', (string) $response->getBody());
    }

    public function testRequestPreservesResponseHeaders(): void
    {
        $this->mockHandler->append(
            new Response(200, [
                'Content-Type' => 'application/json',
                'X-Rate-Limit' => '100',
                'X-Rate-Remaining' => '95',
                'Cache-Control' => 'no-cache',
            ], '{"data": "test"}')
        );

        $response = $this->transport->request(HttpMethod::GET, 'https://example.com/api');

        $this->assertEquals('application/json', $response->getHeaderLine('Content-Type'));
        $this->assertEquals('100', $response->getHeaderLine('X-Rate-Limit'));
        $this->assertEquals('95', $response->getHeaderLine('X-Rate-Remaining'));
        $this->assertEquals('no-cache', $response->getHeaderLine('Cache-Control'));
    }
}

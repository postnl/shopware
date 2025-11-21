<?php

declare(strict_types=1);

namespace Feature\Middlewares;

use GuzzleHttp\Promise\FulfilledPromise;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\MockObject\MockObject;
use Postnl\Sdk\Config\ClientConfig;
use Postnl\Sdk\Enums\HttpMethod;
use Postnl\Sdk\Logger\Redactors\RedactorInterface;
use Postnl\Sdk\Middlewares\LogMiddleware;
use Postnl\Sdk\Middlewares\MiddlewareStackBuilder;
use Postnl\Sdk\Middlewares\SourceSystemMiddleware;
use Postnl\Sdk\Middlewares\TraceIdMiddleware;
use Postnl\Sdk\Middlewares\UserAgentMiddleware;
use Psr\Http\Message\RequestInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Tests\Feature\AbstractTestCase;

final class MiddlewareStackBuilderIntegrationTest extends AbstractTestCase
{
    private LoggerInterface&MockObject $logger;
    private MiddlewareStackBuilder $builder;
    private RedactorInterface&MockObject $redactor;

    private const TEST_ENDPOINT = 'https://example.com';
    private ClientConfig $config;

    protected function setUp(): void
    {
        parent::setUp();

        $this->config   = new ClientConfig(apiKey: 'test-api-key', isSandbox: true);
        $this->logger   = $this->createMock(LoggerInterface::class);
        $this->redactor = $this->createMock(RedactorInterface::class);

        $this->builder = new MiddlewareStackBuilder();
    }

    public function testEmptyMiddlewareStackExecutesHandler(): void
    {
        $handlerStack = $this->builder->build();
        $handlerStack->setHandler(fn() => new FulfilledPromise(new Response(200, [], 'No middleware')));

        $response = $handlerStack(new Request(HttpMethod::GET->value, self::TEST_ENDPOINT), [])->wait();

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('No middleware', (string) $response->getBody());
    }

    public function testDefaultMiddlewareExecutionOrder(): void
    {
        $executionOrder = [];
        $this->builder->withDefaults(config: $this->config, logger: $this->logger, redactor: $this->redactor);
        $stack = $this->builder->build();

        $trackingMiddleware = static function (string $name) use (&$executionOrder) {
            return static function (callable $handler) use ($name, &$executionOrder) {
                return static function (
                    RequestInterface $request,
                    array $options
                ) use (
                    $handler,
                    $name,
                    &$executionOrder
                ): PromiseInterface {
                    $executionOrder[] = $name . '-before';

                    return $handler($request, $options)->then(
                        function ($response) use ($name, &$executionOrder) {
                            $executionOrder[] = $name . '-after';
                            return $response;
                        }
                    );
                };
            };
        };

        $stack->unshift($trackingMiddleware(LogMiddleware::NAME), 'logging-tracker');
        $stack->unshift($trackingMiddleware(UserAgentMiddleware::NAME), 'user-agent-tracker');
        $stack->unshift($trackingMiddleware(TraceIdMiddleware::NAME), 'tracing-tracker');

        $stack->setHandler(fn() => new FulfilledPromise(new Response(200)));

        $stack(new Request(HttpMethod::GET->value, self::TEST_ENDPOINT), [])->wait();

        $this->assertSame([
            'trace_id-before',
            'user_agent-before',
            'logging-before',
            'logging-after',
            'user_agent-after',
            'trace_id-after',
        ], $executionOrder);
    }

    public function testMiddlewareCanModifyRequest(): void
    {
        $this->builder->withDefaults(config: $this->config, logger: $this->logger, redactor: $this->redactor);
        $handlerStack = $this->builder->build();

        $capturedRequest = null;
        $mockHandler = function ($request, $options) use (&$capturedRequest) {
            $capturedRequest = $request;
            return new FulfilledPromise(new Response(200));
        };

        $handlerStack->setHandler($mockHandler);

        $originalRequest = new Request(HttpMethod::GET->value, self::TEST_ENDPOINT);
        $promise = $handlerStack($originalRequest, []);
        $response = $promise->wait();

        $this->assertNotSame($originalRequest, $capturedRequest);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertTrue($capturedRequest->hasHeader('User-Agent'));
        $this->assertTrue($capturedRequest->hasHeader(TraceIdMiddleware::TRACE_HEADER));
        $this->assertTrue($capturedRequest->hasHeader(SourceSystemMiddleware::HEADER_NAME));
    }

    public function testMiddlewareHandlesExceptions(): void
    {
        $this->builder->withDefaults(config: $this->config, logger: $this->logger, redactor: $this->redactor);
        $handlerStack = $this->builder->build();

        $mockHandler = fn() => throw new RuntimeException('Handler error');
        $handlerStack->setHandler($mockHandler);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Handler error');

        $request = new Request(HttpMethod::GET->value, self::TEST_ENDPOINT);
        $promise = $handlerStack($request, []);
        $promise->wait();
    }
}

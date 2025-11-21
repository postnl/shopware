<?php

declare(strict_types=1);

namespace Tests\Unit\Middlewares;

use Exception;
use GuzzleHttp\Promise\FulfilledPromise;
use GuzzleHttp\Promise\RejectedPromise;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\MockObject\MockObject;
use Postnl\Sdk\Config\ClientConfig;
use Postnl\Sdk\Enums\HttpMethod;
use Postnl\Sdk\Logger\Redactors\LogRedactor;
use Postnl\Sdk\Middlewares\LogMiddleware;
use Psr\Log\LoggerInterface;
use Tests\Feature\AbstractTestCase;

final class LogMiddlewareTest extends AbstractTestCase
{
    private const TEST_API_KEY = 'test-api-key';
    private LoggerInterface&MockObject $logger;

    protected function setUp(): void
    {
        parent::setUp();
        $this->logger = $this->createMock(LoggerInterface::class);
    }

    private function getLogMiddlewareInstance(bool $logRequest = false, bool $logResponse = false): LogMiddleware
    {
        $config = new ClientConfig(
            apiKey: self::TEST_API_KEY,
            isSandbox: true,
            logRequest: $logRequest,
            logResponse: $logResponse
        );

        return new LogMiddleware($this->logger, $config, new LogRedactor());
    }

    public function testGetName(): void
    {
        $middleware = $this->getLogMiddlewareInstance();

        $this->assertEquals('logging', $middleware->getName());
    }

    public function testLogsResponseWithDebugLevelForInformationalStatus(): void
    {
        $middleware = $this->getLogMiddlewareInstance(logResponse: true);

        $this->logger->expects($this->once())
            ->method('log')
            ->with($this->equalTo('debug'));

        $handler = fn() => new FulfilledPromise(new Response(100));
        $wrapped = $middleware->create()($handler);
        $wrapped(new Request(HttpMethod::GET->value, ClientConfig::SANDBOX_BASE_URI), [])->wait();
    }

    public function testLogsRequest(): void
    {
        $middleware = $this->getLogMiddlewareInstance(logRequest: true);

        $this->logger->expects($this->once())
            ->method('info')
            ->with(
                $this->stringContains('Request'),
                $this->arrayHasKey('method')
            );

        $handler = fn() => new FulfilledPromise(new Response());
        $wrapped = $middleware->create()($handler);
        $wrapped(new Request(HttpMethod::GET->value, ClientConfig::SANDBOX_BASE_URI), [])->wait();
    }

    public function testSkipsLoggingWhenDisabled(): void
    {
        $middleware = $this->getLogMiddlewareInstance();

        $this->logger->expects($this->never())->method('info');
        $this->logger->expects($this->never())->method('log');

        $handler = fn() => new FulfilledPromise(new Response());
        $wrapped = $middleware->create()($handler);
        $wrapped(new Request(HttpMethod::GET->value, ClientConfig::SANDBOX_BASE_URI), [])->wait();
    }

    public function testLogsErrorAndRethrowsException(): void
    {
        $middleware = $this->getLogMiddlewareInstance();

        $this->logger->expects($this->once())
            ->method('error')
            ->with(
                $this->stringContains('Error'),
                $this->arrayHasKey('method')
            );

        $originalException = new Exception('Test error');
        $handler = fn() => new RejectedPromise($originalException);
        $wrapped = $middleware->create()($handler);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Test error');

        $wrapped(new Request(HttpMethod::GET->value, ClientConfig::SANDBOX_BASE_URI), [])->wait();
    }
    public function testLogsResponseWithCorrectLevelFor301(): void
    {
        $middleware = $this->getLogMiddlewareInstance(logResponse: true);

        $this->logger->expects($this->once())
            ->method('log')
            ->with($this->equalTo('notice'));

        $handler = fn() => new FulfilledPromise(new Response(301));
        $wrapped = $middleware->create()($handler);
        $wrapped(new Request(HttpMethod::GET->value, ClientConfig::SANDBOX_BASE_URI), [])->wait();
    }

    public function testLogsResponseWithCorrectLevelFor401(): void
    {
        $middleware = $this->getLogMiddlewareInstance(logResponse: true);

        $this->logger->expects($this->once())
            ->method('log')
            ->with($this->equalTo('warning'));

        $handler = fn() => new FulfilledPromise(new Response(401));
        $wrapped = $middleware->create()($handler);
        $wrapped(new Request(HttpMethod::GET->value, ClientConfig::SANDBOX_BASE_URI), [])->wait();
    }

    public function testLogsResponseWithCorrectLevelFor500(): void
    {
        $middleware = $this->getLogMiddlewareInstance(logResponse: true);

        $this->logger->expects($this->once())
            ->method('log')
            ->with($this->equalTo('error'));

        $handler = fn() => new FulfilledPromise(new Response(500));
        $wrapped = $middleware->create()($handler);
        $wrapped(new Request(HttpMethod::GET->value, ClientConfig::SANDBOX_BASE_URI), [])->wait();
    }
}

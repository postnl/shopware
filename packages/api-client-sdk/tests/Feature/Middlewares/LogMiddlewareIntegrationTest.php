<?php

declare(strict_types=1);

namespace Feature\Middlewares;

use Exception;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use Postnl\Sdk\Config\ClientConfig;
use Postnl\Sdk\Enums\HttpMethod;
use Postnl\Sdk\Logger\Redactors\LogRedactor;
use Postnl\Sdk\Middlewares\LogMiddleware;
use Psr\Log\LoggerInterface;
use Tests\Feature\AbstractTestCase;
use Throwable;

class LogMiddlewareIntegrationTest extends AbstractTestCase
{
    private const TEST_API_KEY = 'test-api-key';

    /**
     * @var array<array<string, mixed>>
     */
    private array $history = [];

    private LoggerInterface&MockObject $logger;
    private LogRedactor $redactor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->history = [];
        $this->redactor = new LogRedactor();
    }

    /**
     * @param array<int, Response|Throwable> $queue
     */
    private function createConfiguredTestClient(bool $logRequest, bool $logResponse, array $queue): ClientInterface
    {
        $config = new ClientConfig(
            apiKey: self::TEST_API_KEY,
            isSandbox: true,
            logRequest: $logRequest,
            logResponse: $logResponse
        );

        $middleware = new LogMiddleware($this->logger, $config, $this->redactor);

        return $this->makeClientWithMiddleware($queue, $middleware, $this->history);
    }

    /**
     * @throws GuzzleException
     */
    #[DataProvider('loggingConfigurationProvider')]
    public function testLoggingConfiguration(
        bool $logRequest,
        bool $logResponse,
        Response|Throwable $response,
        bool $expectsRequestLog,
        bool $expectsResponseLog,
        bool $expectsErrorLog,
        bool $shouldThrowException
    ): void {
        // Set up logger expectations
        if ($expectsRequestLog) {
            $this->logger->expects($this->once())
                ->method('info')
                ->with($this->stringContains('Request'));
        } else {
            $this->logger->expects($this->never())->method('info');
        }

        if ($expectsErrorLog) {
            $this->logger->expects($this->once())
                ->method('error')
                ->with($this->stringContains('error'));
        } elseif ($expectsResponseLog) {
            $this->logger->expects($this->once())
                ->method('log')
                ->with($this->anything(), $this->stringContains('Response'));
        } else {
            $this->logger->expects($this->never())->method('log');
        }

        $client = $this->createConfiguredTestClient($logRequest, $logResponse, [$response]);

        if ($shouldThrowException) {
            $this->expectException(Exception::class);
            $this->expectExceptionMessage('Network error');
        }

        $actualResponse = $client->request(HttpMethod::GET->value, ClientConfig::SANDBOX_BASE_URI);

        if (!$shouldThrowException) {
            $this->assertInstanceOf(Response::class, $actualResponse);
            $this->assertNotEmpty($this->history, 'History should contain at least one request');
            $this->assertEquals(HttpMethod::GET->value, $this->history[0]['request']->getMethod());
        }
    }

    /**
     * @return array<string, array{
     *     logRequest: bool,
     *     logResponse: bool,
     *     response: Response|Throwable,
     *     expectsRequestLog: bool,
     *     expectsResponseLog: bool,
     *     expectsErrorLog: bool,
     *     shouldThrowException: bool
     * }>
     */
    public static function loggingConfigurationProvider(): array
    {
        return [
            'logs_both_request_and_response'           => [
                'logRequest'           => true,
                'logResponse'          => true,
                'response'             => new Response(200, [], 'Success'),
                'expectsRequestLog'    => true,
                'expectsResponseLog'   => true,
                'expectsErrorLog'      => false,
                'shouldThrowException' => false,
            ],
            'logs_only_request_when_response_disabled' => [
                'logRequest'           => true,
                'logResponse'          => false,
                'response'             => new Response(200, [], 'Success'),
                'expectsRequestLog'    => true,
                'expectsResponseLog'   => false,
                'expectsErrorLog'      => false,
                'shouldThrowException' => false,
            ],
            'logs_only_response_when_request_disabled' => [
                'logRequest'           => false,
                'logResponse'          => true,
                'response'             => new Response(200, [], 'Success'),
                'expectsRequestLog'    => false,
                'expectsResponseLog'   => true,
                'expectsErrorLog'      => false,
                'shouldThrowException' => false,
            ],
            'logs_nothing_when_both_disabled'          => [
                'logRequest'           => false,
                'logResponse'          => false,
                'response'             => new Response(200),
                'expectsRequestLog'    => false,
                'expectsResponseLog'   => false,
                'expectsErrorLog'      => false,
                'shouldThrowException' => false,
            ],
            'logs_error_even_when_logging_disabled'    => [
                'logRequest'           => false,
                'logResponse'          => false,
                'response'             => new Exception('Network error'),
                'expectsRequestLog'    => false,
                'expectsResponseLog'   => false,
                'expectsErrorLog'      => true,
                'shouldThrowException' => true,
            ],
            'logs_request_and_error_when_exception'    => [
                'logRequest'           => true,
                'logResponse'          => true,
                'response'             => new Exception('Network error'),
                'expectsRequestLog'    => true,
                'expectsResponseLog'   => false,
                'expectsErrorLog'      => true,
                'shouldThrowException' => true,
            ],
            'different_response_codes'                 => [
                'logRequest'           => true,
                'logResponse'          => true,
                'response'             => new Response(500, [], 'Server Error'),
                'expectsRequestLog'    => true,
                'expectsResponseLog'   => true,
                'expectsErrorLog'      => false,
                'shouldThrowException' => false,
            ],
        ];
    }
}

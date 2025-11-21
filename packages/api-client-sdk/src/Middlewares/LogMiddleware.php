<?php

declare(strict_types=1);

namespace Postnl\Sdk\Middlewares;

use GuzzleHttp\Promise\PromiseInterface;
use Postnl\Sdk\Config\ClientConfig;
use Postnl\Sdk\Enums\LoggerLevel;
use Postnl\Sdk\Logger\Logs\ExceptionLog;
use Postnl\Sdk\Logger\Logs\RequestLog;
use Postnl\Sdk\Logger\Logs\ResponseLog;
use Postnl\Sdk\Logger\Redactors\RedactorInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use Throwable;

readonly class LogMiddleware implements MiddlewareInterface
{
    public const NAME = 'logging';

    public function __construct(
        private LoggerInterface $logger,
        private ClientConfig $config,
        private RedactorInterface $redactor
    ) {
    }

    public function getName(): string
    {
        return self::NAME;
    }

    public function create(): callable
    {
        return function (callable $handler) {
            return function (RequestInterface $request, array $options) use ($handler): PromiseInterface {
                // Log before sending
                if ($this->config->logRequest) {
                    $requestLog = new RequestLog(request: $request, redactor: $this->redactor);
                    $this->logger->info($requestLog->getMessageWithPlaceholders(), $requestLog->toArray());
                }

                return $handler($request, $options)->then(
                // On success: 401 ???
                    function (ResponseInterface $response) use ($request) {
                        if ($this->config->logResponse) {
                            $responseLog = new ResponseLog(
                                request: $request,
                                response: $response,
                                redactor: $this->redactor
                            );

                            $this->logger->log(
                                $this->getLogLevel($response),
                                $responseLog->getMessageWithPlaceholders(),
                                $responseLog->toArray()
                            );
                        }

                        return $response;
                    },
                    function (Throwable $exception) use ($request) {
                        $errorLog = new ExceptionLog(
                            request: $request,
                            exception: $exception,
                            redactor: $this->redactor
                        );
                        $this->logger->error($errorLog->getMessageWithPlaceholders(), $errorLog->toArray());

                        throw $exception;
                    }
                );
            };
        };
    }

    /**
     * Map HTTP status code to a PSR-3 logger level (as string).
     */
    private function getLogLevel(ResponseInterface $response): string
    {
        $code = $response->getStatusCode();

        return match (true) {
            $code >= 500 => LoggerLevel::Error->value,
            $code >= 400 => LoggerLevel::Warning->value,
            $code >= 300 => LoggerLevel::Notice->value,
            $code >= 200 => LoggerLevel::Info->value,
            default      => LoggerLevel::Debug->value, // 1xx or anything unexpected
        };
    }
}

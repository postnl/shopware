<?php

declare(strict_types=1);

namespace Postnl\Sdk\Middlewares;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Exception\TransferException;
use GuzzleHttp\Middleware;
use Postnl\Sdk\Enums\HttpMethod;
use Postnl\Sdk\Enums\HttpStatus;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Applies retry logic to the middleware stack
 */
readonly class RetryMiddleware implements MiddlewareInterface
{
    public const NAME = 'retry';

    /**
     * @param LoggerInterface $logger
     * @param int $maxRetries Number of times to retry before giving up
     * @param int $baseDelayMs Initial delay in ms (exponential backoff applied)
     * @param int $maxDelayMs
     */
    public function __construct(
        private LoggerInterface $logger,
        private int $maxRetries = 3,
        private int $baseDelayMs = 1_000,
        private int $maxDelayMs = 10_000, // TODO: move to config??
    ) {
    }

    public function getName(): string
    {
        return self::NAME;
    }

    /**
     * @return callable
     */
    public function create(): callable
    {
        return Middleware::retry($this->decider(), $this->delay());
    }

    /**
     * @return callable
     */
    private function decider(): callable
    {
        return function (
            int $retries,
            RequestInterface $request,
            ?ResponseInterface $response = null,
            ?Throwable $exception = null
        ): bool {
            if ($retries >= $this->maxRetries) {
                return false;
            }

            $httpMethod = HttpMethod::tryFrom(strtoupper($request->getMethod()));
            if ($httpMethod !== null && !$httpMethod->isMethodRetryable()) {
                return false;
            }

            if ($exception && $this->isNetworkError($exception)) {
                $this->logRetry($request, $retries, 'Network error', $exception);

                return true;
            }

            if ($response && $this->isRetryable($response)) {
                $this->logRetry($request, $retries, 'HTTP ' . $response->getStatusCode());

                return true;
            }

            return false;
        };
    }

    /**
     * Delay with exponential backoff and jitter: random between 80%–120% of the computed delay
     */
    private function delay(): callable
    {
        return function (int $retries): int {
            $rawDelay = $this->baseDelayMs * (2 ** $retries);

            // Generate a random percentage between 80% and 120%
            $percentage = random_int(80, 120) / 100;
            $jittered = (int) ($rawDelay * $percentage);

            return min($jittered, $this->maxDelayMs);
        };
    }

    /**
     * @param ResponseInterface $response
     * @return bool
     */
    private function isRetryable(ResponseInterface $response): bool
    {
        $status = HttpStatus::tryFrom($response->getStatusCode());

        return $status?->isCodeRetryable() ?? false;
    }

    /**
     * Determines if the given exception represents a transient network/transport issue.
     */
    private function isNetworkError(Throwable $exception): bool
    {
        return $exception instanceof ConnectException
            || ($exception instanceof RequestException && $exception->getResponse() === null)
            || ($exception instanceof TransferException && !($exception instanceof RequestException));
    }

    /**
     * @param RequestInterface $request
     * @param int $retries
     * @param string $reason
     * @param Throwable|null $exception
     * @return void
     */
    private function logRetry(
        RequestInterface $request,
        int $retries,
        string $reason,
        ?Throwable $exception = null
    ): void {
        $this->logger->info(
            sprintf(
                'Retrying %s %s (attempt %d/%d): %s%s',
                $request->getMethod(),
                $request->getUri(),
                $retries + 1,
                $this->maxRetries,
                $reason,
                $exception ? ' [' . get_class($exception) . ']' : ' No exception available'
            )
        );
    }
}

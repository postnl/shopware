<?php

declare(strict_types=1);

namespace Tests\Feature;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware as GuzzleMiddleware;
use Postnl\Sdk\Config\ClientConfig;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UriInterface;

/**
 * Mock client builder for simpler configuration
 *
 * @phpstan-type GuzzleOptions array{
 *   base_uri?: string|UriInterface,
 *   handler?: callable,
 *   http_errors?: bool,
 *   connect_timeout?: float|int,
 *   timeout?: float|int,
 *   headers?: array<string, string|string[]>,
 *   body?: string|StreamInterface,
 *   json?: mixed
 * }
 */
final class TestClientBuilder
{
    /** @var list<mixed> */
    private array $queue = [];

    /** @var GuzzleOptions */
    private array $options = [
        'base_uri'        => ClientConfig::SANDBOX_BASE_URI,
        'http_errors'     => false,
        'connect_timeout' => 1,
        'timeout'         => 2,
    ];

    /**
     * @var array<int, array{middleware: callable, name: string, mode: 'push'|'unshift'}>
     */
    private array $middlewares = [];

    /**
     * @var array<int, array{
     *     request: RequestInterface,
     *     response: ?ResponseInterface,
     *     error: ?\Throwable,
     *     options: array<string,mixed>
     * }>
     */
    private array $historyContainer = [];

    private bool $useHistory = false;

    private function __construct()
    {
    }

    public static function create(): self
    {
        return new self();
    }

    /**
     * @param list<mixed> $queue // Responses / Exceptions for MockHandler
     */
    public function withQueue(array $queue): self
    {
        $this->queue = $queue;

        return $this;
    }

    /**
     * Add a middleware on top (request path executes earliest).
     */
    public function unshiftMiddleware(callable $middleware, string $name): self
    {
        $this->middlewares[] = ['middleware' => $middleware, 'name' => $name, 'mode' => 'unshift'];

        return $this;
    }

    /**
     * Add a middleware at the end (request path executes later).
     */
    public function pushMiddleware(callable $middleware, string $name): self
    {
        $this->middlewares[] = ['middleware' => $middleware, 'name' => $name, 'mode' => 'push'];

        return $this;
    }

    /**
     * Route the history middleware into external array *by reference*.
     * @param array<int, array{
     *     request: RequestInterface,
     *     response: ?ResponseInterface,
     *     error: ?\Throwable,
     *     options: array<string,mixed>
     *         }> $history
     */
    public function withHistoryContainer(array &$history): self
    {
        // Keep builder’s internal container referencing the test’s array
        $this->historyContainer =& $history;
        $this->useHistory = true;

        return $this;
    }

    /**
     * @param GuzzleOptions $options
     */
    public function withOptions(array $options): self
    {
        $this->options = array_replace($this->options, $options);

        return $this;
    }

    public function withBaseUri(string $baseUri): self
    {
        $this->options['base_uri'] = $baseUri;

        return $this;
    }

    public function withHttpErrors(bool $httpErrors): self
    {
        $this->options['http_errors'] = $httpErrors;

        return $this;
    }

    public function withTimeouts(float|int $timeout, float|int $connectTimeout = 1): self
    {
        $this->options['timeout'] = $timeout;
        $this->options['connect_timeout'] = $connectTimeout;

        return $this;
    }

    public function build(): Client
    {
        $stack = new HandlerStack(new MockHandler($this->queue));

        foreach ($this->middlewares as $entry) {
            if ($entry['mode'] === 'unshift') {
                $stack->unshift($entry['middleware'], $entry['name']);
            } else {
                $stack->push($entry['middleware'], $entry['name']);
            }
        }

        if ($this->useHistory) {
            $historyMiddleware = GuzzleMiddleware::history($this->historyContainer);

            $stack->push($historyMiddleware, 'history');
        }

        return new Client(array_replace($this->options, ['handler' => $stack]));
    }
}

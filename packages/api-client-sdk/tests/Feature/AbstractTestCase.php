<?php

declare(strict_types=1);

namespace Tests\Feature;

use GuzzleHttp\Client;
use PHPUnit\Framework\TestCase;
use Postnl\Sdk\Middlewares\MiddlewareInterface;

abstract class AbstractTestCase extends TestCase
{
    /**
     * Build a mock client using the builder pattern.
     *
     * @param list<mixed> $queue
     * @param MiddlewareInterface $middleware
     * @param array<int, array<string, mixed>> $historyContainer
     * @param array<string, mixed> $options
     * @return Client
     */
    protected function makeClientWithMiddleware(
        array $queue,
        MiddlewareInterface $middleware,
        array &$historyContainer = [],
        array $options = []
    ): Client {
        return TestClientBuilder::create()
            ->withQueue($queue)
            ->pushMiddleware($middleware->create(), $middleware->getName())
            ->withHistoryContainer($historyContainer)
            ->withOptions($options)
            ->build();
    }
}

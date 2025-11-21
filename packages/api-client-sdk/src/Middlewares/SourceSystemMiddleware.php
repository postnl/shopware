<?php

declare(strict_types=1);

namespace Postnl\Sdk\Middlewares;

use Postnl\Sdk\Config\ClientConfig;
use Psr\Http\Message\RequestInterface;

final readonly class SourceSystemMiddleware implements MiddlewareInterface
{
    public const NAME = 'source_system';
    public const HEADER_NAME = 'SourceSystem';

    public function __construct(private ClientConfig $config)
    {
    }

    public function getName(): string
    {
        return self::NAME;
    }

    public function create(): callable
    {
        return function (callable $handler) {
            return function (RequestInterface $request, array $options) use ($handler) {
                return $handler(
                    $request->withHeader(self::HEADER_NAME, $this->getSourceSystemNumber()),
                    $options
                );
            };
        };
    }

    /**
     * Generate a custom header for traceability for legacy dashboards and monitoring systems.
     *
     * Example:
     *   SourceSystem => '35'
     */
    private function getSourceSystemNumber(): string
    {
        return $this->config->sourceSystem;
    }
}

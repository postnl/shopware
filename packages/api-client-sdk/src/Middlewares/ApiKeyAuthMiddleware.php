<?php

declare(strict_types=1);

namespace Postnl\Sdk\Middlewares;

use Postnl\Sdk\Config\ClientConfig;
use Postnl\Sdk\Enums\HttpHeader;
use Psr\Http\Message\RequestInterface;

/**
 * Adds API key auth header if it's missing.
 * Mirrors the structure of your other middlewares.
 */
final readonly class ApiKeyAuthMiddleware implements MiddlewareInterface
{
    public const NAME = 'auth';

    public function __construct(
        private ClientConfig $config,
        private string $headerName = HttpHeader::API_KEY->value
    ) {
    }

    public function getName(): string
    {
        return self::NAME;
    }

    public function create(): callable
    {
        return function (callable $handler) {
            return function (RequestInterface $request, array $options) use ($handler) {
                if (!$request->hasHeader($this->headerName)) {
                    $request = $request->withHeader($this->headerName, $this->config->apiKey());
                }

                return $handler($request, $options);
            };
        };
    }
}

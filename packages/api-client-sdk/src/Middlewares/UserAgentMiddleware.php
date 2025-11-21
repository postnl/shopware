<?php

declare(strict_types=1);

namespace Postnl\Sdk\Middlewares;

use Postnl\Sdk\Config\ClientConfig;
use Psr\Http\Message\RequestInterface;

final readonly class UserAgentMiddleware implements MiddlewareInterface
{
    public const NAME = 'user_agent';

    public function __construct(private ClientConfig $config)
    {
    }

    public function create(): callable
    {
        return function (callable $handler) {
            return function (RequestInterface $request, array $options) use ($handler) {
                // Always overwrite any default (like GuzzleHttp/7.x)
                return $handler(
                    $request->withHeader('User-Agent', $this->generateUserAgent()),
                    $options
                );
            };
        };
    }

    /**
     * Generate a standardized User-Agent string.
     *
     * Example:
     *   PostNL-SDK-PHP/4 PHP/8.2.8 (Linux)
     */
    private function generateUserAgent(): string
    {
        return sprintf(
            'PostNL-SDK-PHP/%s PHP/%s (%s)',
            $this->config->apiVersion,
            PHP_VERSION,
            PHP_OS_FAMILY
        );
    }

    public function getName(): string
    {
        return self::NAME;
    }
}

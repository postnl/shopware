<?php

declare(strict_types=1);

namespace Postnl\Sdk\Client\ResponseComponents;

final readonly class RateLimit
{
    private const SUPPORTED_HEADERS = [
        'X-RateLimit-Limit' => 'limit',
        'X-RateLimit-Remaining' => 'remaining',
        'X-RateLimit-Reset' => 'reset',
        'X-RateLimit-RetryAfter' => 'retryAfter',
    ];

    public function __construct(
        public ?int $limit = null,
        public ?int $remaining = null,
        public ?int $reset = null,
        public ?int $retryAfter = null,
    ) {
    }

    /**
     * @param iterable<HttpHeader> $headers
     * @return self
     */
    public static function createFromHeaders(iterable $headers): self
    {
        $constructorArgs = [
            'limit' => null,
            'remaining' => null,
            'reset' => null,
            'retryAfter' => null,
        ];

        foreach ($headers as $header) {
            if (!$header instanceof HttpHeader) {
                continue;
            }

            if (!array_key_exists($header->name, self::SUPPORTED_HEADERS)) {
                continue;
            }

            $constructorArgs[self::SUPPORTED_HEADERS[$header->name]] = (int)$header->getSingleValue();
        }

        return new self(...$constructorArgs);
    }
}

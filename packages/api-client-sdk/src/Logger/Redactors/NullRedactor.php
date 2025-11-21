<?php

declare(strict_types=1);

namespace Postnl\Sdk\Logger\Redactors;

use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UriInterface;
use Throwable;

/**
 * Dummy redactor, return un-redacted data
 */
class NullRedactor implements RedactorInterface
{
    /**
     * @inheritDoc
     */
    public function redactHeaders(array $headers): array
    {
        return $headers;
    }

    /**
     * @inheritDoc
     */
    public function redactUri(UriInterface $uri): string
    {
        return (string) $uri;
    }

    /**
     * @inheritDoc
     */
    public function redactBody(StreamInterface $body): string
    {
        return (string) $body;
    }

    /**
     * @inheritDoc
     */
    public function redactException(Throwable $exception): array
    {
        return [
            'type'    => $exception::class,
            'code'    => $exception->getCode(),
            'message' => mb_substr($exception->getMessage(), 0, 500),
        ];
    }
}

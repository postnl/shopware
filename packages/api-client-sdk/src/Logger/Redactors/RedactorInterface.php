<?php

declare(ticks=1);

namespace Postnl\Sdk\Logger\Redactors;

use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UriInterface;
use Throwable;

/**
 * Common contract for all redactors
 *
 * @phpstan-type HeaderMap array<string, list<string>>
 * @phpstan-type RedactedException array{type:string, code:int|string, message:string}
 */
interface RedactorInterface
{
    /**
     * @param HeaderMap $headers
     * @return HeaderMap
     */
    public function redactHeaders(array $headers): array;

    /**
     * @param UriInterface $uri
     * @return string
     */
    public function redactUri(UriInterface $uri): string;

    /**
     * @param StreamInterface $body
     * @return string
     */
    public function redactBody(StreamInterface $body): string;

    /**
     * @return array{type:string, code:int|string, message:string}
     */
    public function redactException(Throwable $exception): array;
}

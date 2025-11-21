<?php

declare(strict_types=1);

namespace Postnl\Sdk\Logger\Logs;

use Postnl\Sdk\Enums\LoggingEvent;
use Postnl\Sdk\Logger\Redactors\NullRedactor;
use Postnl\Sdk\Logger\Redactors\RedactorInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UriInterface;
use Throwable;

abstract class AbstractHttpLog
{
    protected RedactorInterface $redactor;

    public function __construct(?RedactorInterface $redactor = null)
    {
        $this->redactor = $redactor ?? new NullRedactor();
    }

    /**
     * @return array<string, mixed>
     */
    abstract protected function toArray(): array;
    abstract protected function getLoggingEvent(): LoggingEvent;
    abstract public function getMessageWithPlaceholders(): string;

    protected function nowIso8601(): string
    {
        return gmdate('c');
    }

    /**
     * @return array{event:string,timestamp:string}
     */
    protected function envelope(LoggingEvent $event): array
    {
        return [
            'event'     => $event->value,
            'timestamp' => $this->nowIso8601(),
        ];
    }

    protected function redactUri(UriInterface $uri): string
    {
        return $this->redactor->redactUri($uri);
    }

    /**
     * @param array<string, string|string[]> $headers
     * @return array<string, string|string[]>
     */
    protected function redactHeaders(array $headers): array
    {
        return $this->redactor->redactHeaders($headers);
    }

    /**
     * @param StreamInterface $body
     * @return string
     */
    protected function redactBody(StreamInterface $body): string
    {
        return $this->redactor->redactBody($body);
    }

    /**
     * Redacted, structured exception info.
     * @return array<string, mixed>
     */
    protected function redactException(Throwable $exception): array
    {
        return $this->redactor->redactException($exception);
    }
}

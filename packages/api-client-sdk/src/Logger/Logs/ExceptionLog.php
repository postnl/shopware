<?php

declare(strict_types=1);

namespace Postnl\Sdk\Logger\Logs;

use Postnl\Sdk\Enums\LoggingEvent;
use Postnl\Sdk\Logger\Redactors\RedactorInterface;
use Psr\Http\Message\RequestInterface;
use Throwable;

class ExceptionLog extends AbstractHttpLog
{
    private const LOG_EVENT = LoggingEvent::Error;

    public function __construct(
        private readonly RequestInterface $request,
        private readonly Throwable $exception,
        ?RedactorInterface $redactor = null,
    ) {
        parent::__construct(redactor: $redactor);
    }

    protected function getLoggingEvent(): LoggingEvent
    {
        return self::LOG_EVENT;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->envelope($this->getLoggingEvent()) + [
                'method'  => $this->request->getMethod(),
                'uri'     => $this->redactUri($this->request->getUri()),
                'status'  => null,
                'headers' => $this->redactHeaders($this->request->getHeaders()),
                'body'    => null,
                'error'   => $this->redactException($this->exception),
            ];
    }

    public function getMessageWithPlaceholders(): string
    {
        return 'SDK Error: "{method}" "{uri}", Headers: {headers}, Error: {error}';
    }
}

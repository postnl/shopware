<?php

declare(strict_types=1);

namespace Postnl\Sdk\Logger\Logs;

use Postnl\Sdk\Enums\LoggingEvent;
use Postnl\Sdk\Logger\Redactors\RedactorInterface;
use Postnl\Sdk\Middlewares\TraceIdMiddleware;
use Psr\Http\Message\RequestInterface;

final class RequestLog extends AbstractHttpLog
{
    private const LOG_EVENT = LoggingEvent::Request;

    public function __construct(
        private readonly RequestInterface $request,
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
                'method'         => $this->request->getMethod(),
                'correlation_id' => $this->request->getHeaderLine(TraceIdMiddleware::CORRELATION_HEADER),
                'uri'            => $this->redactUri($this->request->getUri()),
                'headers'        => $this->redactHeaders($this->request->getHeaders()),
                'body'           => $this->redactBody($this->request->getBody()),
            ];
    }

    public function getMessageWithPlaceholders(): string
    {
        return 'SDK Request: {method} {uri}, Headers: {headers}, Body: {body}';
    }
}

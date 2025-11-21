<?php

declare(strict_types=1);

namespace Postnl\Sdk\Logger\Logs;

use Postnl\Sdk\Enums\LoggingEvent;
use Postnl\Sdk\Logger\Redactors\RedactorInterface;
use Postnl\Sdk\Middlewares\TraceIdMiddleware;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

class ResponseLog extends AbstractHttpLog
{
    private const LOG_EVENT = LoggingEvent::Response;

    public function __construct(
        private readonly RequestInterface $request,
        private readonly ResponseInterface $response,
        ?RedactorInterface $redactor = null,
    ) {
        parent::__construct(redactor: $redactor);
    }

    protected function getLoggingEvent(): LoggingEvent
    {
        return self::LOG_EVENT;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->envelope($this->getLoggingEvent()) + [
                'method'         => $this->request->getMethod(),
                'correlation_id' => $this->request->getHeaderLine(TraceIdMiddleware::CORRELATION_HEADER),
                'uri'            => $this->redactUri($this->request->getUri()),
                'status'         => $this->response->getStatusCode(),
                'headers'        => $this->redactHeaders($this->response->getHeaders()),
                'body'           => $this->redactBody($this->response->getBody()),
            ];
    }

    public function getMessageWithPlaceholders(): string
    {
        return 'SDK Response: {status} {method} {uri}, Headers: {headers}, Body: {body}';
    }
}

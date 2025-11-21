<?php

declare(strict_types=1);

namespace Postnl\Sdk\Middlewares;

use Closure;
use Psr\Http\Message\RequestInterface;

/**
 * Always generates a new W3C-compliant trace context for every request.
 * Adds:
 *   - traceparent: 00-<trace-id>-<parent-id>-01
 *   - X-Trace-Id: <trace-id>
 *   - X-Correlation-Id: <trace-id>
 *
 * Spec: @see https://www.w3.org/TR/trace-context/
 */
final readonly class TraceIdMiddleware implements MiddlewareInterface
{
    public const NAME = 'trace_id';

    private const TRACEPARENT         = 'traceparent';
    public const TRACE_HEADER         = 'X-Trace-Id';
    public const CORRELATION_HEADER   = 'X-Correlation-Id';
    private const VERSION             = '00';
    private const FLAGS_SAMPLED       = '01';

    /**
     * @var Closure():array{traceId:string,parentId:string}
     */
    private Closure $idGenerator;

    /**
     * @param Closure|null $idGenerator
     */
    public function __construct(?Closure $idGenerator = null)
    {
        $this->idGenerator = $idGenerator ?? static function (): array {
            return [
                'traceId'  => bin2hex(random_bytes(16)), // 32 hex
                'parentId' => bin2hex(random_bytes(8)),  // 16 hex
            ];
        };
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return self::NAME;
    }

    /**
     * @inheritDoc
     */
    public function create(): callable
    {
        return function (callable $handler) {
            return function (RequestInterface $request, array $options) use ($handler) {
                [$traceId, $parentId] = $this->generateIds();

                // Always override headers
                $request = $request
                    ->withHeader(self::TRACEPARENT, $this->formatTraceparent($traceId, $parentId))
                    ->withHeader(self::TRACE_HEADER, $traceId)
                    ->withHeader(self::CORRELATION_HEADER, $traceId);

                return $handler($request, $options);
            };
        };
    }

    /**
     * @return array{string,string}
     */
    private function generateIds(): array
    {
        $ids = ($this->idGenerator)();

        return [$ids['traceId'], $ids['parentId']];
    }

    /**
     * @param string $traceId
     * @param string $parentId
     * @return string
     */
    private function formatTraceparent(string $traceId, string $parentId): string
    {
        return sprintf('%s-%s-%s-%s', self::VERSION, $traceId, $parentId, self::FLAGS_SAMPLED);
    }
}

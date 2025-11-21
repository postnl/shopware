<?php

declare(strict_types=1);

namespace Postnl\Sdk\Logger\Redactors;

use JsonException;
use Postnl\Sdk\Logger\Redaction\RedactionLogConfiguration;
use Postnl\Sdk\Logger\Redaction\RedactionConfigurationInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UriInterface;
use Throwable;

final readonly class LogRedactor implements RedactorInterface
{
    /**
     * Max request / response size limit 200KB in bytes
     */
    private const MAX_BODY_SIZE = 204_800;

    private RedactionConfigurationInterface $redactionConfig;

    public function __construct(
        ?RedactionConfigurationInterface $redactionConfig = null,
        private int $maxBodySize = self::MAX_BODY_SIZE
    ) {
        $this->redactionConfig = $redactionConfig ?? new RedactionLogConfiguration();
    }

    /**
     * @inheritDoc
     */
    public function redactHeaders(array $headers): array
    {
        $redactedHeaders = [];

        foreach ($headers as $headerName => $headerValues) {
            $strategy = $this->redactionConfig->getRedactionStrategy(strtolower($headerName));

            $redactedHeaders[$headerName] = $strategy !== null
                ? array_map(static fn($value) => $strategy->redactParam($value), $headerValues)
                : $headerValues;
        }

        return $redactedHeaders;
    }

    /**
     * @inheritDoc
     */
    public function redactUri(UriInterface $uri): string
    {
        $query = $uri->getQuery();

        if (empty($query)) {
            return (string) $uri;
        }

        parse_str($query, $queryParams);
        $redactedParams = $this->redactRecursive($queryParams);

        return (string) $uri->withQuery(http_build_query($redactedParams));
    }

    /**
     * @inheritDoc
     */
    public function redactBody(StreamInterface $body): string
    {
        if (!$body->isReadable()) {
            return '[Stream not readable]';
        }

        // Get current position to restore later
        $originalPosition = $body->tell(); // TODO: is it required???
        $body->rewind();

        $content = $body->read($this->maxBodySize);
        $body->seek($originalPosition);

        try {
            $decodedBody = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return '[Non-JSON body omitted]';
        }

        $redactedBody = $this->redactRecursive($decodedBody); // TODO: return array instead of re-encoding body???

        return json_encode($redactedBody, JSON_THROW_ON_ERROR) ?: '[JSON encoding error]';
        // TODO: return stream interface
    }

    /**
     * Recursively redact sensitive fields in nested structures.
     *
     * @param array<string|int, mixed> $payload
     * @return array<string|int, mixed>
     */
    private function redactRecursive(array $payload): array
    {
        array_walk_recursive(
            $payload,
            function (&$value, $key): void {
                if (!is_string($key)) {
                    return;
                }

                $strategy = $this->redactionConfig->getRedactionStrategy($key);
                if ($strategy !== null) {
                    $value = $strategy->redactParam($value);
                }
            }
        );

        return $payload;
    }

    /**
     * @inheritDoc
     */
    public function redactException(Throwable $exception): array
    {
        return [
            'type'    => $exception::class,
            'code'    => $exception->getCode(),
            'message' => mb_substr($exception->getMessage(), 0, 500), // TODO: enrich with more details
        ];
    }
}

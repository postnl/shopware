<?php

declare(strict_types=1);

namespace Postnl\Sdk\Client;

use JsonException;
use Postnl\Sdk\Client\ResponseComponents\HttpHeader;
use Postnl\Sdk\Client\ResponseComponents\RateLimit;
use Postnl\Sdk\Enums\HttpStatus;
use Psr\Http\Message\ResponseInterface;
use SplObjectStorage;

abstract class AbstractApiResponse
{
    /** @var array<string, mixed>|null */
    private ?array $decoded = null;

    private ?RateLimit $rateLimit = null;

    private ?string $requestId = null;

    /** @var iterable<HttpHeader>  */
    public iterable $headers = [];

    public function __construct(private readonly ResponseInterface $response)
    {
    }

    public function getResponse(): ResponseInterface
    {
        return $this->response;
    }

    public function isSuccess(): bool
    {
        $responseStatusCode = $this->response->getStatusCode();

        return $responseStatusCode >= HttpStatus::Ok->value
            && $responseStatusCode < HttpStatus::MultipleChoices->value;
    }

    public function statusCode(): int
    {
        return $this->response->getStatusCode();
    }

    /** @return iterable<HttpHeader> */
    public function headers(): iterable
    {
        if ($this->headers !== []) {
            return $this->headers;
        }

        $collection = new SplObjectStorage();

        foreach ($this->response->getHeaders() as $name => $values) {
            $collection->attach(new HttpHeader($name, $values));
        }

        return $this->headers = $collection;
    }

    public function body(): string
    {
        return (string)$this->response->getBody();
    }

    public function requestId(): ?string
    {
        if ($this->requestId !== null) {
            return $this->requestId;
        }

        foreach ($this->headers() as $header) {
            if (strtolower($header->name) === 'x-correlation-id') {
                return $this->requestId = $header->getSingleValue();
            }
        }

        return null;
    }

    public function rateLimit(): RateLimit
    {
        return $this->rateLimit ??= RateLimit::createFromHeaders($this->headers());
    }

    /**
     * @throws JsonException
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->decoded ??= json_decode(
            (string)$this->response->getBody(),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    }
}

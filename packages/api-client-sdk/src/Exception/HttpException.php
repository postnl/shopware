<?php

declare(strict_types=1);

namespace Postnl\Sdk\Exception;

use InvalidArgumentException;
use JsonException;
use LogicException;
use Postnl\Sdk\Data\DataInterface;
use Postnl\Sdk\Enums\HttpStatus;
use Postnl\Sdk\Enums\ResponseExceptionData;
use Postnl\Sdk\Exception\Data\PlainTextExceptionData;
use Psr\Http\Client\RequestExceptionInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Base exception for HTTP errors returned by the PostNL API.
 */
abstract class HttpException extends PostnlException implements
    ResponseExceptionAwareInterface,
    ResponseExceptionDataAwareInterface
{
    public ?DataInterface $responseExceptionData = null;

    /** @var array<string, mixed> */
    private array $decodedBody = [];

    private string $content;

    public function __construct(
        string $message,
        protected RequestInterface $request,
        RequestExceptionInterface $previous,
        protected ResponseInterface $response
    ) {
        $statusCode = $this->response->getStatusCode();
        $body = $this->response->getBody();
        $this->content = (string) $body;

        if ($statusCode !== $this->getSupportedExceptionResponseStatusCode()) {
            throw new LogicException('Invalid status code given: ' . $statusCode);
        }

        parent::__construct($message, $statusCode, $previous);
    }

    abstract protected function getSupportedExceptionResponseStatusCode(): int;

    public function getStatusCode(): ?int
    {
        return $this->response->getStatusCode();
    }

    public function getRequest(): RequestInterface
    {
        return $this->request;
    }

    public function getResponse(): ResponseInterface
    {
        return $this->response;
    }

    public function getResponseExceptionData(): ?DataInterface
    {
        if ($this->responseExceptionData !== null) {
            return $this->responseExceptionData;
        }

        $contentType = $this->response->getHeaderLine('Content-Type');
        if ($contentType === '' || !str_contains(strtolower($contentType), 'application/json')) {
            return $this->responseExceptionData = new PlainTextExceptionData($this->content);
        }

        try {
            $this->responseExceptionData = $this->createResponseExceptionData($this->getBodyFromJson());
        } catch (JsonException | InvalidArgumentException) {
            $this->responseExceptionData = null;
        }

        return $this->responseExceptionData;
    }

    /**
     * @param array<string, mixed> $data
     * @return DataInterface|null
     */
    public function createResponseExceptionData(array $data): ?DataInterface
    {
        foreach (ResponseExceptionData::values() as $responseDataClass) {
            try {
                /** @var class-string<DataInterface> $responseDataClass */
                return $responseDataClass::fromArray($data);
            } catch (InvalidArgumentException) {
                continue;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     * @throws JsonException
     */
    protected function getBodyFromJson(): array
    {
        if (!$this->decodedBody) {
            $this->decodedBody = json_decode(
                $this->content,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        }

        return $this->decodedBody;
    }

    /**
     * Static factory that picks the right subclass by the status code.
     * @throws RequestExceptionInterface
     */
    public static function fromRequestException(
        RequestInterface $request,
        ResponseInterface $response,
        RequestExceptionInterface $previous
    ): self {
        $status = HttpStatus::from($response->getStatusCode());
        $reason = trim($response->getReasonPhrase() ?: '');
        $exceptionClassName = $status->getExceptionClass();

        if ($exceptionClassName === null) {
            throw $previous;
        }

        $message = $reason !== '' ? "$status->value $reason" : $status->reason();

        return new $exceptionClassName(
            message: $message,
            request: $request,
            previous: $previous,
            response: $response
        );
    }

    public function __toString(): string
    {
        return sprintf(
            'Request to: %s ended with status code: %d. Reason: %s.',
            $this->request->getUri(),
            $this->getStatusCode(),
            $this->content
        );
    }
}

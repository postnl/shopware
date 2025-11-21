<?php

declare(strict_types=1);

namespace Postnl\Sdk\Transport;

use GuzzleHttp\ClientInterface as GuzzleClientInterface;
use GuzzleHttp\Psr7\HttpFactory;
use Postnl\Sdk\Enums\HttpMethod;
use Postnl\Sdk\Exception\ExceptionNormalizer;
use Postnl\Sdk\Transport\RequestSenders\RequestSenderFactory;
use Postnl\Sdk\Transport\RequestSenders\RequestSenderFactoryInterface;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface as Psr18ClientInterface;
use Psr\Http\Client\RequestExceptionInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * @internal Transport layer for SDK services. Not part of a public API.
 */
class HttpTransport
{
    public function __construct(
        private readonly GuzzleClientInterface|Psr18ClientInterface $httpClient,
        private ?RequestSenderFactoryInterface $requestSenderFactory = null,
        private ?RequestFactoryInterface $requestFactory = null,
    ) {
        $this->requestFactory       ??= new HttpFactory();
        $this->requestSenderFactory ??= new RequestSenderFactory();
    }

    /**
     * @param HttpMethod $method
     * @param string $uri
     * @param array<string, mixed> $options
     * @return ResponseInterface
     * @throws ClientExceptionInterface
     * @throws RequestExceptionInterface
     */
    public function request(HttpMethod $method, string $uri, array $options = []): ResponseInterface
    {
        try {
            $request = $this->requestFactory->createRequest($method->value, $uri);

            return $this->requestSenderFactory
                ->create($this->httpClient)
                ->sendRequest($request, $options);
        } catch (ClientExceptionInterface $exception) {
            throw ExceptionNormalizer::fromException($exception);
        }
    }
}

<?php

declare(strict_types=1);

namespace Postnl\Sdk\Transport\RequestSenders;

use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;

final readonly class PsrRequestSender implements RequestSenderInterface
{
    public function __construct(private ClientInterface $client)
    {
    }

    /**
     * @inheritDoc
     */
    public function sendRequest(RequestInterface $request, array $options = []): ResponseInterface
    {
        $request = $this->prepareRequest($request, $options);

        return $this->client->sendRequest($request);
    }

    /**
     * @param array<string, mixed> $options
     */
    private function prepareRequest(RequestInterface $request, array $options): RequestInterface
    {
        $request = $this->applyHeaders($request, $options);
        $request = $this->applyBody($request, $options);

        return $this->applyQueryParameters($request, $options);
    }

    /**
     * @param array<string, mixed> $options
     */
    private function applyHeaders(RequestInterface $request, array $options): RequestInterface
    {
        if (!isset($options['headers'])) {
            return $request;
        }

        foreach ($options['headers'] as $name => $value) {
            $request = $request->withAddedHeader($name, $value);
        }

        return $request;
    }

    /**
     * @param array<string, mixed> $options
     */
    private function applyBody(RequestInterface $request, array $options): RequestInterface
    {
        /** @param array{body?: string|resource|StreamInterface} $options */
        if (!isset($options['body'])) {
            return $request;
        }

        return $request->withBody($options['body']);
    }

    /**
     * @param array<string, mixed> $options
     */
    private function applyQueryParameters(RequestInterface $request, array $options): RequestInterface
    {
        if (!isset($options['query'])) {
            return $request;
        }

        return $request->withUri(
            $request->getUri()->withQuery(http_build_query($options['query']))
        );
    }
}

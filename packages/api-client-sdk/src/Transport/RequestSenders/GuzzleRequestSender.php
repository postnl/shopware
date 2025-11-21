<?php

declare(strict_types=1);

namespace Postnl\Sdk\Transport\RequestSenders;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use Postnl\Sdk\Exception\Guzzle\GuzzleExceptionWrapper;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final readonly class GuzzleRequestSender implements RequestSenderInterface
{
    public function __construct(private ClientInterface $client)
    {
    }

    /**
     * @param RequestInterface $request
     * @param array<string, mixed> $options
     * @return ResponseInterface
     * @throws GuzzleExceptionWrapper
     * @throws GuzzleException
     */
    public function sendRequest(RequestInterface $request, array $options = []): ResponseInterface
    {
        try {
            return $this->client->send($request, $options);
        } catch (GuzzleException $exception) {
            if ($exception instanceof RequestException) {
                throw new GuzzleExceptionWrapper($exception);
            }

            throw $exception;
        }
    }
}

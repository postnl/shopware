<?php

namespace Postnl\Sdk\Transport\RequestSenders;

use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

interface RequestSenderInterface
{
    /**
     * @throws ClientExceptionInterface
     * @param array<string, mixed> $options
     */
    public function sendRequest(RequestInterface $request, array $options = []): ResponseInterface;
}

<?php

declare(strict_types=1);

namespace Postnl\Sdk\Transport\RequestSenders;

use GuzzleHttp\ClientInterface;
use Psr\Http\Client\ClientInterface as PsrClientInterface;

final class RequestSenderFactory implements RequestSenderFactoryInterface
{
    public function create(ClientInterface|PsrClientInterface $client): RequestSenderInterface
    {
        if ($client instanceof ClientInterface) {
            return new GuzzleRequestSender($client);
        }

        return new PsrRequestSender($client);
    }
}

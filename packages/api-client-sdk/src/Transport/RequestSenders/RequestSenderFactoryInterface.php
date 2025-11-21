<?php

namespace Postnl\Sdk\Transport\RequestSenders;

use GuzzleHttp\ClientInterface;
use Psr\Http\Client\ClientInterface as PsrClientInterface;

interface RequestSenderFactoryInterface
{
    public function create(ClientInterface|PsrClientInterface $client): RequestSenderInterface;
}

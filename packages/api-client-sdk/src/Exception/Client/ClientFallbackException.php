<?php

declare(strict_types=1);

namespace Postnl\Sdk\Exception\Client;

final class ClientFallbackException extends ClientException
{
    protected function getSupportedExceptionResponseStatusCode(): int
    {
        return $this->getResponse()->getStatusCode();
    }
}

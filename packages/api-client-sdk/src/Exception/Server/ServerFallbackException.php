<?php

declare(strict_types=1);

namespace Postnl\Sdk\Exception\Server;

final class ServerFallbackException extends ServerException
{
    protected function getSupportedExceptionResponseStatusCode(): int
    {
        return $this->getResponse()->getStatusCode();
    }
}

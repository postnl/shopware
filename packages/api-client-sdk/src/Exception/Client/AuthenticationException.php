<?php

declare(strict_types=1);

namespace Postnl\Sdk\Exception\Client;

use Postnl\Sdk\Enums\HttpStatus;

final class AuthenticationException extends ClientException
{
    protected function getSupportedExceptionResponseStatusCode(): int
    {
        return HttpStatus::Unauthorized->value;
    }
}

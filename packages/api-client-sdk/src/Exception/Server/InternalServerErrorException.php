<?php

declare(strict_types=1);

namespace Postnl\Sdk\Exception\Server;

use Postnl\Sdk\Enums\HttpStatus;

final class InternalServerErrorException extends ServerException
{
    protected function getSupportedExceptionResponseStatusCode(): int
    {
        return HttpStatus::InternalServerError->value;
    }
}

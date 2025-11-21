<?php

declare(strict_types=1);

namespace Postnl\Sdk\Exception\Client;

use Postnl\Sdk\Enums\HttpStatus;

final class UnprocessableEntityException extends ClientException
{
    protected function getSupportedExceptionResponseStatusCode(): int
    {
        return HttpStatus::UnprocessableEntity->value;
    }
}

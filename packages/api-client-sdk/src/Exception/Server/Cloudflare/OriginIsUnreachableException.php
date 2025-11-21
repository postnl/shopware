<?php

declare(strict_types=1);

namespace Postnl\Sdk\Exception\Server\Cloudflare;

use Postnl\Sdk\Enums\HttpStatus;

class OriginIsUnreachableException extends CloudflareException
{
    protected function getSupportedExceptionResponseStatusCode(): int
    {
        return HttpStatus::OriginIsUnreachable->value;
    }
}

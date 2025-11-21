<?php

declare(strict_types=1);

namespace Postnl\Sdk\Enums;

enum HttpMethod: string
{
    case GET     = 'GET';
    case POST    = 'POST';
    case PATCH   = 'PATCH';
    case PUT     = 'PUT';
    case DELETE  = 'DELETE';
    case HEAD    = 'HEAD';
    case OPTIONS = 'OPTIONS';
    case TRACE   = 'TRACE';

    public function isMethodRetryable(): bool
    {
        return match ($this) {
            self::GET,
            self::PUT,
            self::POST, // TODO: pre-confirmed with Sander that we may retry POST, needs to be confirmed!!!
            => true,
            default => false,
        };
    }
}

<?php

declare(strict_types=1);

namespace Postnl\Sdk\Enums;

use Postnl\Sdk\Logger\Redaction\ParameterRedactorInterface;
use Postnl\Sdk\Logger\Redaction\Strategies\FullMaskRedactor;
use Postnl\Sdk\Logger\Redaction\Strategies\BinaryContentOmitter;
use Postnl\Sdk\Logger\Redaction\Strategies\PartialMaskRedactor;

enum SensitiveField: string
{
    case API_KEY = 'apikey';
    case PASSWORD = 'password';
    case AUTHORIZATION = 'authorization';
    case COOKIE = 'cookie';
    case SET_COOKIE = 'set-cookie';
    case TOKEN = 'token';
    case SECRET = 'secret';
    case CONTENT = 'content';
    case DOOR_CODE = 'doorCode';
    case CUSTOMER_CODE = 'customerCode';

    /**
     * @return class-string<ParameterRedactorInterface>
     */
    public function getRedactorClass(): string
    {
        return match ($this) {
            self::API_KEY    => PartialMaskRedactor::class,
            self::PASSWORD,
            self::SECRET,
            self::TOKEN,
            self::COOKIE,
            self::AUTHORIZATION,
            self::CUSTOMER_CODE,
            self::DOOR_CODE,
            self::SET_COOKIE => FullMaskRedactor::class,
            self::CONTENT    => BinaryContentOmitter::class,
        };
    }
}

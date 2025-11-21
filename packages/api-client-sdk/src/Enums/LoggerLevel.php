<?php

declare(strict_types=1);

namespace Postnl\Sdk\Enums;

enum LoggerLevel: string
{
    case Debug     = 'debug';
    case Info      = 'info';
    case Notice    = 'notice';
    case Warning   = 'warning';
    case Error     = 'error';
    case Critical  = 'critical';
    case Alert     = 'alert';
    case Emergency = 'emergency';

    public function color(): string
    {
        return match ($this) {
            self::Debug     => "\033[36m",
            self::Info      => "\033[32m",
            self::Notice    => "\033[34m",
            self::Warning   => "\033[33m",
            self::Error,
            self::Critical,
            self::Alert,
            self::Emergency => "\033[31m",
        };
    }
}

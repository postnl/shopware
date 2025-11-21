<?php

declare(strict_types=1);

namespace Postnl\Sdk\Enums;

enum LabelOrientation: string
{
    case Portrait  = 'portrait';
    case Landscape = 'landscape';

    /**
     * Validate if the given value is a valid.
     *
     * @param string $value
     * @return bool
     */
    public static function isValid(string $value): bool
    {
        return in_array($value, array_column(self::cases(), 'value'), true);
    }
}

<?php

declare(strict_types=1);

namespace Postnl\Sdk\Enums;

enum LabelType: string
{
    case LabelInTheBox = 'labelinthebox';

    /**
     * Validate if the given value is a valid Label type.
     *
     * @param string $value
     * @return bool
     */
    public static function isValid(string $value): bool
    {
        return in_array(strtolower($value), array_column(self::cases(), 'value'), true);
    }
}

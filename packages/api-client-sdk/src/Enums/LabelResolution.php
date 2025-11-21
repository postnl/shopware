<?php

declare(strict_types=1);

namespace Postnl\Sdk\Enums;

/**
 * Label DPI Resolution
 */
enum LabelResolution: int
{
    case DPI_200 = 200;
    case DPI_300 = 300;
    case DPI_600 = 600;

    /**
     * Validate if the given value is valid.
     *
     * @param int $value
     * @return bool
     */
    public static function isValid(int $value): bool
    {
        return in_array($value, array_column(self::cases(), 'value'), true);
    }
}

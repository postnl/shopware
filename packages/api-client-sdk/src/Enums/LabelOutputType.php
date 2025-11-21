<?php

declare(strict_types=1);

namespace Postnl\Sdk\Enums;

enum LabelOutputType: string
{
    case PDF = 'pdf';
    case ZPL = 'zpl'; // ZPL: not applicable to return endpoints
    case JPG = 'jpg';
    case GIF = 'gif';
    case PNG = 'png';

    /**
     * Validate if the given value is a valid LabelOutputType.
     *
     * @param string $value
     * @return bool
     */
    public static function isValid(string $value): bool
    {
        return in_array(strtolower($value), array_column(self::cases(), 'value'), true);
    }
}

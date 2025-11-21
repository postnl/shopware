<?php

declare(strict_types=1);

namespace Postnl\Sdk\Enums;

/**
 * Applies for return shipments:
 *
 * Specifies which party will print the shipment label.
 * Sending the return from BE means only "consumer" is available.
 * Sending from NL means only "retail" is available. For "retail" we advice outputType "PNG" or "JPG".
 * For consumer we advice "PDF"
 */
enum PrintMethod: string
{
    case Retail   = 'retailPrint';
    case Consumer = 'consumerPrint';

    /**
     * Validate if the given value is valid.
     *
     * @param string $value
     * @return bool
     */
    public static function isValid(string $value): bool
    {
        return in_array($value, array_column(self::cases(), 'value'), true);
    }
}

<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\Enum;

enum Zone: string
{
    /**
     * These zones are based on PostNL's internal product zones, not their tariff zones.
     * They are used to categorize shipments for different delivery regions.
     */
    case DOMESTIC_NL = 'NL';
    case DOMESTIC_BE = 'BE';
    case INTERNATIONAL_EU = 'EU';
    case INTERNATIONAL_ROW = 'ROW';

    public static function isDomestic(string $destinationZoneIso2): bool
    {
        return match ($destinationZoneIso2) {
            'NL', 'BE' => true,
            default => false,
        };
    }

    public static function isEU(string $destinationIso2): bool
    {
        /**
         * Based on the Parcel EU list at https://developer.postnl.nl/docs/#/http/reference-data/product-codes-international
         * Countries/regions with (n/a) do not have their own ISO-2 codes
         * The Canary Islands (IC) and Ceuta and Melilla (EA) are exceptional cases. They have their own ISO-2 codes for customs/tariff purposes listed here.
         */
        return match ($destinationIso2) {
            'AT', // Austria
            'BG', // Bulgaria
            'HR', // Croatia
            'CY', // Cyprus
            'DK', // Denmark (excluding Faroe Islands (FO) or Greenland (GL))
            'EE', // Estonia
            'FI', // Finland
            'FR', // France (including Monaco (MC) and Corsica (n/a), excluding Andorra (AD))
            'MC', // Monaco (see France)
            'DE', // Germany
            'SI', // Slovenia
            'GR', // Greece
            'HU', // Hungary
            'IE', // Ireland
            'IT', // Italy (excluding San Marino (SM) and Vatican City aka the Holy See (VA))
            'LV', // Latvia
            'LT', // Lithuania
            'LU', // Luxembourg
            'MT', // Malta
            'CZ', // Czech Republic
            'PL', // Poland
            'PT', // Portugal (including Azores (n/a) and Madeira (n/a))
            'RO', // Romania
            'SK', // Slovakia
            'ES', // Spain (including Balearic Islands (n/a), excluding Canary Islands (IC), Melilla (EA) and Ceuta (EA))
            'SE', // Sweden
            => true,
            default => false,
        };
    }

    public static function isROW(string $destinationIso2): bool
    {
        return !self::isDomestic($destinationIso2) && !self::isEU($destinationIso2);
    }
}

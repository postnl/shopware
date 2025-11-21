<?php

declare(strict_types=1);

namespace Postnl\Sdk\Enums;

/**
 * ISO 3166-1 alpha-2 country codes
 */
enum Country: string
{
    case NL = 'NL'; // Netherlands
    case BE = 'BE'; // Belgium
    case DE = 'DE'; // Germany
    case FR = 'FR'; // France
    case GB = 'GB'; // United Kingdom
    case IT = 'IT'; // Italy
    case ES = 'ES'; // Spain
    case AT = 'AT'; // Austria
    case DK = 'DK'; // Denmark
    case SE = 'SE'; // Sweden
    case NO = 'NO'; // Norway
    case FI = 'FI'; // Finland
    case PL = 'PL'; // Poland
    case CZ = 'CZ'; // Czech Republic
    case IE = 'IE'; // Ireland
    case PT = 'PT'; // Portugal
    case LU = 'LU'; // Luxembourg
    case CH = 'CH'; // Switzerland
    case US = 'US'; // United States
    case CA = 'CA'; // Canada
    case AU = 'AU'; // Australia
}

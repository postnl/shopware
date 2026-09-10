<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\Enum;

enum DeliveryWindow
{
    case DayTime; // Dependant on the receiver's address and the average delivery times for parcels in that area in the past 6 weeks.
    case Evening; // This is a standard period from 17:30 to 22:30
    case Guaranteed_1000; // Also known as Morning
    case Guaranteed_1200; // Also known as Noon
    case Guaranteed_1700; // Also known as Afternoon
}
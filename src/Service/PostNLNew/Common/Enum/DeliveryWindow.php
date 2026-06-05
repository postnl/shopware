<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\Common\Enum;

enum DeliveryWindow
{
    case DayTime;
    case Evening;
    case Guaranteed_1000;
    case Guaranteed_1200;
    case Guaranteed_1700;
}
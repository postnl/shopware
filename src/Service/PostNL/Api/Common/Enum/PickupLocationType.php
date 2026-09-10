<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\Enum;

enum PickupLocationType: string
{
    case Retail = 'Retail';
    case ParcelLocker = 'ParcelLocker';
}

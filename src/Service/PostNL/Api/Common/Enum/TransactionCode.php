<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\Enum;

enum TransactionCode: int
{
    case SaleOfGoods = 11;
    case ReturnedGoods = 21;
    case Gift = 31;
    case CommercialSample = 32;
    case Documents = 91;
}

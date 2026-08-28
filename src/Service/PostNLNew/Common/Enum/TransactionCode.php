<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\Common\Enum;

enum TransactionCode: int
{
    case SALE_OF_GOODS = 11;
    case RETURNED_GOODS = 21;
    case GIFT = 31;
    case COMMERCIAL_SAMPLE = 32;
    case DOCUMENTS = 91;
}

<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\Common\Enum;

enum ConfirmationType
{
    case Signature;
    case DeliveryCode;
}

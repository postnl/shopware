<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\Enum;

enum LabelType: string
{
    case Label = 'Label';
    case ReturnLabel = 'Return Label';
    case PrintcodeLabel = 'Printcode Label';
}
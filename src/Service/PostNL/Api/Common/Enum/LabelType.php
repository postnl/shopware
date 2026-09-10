<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\Enum;

enum LabelType
{
    case PDF;
    case ZPL;
    case JPG;
    case PNG;
    case GIF;
}

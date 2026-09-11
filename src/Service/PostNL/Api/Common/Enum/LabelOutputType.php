<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\Enum;

enum LabelOutputType
{
    case PDF;
    case ZPL;
    case JPG;
    case PNG;
    case GIF;
}

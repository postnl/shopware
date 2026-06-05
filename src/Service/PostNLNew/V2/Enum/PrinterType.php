<?php

namespace PostNL\Shopware6\Service\PostNLNew\V2\Enum;

enum PrinterType: string
{
    case PDF = 'GraphicFile|PDF';
    case JPG = 'GraphicFile|JPG';
    case GIF = 'GraphicFile|GIF';
    case ZPL = 'Zebra|Generic ZPL II';
}

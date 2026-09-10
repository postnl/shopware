<?php

namespace PostNL\Shopware6\Service\PostNL\Api\V2\Enum;

enum PrinterType: string
{
    case PDF = 'GraphicFile|PDF';
    case JPG = 'GraphicFile|JPG';
    case GIF = 'GraphicFile|GIF';
    case ZPL = 'Zebra|Generic ZPL II';

    public function supportsResolution(): bool
    {
        return match($this) {
            self::JPG, self::GIF, self::ZPL => true,
            default => false,
        };
    }
}

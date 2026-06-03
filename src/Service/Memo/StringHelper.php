<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\Memo;

class StringHelper
{
    public static function obfuscate(string $string, $visibleCharacters = 6): string
    {
        return sprintf("%s..%s", substr($string, 0, $visibleCharacters), substr($string, -$visibleCharacters));
    }
}
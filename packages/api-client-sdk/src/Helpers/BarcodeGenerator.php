<?php

declare(strict_types=1);

namespace Postnl\Sdk\Helpers;

use Random\RandomException;

/**
 * TODO: remove after testing
 */
final class BarcodeGenerator
{
    private string $prefix;

    public function __construct(string $prefix = '3SDEVC')
    {
        $this->prefix = $prefix;
    }

    /**
     * Generate a random barcode.
     *
     * @throws RandomException
     */
    public function generate(): string
    {
        $randomNumber = random_int(100000000, 999999999);

        return $this->prefix . $randomNumber;
    }
}

<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Common\DTO\Barcode;

use PostNL\Shopware6\Service\PostNL\Common\DTO\ResponseInterface;

class GenerateBarcodeResponse implements ResponseInterface
{
    /** @var string[] */
    protected array $barcodes;

    /**
     * @param string[]|string $barcodes
     */
    public function __construct(
        $barcodes
    ) {
        if (is_string($barcodes)) {
            $this->barcodes = [$barcodes];
        } else {
            $this->barcodes = $barcodes;
        }
    }

    /**
     * @return string[]
     */
    public function getBarcodes(): array
    {
        return $this->barcodes;
    }

    public function getBarcode(): string
    {
        return $this->barcodes[0] ?? '';
    }
}

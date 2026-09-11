<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request;

use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\DataTransferObject;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ReturnOption\ReturnOptionInterface;

class ReturnOptionsDTO extends DataTransferObject
{
    public function __construct(
        protected AddressDTO            $address,
        protected ReturnOptionInterface $option,
        protected ?string               $barcode = null,
    ) {}

    public function getAddress(): AddressDTO
    {
        return $this->address;
    }

    public function setAddress(AddressDTO $address): void
    {
        $this->address = $address;
    }

    public function getOption(): ReturnOptionInterface
    {
        return $this->option;
    }

    public function setOption(ReturnOptionInterface $option): void
    {
        $this->option = $option;
    }

    public function getBarcode(): string
    {
        return $this->barcode;
    }

    public function setBarcode(string $barcode): void
    {
        $this->barcode = $barcode;
    }
}

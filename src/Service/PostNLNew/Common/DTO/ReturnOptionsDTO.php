<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\Common\DTO;

use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ReturnOption\ReturnOptionInterface;

class ReturnOptionsDTO
{
    public function __construct(
        protected AddressDTO $returnAddress,
        protected ReturnOptionInterface $returnOption,
    ) {}

    public function getReturnAddress(): AddressDTO
    {
        return $this->returnAddress;
    }

    public function setReturnAddress(AddressDTO $returnAddress): void
    {
        $this->returnAddress = $returnAddress;
    }

    public function getReturnOption(): ReturnOptionInterface
    {
        return $this->returnOption;
    }

    public function setReturnOption(ReturnOptionInterface $returnOption): void
    {
        $this->returnOption = $returnOption;
    }
}

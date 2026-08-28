<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\V2\DTO;

use PostNL\Shopware6\Service\PostNLNew\Common\DTO\AddressDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ReturnOption\ReturnOptionInterface;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ReturnOptionsDTO as BaseReturnOptionsDTO;

class ReturnOptionsDTO extends BaseReturnOptionsDTO
{
    public function __construct(
        AddressDTO            $returnAddress,
        ReturnOptionInterface $returnOption,
        protected string      $returnBarcode,
    )
    {
        parent::__construct($returnAddress, $returnOption);
    }

    public function getReturnBarcode(): string
    {
        return $this->returnBarcode;
    }
}
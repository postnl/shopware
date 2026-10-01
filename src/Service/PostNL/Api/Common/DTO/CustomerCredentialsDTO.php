<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\DTO;

use SensitiveParameter;

class CustomerCredentialsDTO
{
    public function __construct(
        #[SensitiveParameter] protected string $customerNumber,
        #[SensitiveParameter] protected string $customerCode,
    ) {}

    public function getCustomerNumber(): string
    {
        return $this->customerNumber;
    }

    public function getCustomerCode(): string
    {
        return $this->customerCode;
    }
}
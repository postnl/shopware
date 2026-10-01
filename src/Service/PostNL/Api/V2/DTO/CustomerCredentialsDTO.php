<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\V2\DTO;

use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\CustomerCredentialsDTO as CommonCustomerCredentials;
use SensitiveParameter;

class CustomerCredentialsDTO extends CommonCustomerCredentials
{
    public function __construct(
        #[SensitiveParameter] string $customerNumber,
        #[SensitiveParameter] string $customerCode,
        #[SensitiveParameter] protected string $globalPackCustomerCode,
        #[SensitiveParameter] protected string $globalPackBarcodeType,
    )
    {
        parent::__construct($customerNumber, $customerCode);
    }

    public function getGlobalPackCustomerCode(): string
    {
        return $this->globalPackCustomerCode;
    }

    public function getGlobalPackBarcodeType(): string
    {
        return $this->globalPackBarcodeType;
    }
}
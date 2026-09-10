<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\Client;

use PostNL\Shopware6\Struct\Config\CustomerDataStruct;
use Shopware\Core\Framework\Context;

interface ClientFactoryInterface
{
    public function createClient(
        string              $apiKey,
        bool                $sandbox = false,
        bool                $debug = false,
        ?CustomerDataStruct $customerData = null
    ): ClientInterface;

    public function createClientForSalesChannel(
        string $salesChannelId,
        Context $context
    ): ClientInterface;
}
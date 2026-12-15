<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\Shopware\Cart\Delivery\Surcharge;

use PostNL\Shopware6\Struct\Config\ConfigStruct;
use Shopware\Core\Checkout\Cart\Delivery\Struct\Delivery;
use Shopware\Core\Framework\Struct\ArrayStruct;
use Shopware\Core\System\SalesChannel\SalesChannelContext;

interface SurchargeInterface
{
    public function supports(string $deliveryType): bool;

    public function calculate(Delivery $delivery, ArrayStruct $data, ConfigStruct $config, SalesChannelContext $context): float;
}
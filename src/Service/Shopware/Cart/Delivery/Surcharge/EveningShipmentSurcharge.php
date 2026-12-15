<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\Shopware\Cart\Delivery\Surcharge;

use PostNL\Shopware6\Defaults;
use PostNL\Shopware6\Service\PostNL\Delivery\DeliveryType;
use PostNL\Shopware6\Struct\Config\ConfigStruct;
use PostNL\Shopware6\Struct\TimeframeStruct;
use Shopware\Core\Checkout\Cart\Delivery\Struct\Delivery;
use Shopware\Core\Framework\Struct\ArrayStruct;
use Shopware\Core\System\SalesChannel\SalesChannelContext;

class EveningShipmentSurcharge implements SurchargeInterface
{

    public function supports(string $deliveryType): bool
    {
        return $deliveryType === DeliveryType::SHIPMENT;
    }

    public function calculate(
        Delivery $delivery,
        ArrayStruct $data,
        ConfigStruct $config,
        SalesChannelContext $context
    ): float
    {
        /** @var TimeframeStruct $timeframe */
        $timeframe = $data->get(Defaults::CUSTOM_FIELDS_TIMEFRAME_KEY);

        if (!$timeframe instanceof TimeframeStruct) {
            return 0;
        }

        $surcharge = 0;

        foreach($timeframe->getOptions() as $option) {
            switch(strtolower($option)) {
                case 'evening':
                    if($config->getEveningDelivery()) {
                        $surcharge += $config->getEveningSurcharge();
                    }
                    break;
            }
        }

        return $surcharge;
    }
}
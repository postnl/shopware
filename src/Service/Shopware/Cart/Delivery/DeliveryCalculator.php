<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\Shopware\Cart\Delivery;

use PostNL\Shopware6\Defaults;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\TimeSlotDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\DeliveryWindow;
use PostNL\Shopware6\Service\Shopware\CartService;
use PostNL\Shopware6\Service\Shopware\ConfigService;
use PostNL\Shopware6\Service\Shopware\DataExtractor\ShippingMethodDataExtractor;
use PostNL\Shopware6\Struct\Config\ConfigStruct;
use Shopware\Core\Checkout\Cart\Cart;
use Shopware\Core\Checkout\Cart\Delivery\DeliveryCalculator as ShopwareDeliveryCalculator;
use Shopware\Core\Checkout\Cart\Delivery\Struct\Delivery;
use Shopware\Core\Checkout\Cart\Delivery\Struct\DeliveryCollection;
use Shopware\Core\Checkout\Cart\LineItem\CartDataCollection;
use Shopware\Core\Checkout\Cart\Price\QuantityPriceCalculator;
use Shopware\Core\Checkout\Cart\Price\Struct\QuantityPriceDefinition;
use Shopware\Core\Checkout\Cart\Tax\PercentageTaxRuleBuilder;
use Shopware\Core\Defaults as ShopwareDefaults;
use Shopware\Core\Framework\Struct\ArrayStruct;
use Shopware\Core\System\SalesChannel\SalesChannelContext;

class DeliveryCalculator extends ShopwareDeliveryCalculator
{
    private QuantityPriceCalculator $priceCalculator;
    private ShippingMethodDataExtractor $shippingMethodDataExtractor;
    private ConfigService $configService;

    public function __construct(
        QuantityPriceCalculator $priceCalculator,
        PercentageTaxRuleBuilder $percentageTaxRuleBuilder,
        ShippingMethodDataExtractor $shippingMethodDataExtractor,
        ConfigService $configService
    )
    {
        parent::__construct($priceCalculator, $percentageTaxRuleBuilder);

        $this->priceCalculator = $priceCalculator;
        $this->shippingMethodDataExtractor = $shippingMethodDataExtractor;
        $this->configService = $configService;
    }

    public function calculate(
        CartDataCollection $data,
        Cart $cart,
        DeliveryCollection $deliveries,
        SalesChannelContext $context
    ): void
    {
        parent::calculate($data, $cart, $deliveries, $context);

        if(!$cart->hasExtensionOfType(CartService::EXTENSION, ArrayStruct::class)) {
            return;
        }

        /** @var ArrayStruct $postNlData */
        $postNlData = $cart->getExtensionOfType(CartService::EXTENSION, ArrayStruct::class);

        foreach($deliveries as $delivery) {
            $this->calculateSurcharge($postNlData, $delivery, $context);
        }
    }

    private function calculateSurcharge(
        ArrayStruct $data,
        Delivery $delivery,
        SalesChannelContext $context
    ): void
    {
        $deliveryType = $this->shippingMethodDataExtractor->extractDeliveryType($delivery->getShippingMethod());

        if(empty($deliveryType)) {
            return;
        }

        $config = $this->configService->getConfiguration($context->getSalesChannelId(), $context->getContext());

        switch($deliveryType) {
            case 'shipment':
                $this->calculateShipmentSurcharge($data, $delivery, $config, $context);
                break;
        }
    }

    private function calculateShipmentSurcharge(
        ArrayStruct $data,
        Delivery $delivery,
        ConfigStruct $config,
        SalesChannelContext $context
    ): void
    {
        if(!$data->has(Defaults::CUSTOM_FIELDS_TIMEFRAME_KEY)) {
            return;
        }

        /** @var TimeSlotDTO $timeSlot */
        $timeSlot = $data->get(Defaults::CUSTOM_FIELDS_TIMEFRAME_KEY);

        if(!$timeSlot instanceof TimeSlotDTO) {
            return;
        }

        $surcharge = match($timeSlot->getDeliveryWindow()) {
            default => 0,
            DeliveryWindow::Evening => $config->getEveningSurcharge(),
        };

        if($context->getCurrency()->getId() === ShopwareDefaults::CURRENCY) {
            $surcharge *= $context->getContext()->getCurrencyFactor();
        }

        $shippingCosts = $delivery->getShippingCosts();

        $definition = new QuantityPriceDefinition(
            $shippingCosts->getUnitPrice() + $surcharge,
            $shippingCosts->getTaxRules(),
            $shippingCosts->getQuantity()
        );

        $calculatedPrice = $this->priceCalculator->calculate($definition, $context);

        $delivery->setShippingCosts($calculatedPrice);
    }
}

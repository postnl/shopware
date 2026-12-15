<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\Shopware\Cart\Delivery;

use PostNL\Shopware6\Service\Shopware\Cart\Delivery\Surcharge\SurchargeInterface;
use PostNL\Shopware6\Service\Shopware\CartService;
use PostNL\Shopware6\Service\Shopware\ConfigService;
use PostNL\Shopware6\Service\Shopware\DataExtractor\ShippingMethodDataExtractor;
use Shopware\Core\Checkout\Cart\Cart;
use Shopware\Core\Checkout\Cart\CartBehavior;
use Shopware\Core\Checkout\Cart\CartProcessorInterface;
use Shopware\Core\Checkout\Cart\LineItem\CartDataCollection;
use Shopware\Core\Checkout\Cart\Price\QuantityPriceCalculator;
use Shopware\Core\Checkout\Cart\Price\Struct\QuantityPriceDefinition;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Struct\ArrayStruct;
use Shopware\Core\System\SalesChannel\SalesChannelContext;

class DeliverySurchargeProcessor implements CartProcessorInterface
{
    public function __construct(
        protected ConfigService               $configService,
        protected ShippingMethodDataExtractor $shippingMethodDataExtractor,
        /** @var iterable<SurchargeInterface> */
        protected iterable                    $surchargeCalculators = [],
        protected QuantityPriceCalculator     $priceCalculator,
    ) {}

    public function process(
        CartDataCollection  $data,
        Cart                $original,
        Cart                $toCalculate,
        SalesChannelContext $context,
        CartBehavior        $behavior
    ): void
    {
        if (!$toCalculate->hasExtensionOfType(CartService::EXTENSION, ArrayStruct::class)) {
            return;
        }

        $config = $this->configService->getConfiguration($context->getSalesChannelId(), $context->getContext());

        /** @var ArrayStruct $postNlData */
        $postNlData = $toCalculate->getExtensionOfType(CartService::EXTENSION, ArrayStruct::class);

        foreach ($toCalculate->getDeliveries() as $delivery) {
            $deliveryType = $this->shippingMethodDataExtractor->extractDeliveryType($delivery->getShippingMethod());

            if (empty($deliveryType)) {
                continue;
            }

            $surcharge = 0;
            foreach ($this->surchargeCalculators as $surchargeCalculator) {
                if (!$surchargeCalculator->supports($deliveryType)) {
                    continue;
                }

                $surcharge += $surchargeCalculator->calculate(clone $delivery, $postNlData, $config, $context);
            }

            if ($surcharge === 0.0) {
                continue;
            }

            $surcharge *= $context->getContext()->getCurrencyFactor();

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
}
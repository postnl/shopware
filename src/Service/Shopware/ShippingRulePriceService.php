<?php

namespace PostNL\Shopware6\Service\Shopware;

use PostNL\Shopware6\Defaults as PostNLDefaults;
use PostNL\Shopware6\Service\PostNL\Delivery\DeliveryType;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Shopware\Core\Checkout\Shipping\Aggregate\ShippingMethodPrice\ShippingMethodPriceEntity;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\MultiFilter;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\DependencyInjection\ContainerInterface;

class ShippingRulePriceService
{
    public static function instance(ContainerInterface $container,): self
    {
        return new self(
            $container->get('shipping_method_price.repository'),
            $container->get('postnl.logger', ContainerInterface::NULL_ON_INVALID_REFERENCE) ?? new NullLogger()
        );
    }

    public function __construct(
        protected EntityRepository $shippingMethodPriceRepository,
        protected LoggerInterface  $logger,
    ) {}

    /**
     * Create pricing matrices for a rule
     *
     * @param array<string, string> $shippingTypeIdMapping Maps a shipping method (shipment, pickup, mailbox) to its Shopware ID.
     * @param array<string, string> $zoneRuleIdMapping Maps a PostNL zone to its Shopware rule ID.
     */
    public function createPricingMatrices(
        array   $shippingTypeIdMapping,
        array   $zoneRuleIdMapping,
        Context $context
    ): void
    {
        foreach ($shippingTypeIdMapping as $shippingType => $shippingMethodId) {
            switch ($shippingType) {
                case DeliveryType::SHIPMENT:
                    $this->createPricingMatrix($shippingMethodId, $zoneRuleIdMapping[PostNLDefaults::ZONE_ONLY_NETHERLANDS], $context);
                    $this->createPricingMatrix($shippingMethodId, $zoneRuleIdMapping[PostNLDefaults::ZONE_ONLY_BELGIUM], $context);
                    $this->createPricingMatrix($shippingMethodId, $zoneRuleIdMapping[PostNLDefaults::ZONE_ONLY_EUROPE], $context);
                    $this->createPricingMatrix($shippingMethodId, $zoneRuleIdMapping[PostNLDefaults::ZONE_ONLY_REST_OF_WORLD], $context);
                    break;
                case DeliveryType::PICKUP:
                    $this->createPricingMatrix($shippingMethodId, $zoneRuleIdMapping[PostNLDefaults::ZONE_ONLY_NETHERLANDS], $context);
                    $this->createPricingMatrix($shippingMethodId, $zoneRuleIdMapping[PostNLDefaults::ZONE_ONLY_BELGIUM], $context);
                    break;
                case DeliveryType::MAILBOX:
                    $this->createPricingMatrix($shippingMethodId, $zoneRuleIdMapping[PostNLDefaults::ZONE_ONLY_NETHERLANDS], $context);
                    $this->createPricingMatrix($shippingMethodId, $zoneRuleIdMapping[PostNLDefaults::ZONE_ONLY_EUROPE], $context);
                    $this->createPricingMatrix($shippingMethodId, $zoneRuleIdMapping[PostNLDefaults::ZONE_ONLY_REST_OF_WORLD], $context);
                    break;
            }
        }
    }

    public function createPricingMatrix(string $shippingMethodId, string $ruleId, Context $context): ?string
    {
        //Check if it does not already exist
        $criteria = new Criteria();
        $criteria->addFilter(
            new MultiFilter(
                MultiFilter::CONNECTION_AND,
                [
                    new EqualsFilter('shippingMethodId', $shippingMethodId),
                    new EqualsFilter('ruleId', $ruleId),
                ]
            )
        );

        $result = $this->shippingMethodPriceRepository->search($criteria, $context);

        if ($result->getTotal() > 0) {
            /** @var ShippingMethodPriceEntity $entity */
            $entity = $result->getEntities()->first();
            return $entity->getId();
        }

        //It does not, create.
        $id = Uuid::randomHex();
        $currencyPrice = [
            'c' . Defaults::CURRENCY => [
                'net'        => '0',
                'gross'      => '0',
                'linked'     => false,
                'currencyId' => Defaults::CURRENCY,
            ],
        ];

        $result = $this->shippingMethodPriceRepository->create(
            [
                [
                    'id' => $id,
                    'calculation' => 2,
                    'quantityStart' => 1,
                    'currencyPrice' => $currencyPrice,
                    'shippingMethodId' => $shippingMethodId,
                    'ruleId' => $ruleId,
                    'price' => 0,
                ],
            ],
            $context
        );

        if (empty($result->getErrors())) {
            return $id;
        }
        else {
            $this->logger->error("Could not create Shipping method price",
                [
                    'shippingMethodId' => $shippingMethodId,
                    'ruleId' => $ruleId,
                    'result' => $result,
                ]);
            return null;
        }
    }
}
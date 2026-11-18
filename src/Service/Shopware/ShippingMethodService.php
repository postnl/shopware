<?php declare(strict_types=1);

namespace PostNL\Shopware6\Service\Shopware;

use PostNL\Shopware6\Service\PostNL\Delivery\DeliveryType;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Shopware\Core\Checkout\Cart\Rule\CartAmountRule;
use Shopware\Core\Checkout\Shipping\ShippingMethodEntity;
use Shopware\Core\Content\Rule\RuleDefinition;
use Shopware\Core\Content\Rule\RuleEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\DeliveryTime\DeliveryTimeDefinition;
use Shopware\Core\System\DeliveryTime\DeliveryTimeEntity;
use Symfony\Component\DependencyInjection\ContainerInterface;

class ShippingMethodService
{
    public static function instance(ContainerInterface $container): self
    {
        return new ShippingMethodService(
            $container->get('delivery_time.repository'),
            $container->get('rule.repository'),
            $container->get('shipping_method.repository'),
            $container->get('postnl.logger', ContainerInterface::NULL_ON_INVALID_REFERENCE) ?? new NullLogger()
        );
    }

    private const NAMES = [
        'shipment' => [
            'en-GB' => 'PostNL standard shipping',
            'nl-NL' => 'PostNL standaard verzending',
            'de-DE' => 'PostNL Standardversand',
        ],
        'pickup' => [
            'en-GB' => 'Pickup at PostNL point',
            'nl-NL' => 'Ophalen bij PostNL-punt',
            'de-DE' => 'Abholung am PostNL-Punkt',
        ],
        'mailbox' => [
            'en-GB' => 'PostNL Mailbox parcel',
            'nl-NL' => 'PostNL Brievenbuspakje',
            'de-DE' => 'PostNL Mailbox parcel',
        ],
    ];

    public function __construct(
        protected EntityRepository $deliveryTimeRepository,
        protected EntityRepository $ruleRepository,
        protected EntityRepository $shippingMethodRepository,
        protected LoggerInterface  $logger
    ) {}

    public function createShippingMethods(string $iconId, Context $context): array
    {
        try {
            $rule = $this->getCartAmountRule($context);
            $deliveryTime = $this->getDeliveryTime($context);
        }
        catch (\Exception $e) {
            $this->logger->critical($e->getMessage());
            throw $e;
        }

        $shippingIds = [];
        foreach ([DeliveryType::SHIPMENT, DeliveryType::PICKUP, DeliveryType::MAILBOX] as $deliveryType) {
            $shippingIds[$deliveryType] = $this->createShippingMethod($deliveryType, $rule->getId(), $deliveryTime->getId(), $iconId, $context);
        }

        return $shippingIds;
    }

    public function createShippingMethod(
        string  $deliveryType,
        string  $ruleId,
        string  $deliveryTimeId,
        string  $iconId,
        Context $context
    ): string
    {
        try {
            $existingShippingMethod = $this->getShippingMethodForType($deliveryType, $context);
            return $existingShippingMethod->getId();
        } catch (\Exception $e) {
            // Do nothing, it doesn't exist so create it.
        }

        $id = Uuid::randomHex();

        // Create the shipping method
        $event = $this->shippingMethodRepository->create(
            [
                [
                    'id'                 => $id,
                    'name'               => self::NAMES[$deliveryType],
                    'active'             => false,
                    'availabilityRuleId' => $ruleId,
                    'deliveryTimeId'     => $deliveryTimeId,
                    'mediaId'            => $iconId,
                    'technicalName'      => $this->getTechnicalName($deliveryType),
                    'prices'             => [
                        [
                            'calculation'   => 1,
                            'currencyId'    => $context->getCurrencyId(),
                            'price'         => 0.0,
                            'quantityStart' => 1,
                        ],
                    ],
                ],
            ],
            $context
        );

        if (!empty($event->getErrors())) {
            $this->logger->error(
                implode(', ', $event->getErrors()),
                $event->getErrors()
            );
        }

        return $id;
    }

    private function getTechnicalName(string $deliveryType): string
    {
        return 'postnl_'.strtolower($deliveryType);
    }

    /**
     * @param string  $deliveryType
     * @param Context $context
     * @return ShippingMethodEntity
     * @throws \Exception
     */
    private function getShippingMethodForType(string $deliveryType, Context $context): ShippingMethodEntity
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('technicalName', $this->getTechnicalName($deliveryType)));

        $shippingMethod = $this->shippingMethodRepository->search($criteria, $context)->first();

        if ($shippingMethod instanceof ShippingMethodEntity) {
            return $shippingMethod;
        }

        // TODO unique exception
        throw new \Exception('Method not found');
    }

    /**
     * Returns an availability rule. Creates it if it does not exist.
     *
     * @param Context $context
     * @return RuleEntity
     * @throws \Exception
     */
    private function getCartAmountRule(Context $context): RuleEntity
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('moduleTypes', null));
        $criteria->addFilter(new EqualsFilter('conditions.type', CartAmountRule::RULE_NAME));
        $criteria->addFilter(new EqualsFilter('conditions.value.amount', 0));
        $criteria->addFilter(new EqualsFilter('conditions.value.operator', CartAmountRule::OPERATOR_GTE));

        $rule = $this->ruleRepository->search($criteria, $context)->first();

        if ($rule instanceof RuleEntity) {
            return $rule;
        }

        $writeEvents = $this->ruleRepository
            ->create(
                [
                    [
                        'name'       => 'Cart >= 0',
                        'priority'   => 500,
                        'conditions' => [
                            [
                                'type'  => CartAmountRule::RULE_NAME,
                                'value' => [
                                    'amount'   => 0,
                                    'operator' => CartAmountRule::OPERATOR_GTE,
                                ],
                            ],
                        ],
                    ],
                ],
                $context
            )
            ->getEventByEntityName(RuleDefinition::ENTITY_NAME);

        if (count($writeEvents->getWriteResults()) > 0) {
            return $this->getCartAmountRule($context);
        }

        throw new \Exception('Could not get availability rule for shipping methods');
    }

    /**
     * Returns a delivery time. Creates it if it does not exist.
     *
     * @param Context $context
     * @return DeliveryTimeEntity|null
     * @throws \Exception
     */
    protected function getDeliveryTime(Context $context): DeliveryTimeEntity
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('min', 1));
        $criteria->addFilter(new EqualsFilter('max', 3));
        $criteria->addFilter(new EqualsFilter('unit', 'day'));

        $deliveryTime = $this->deliveryTimeRepository->search($criteria, $context)->first();

        if ($deliveryTime instanceof DeliveryTimeEntity) {
            return $deliveryTime;
        }

        $writeEvents = $this->deliveryTimeRepository
            ->create(
                [
                    [
                        'name' => '1-3 days',
                        'min'  => 1,
                        'max'  => 3,
                        'unit' => 'day',
                    ],
                ],
                $context
            )
            ->getEventByEntityName(DeliveryTimeDefinition::ENTITY_NAME);

        if (count($writeEvents->getWriteResults()) > 0) {
            return $this->getDeliveryTime($context);
        }

        throw new \Exception('Could not get delivery time for shipping methods');
    }
}

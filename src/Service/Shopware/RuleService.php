<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\Shopware;

use PostNL\Shopware6\Defaults;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\DependencyInjection\ContainerInterface;

class RuleService
{
    public static function instance(ContainerInterface $container): self
    {
        return new self(
            $container->get('rule.repository'),
            $container->get('postnl.logger', ContainerInterface::NULL_ON_INVALID_REFERENCE) ?? new NullLogger()
        );
    }

    public function __construct(
        protected EntityRepository $ruleRepository,
        protected LoggerInterface  $logger
    ) {}

    public function addPostNLShippingRules(Context $context): array
    {
        $zoneArray = [
            Defaults::ZONE_ONLY_NETHERLANDS   => "NL",
            Defaults::ZONE_ONLY_BELGIUM       => "BE",
            Defaults::ZONE_ONLY_EUROPE        => "EU",
            Defaults::ZONE_ONLY_REST_OF_WORLD => "GLOBAL",
        ];

        $resultArray = [];

        foreach ($zoneArray as $zoneName => $zone) {
            $resultArray[$zoneName] = $this->addPostNLShippingRule($zoneName, $zone, $context);
        }

        return $resultArray;
    }

    private function addPostNLShippingRule(string $name, string $zone, Context $context): ?string
    {
        $this->logger->info("Checking for shipping rule");

        $criteria = new Criteria();
        $criteria->addFilter(
            new EqualsFilter('conditions.value.postNLZones', "[\"" . $zone . "\"]")
        );

        $result = $this->ruleRepository->search($criteria, $context);

        if ($result->getTotal() != 0) {
            //The rules already exist
            return $result->first()->getId();
        }
        $this->logger->info("Creating shipping rules");

        $id = Uuid::randomHex();

        $result = $this->ruleRepository->create(
            [
                [
                    'id'         => $id,
                    'name'       => $name,
                    'priority'   => 100,
                    'conditions' => [
                        [
                            'type'  => 'postnlZone',
                            'value' => [
                                "operator"    => "=",
                                "postNLZones" => [
                                    $zone,
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            $context
        );

        $this->logger->info("Shipping rule created", ['Result' => $result]);

        return $id;
    }
}

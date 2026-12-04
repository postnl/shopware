<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Migration;

use Doctrine\DBAL\Connection;
use PostNL\Shopware6\Component\Migration\ProductMigration;
use PostNL\Shopware6\Defaults;
use PostNL\Shopware6\Entity\Product\ProductDefinition;
use PostNL\Shopware6\Service\PostNL\Delivery\DeliveryType;
use PostNL\Shopware6\Service\PostNL\Delivery\Zone\Zone;
use Shopware\Core\Framework\Uuid\Uuid;

/**
 * @internal
 */
class Migration1796401275CreateV6_0DeliveryCodeProducts extends ProductMigration
{
    public function getCreationTimestamp(): int
    {
        return 1796401275;
    }

    public function update(Connection $connection): void
    {
        $products = [
            [
                'id'                                       => Uuid::fromHexToBytes(Defaults::PRODUCT_SHIPMENT_NL_NL_3085_004_020),
                'product_code_delivery'                    => '3085',
                'source_zone'                              => Zone::NL,
                'destination_zone'                         => Zone::NL,
                'delivery_type'                            => DeliveryType::SHIPMENT,
                ProductDefinition::STOR_HOME_ALONE => 0,
                ProductDefinition::STOR_RETURN_IF_NOT_HOME => 0,
                ProductDefinition::STOR_INSURANCE => 1,
                ProductDefinition::STOR_SIGNATURE => 0,
                ProductDefinition::STOR_DELIVERY_CODE => 1,
                ProductDefinition::STOR_AGE_CHECK => 0,
            ],
            [
                'id'                                       => Uuid::fromHexToBytes(Defaults::PRODUCT_SHIPMENT_NL_BE_4946_004_020),
                'product_code_delivery'                    => '4946',
                'source_zone'                              => Zone::NL,
                'destination_zone'                         => Zone::BE,
                'delivery_type'                            => DeliveryType::SHIPMENT,
                ProductDefinition::STOR_HOME_ALONE => 0,
                ProductDefinition::STOR_RETURN_IF_NOT_HOME => 0,
                ProductDefinition::STOR_INSURANCE => 1,
                ProductDefinition::STOR_SIGNATURE => 0,
                ProductDefinition::STOR_DELIVERY_CODE => 1,
                ProductDefinition::STOR_AGE_CHECK => 0,
            ],
            [
                'id'                                       => Uuid::fromHexToBytes(Defaults::PRODUCT_SHIPMENT_BE_BE_4961_004_020),
                'product_code_delivery'                    => '4961',
                'source_zone'                              => Zone::BE,
                'destination_zone'                         => Zone::BE,
                'delivery_type'                            => DeliveryType::SHIPMENT,
                ProductDefinition::STOR_HOME_ALONE => 0,
                ProductDefinition::STOR_RETURN_IF_NOT_HOME => 0,
                ProductDefinition::STOR_INSURANCE => 1,
                ProductDefinition::STOR_SIGNATURE => 0,
                ProductDefinition::STOR_DELIVERY_CODE => 1,
                ProductDefinition::STOR_AGE_CHECK => 0,
            ],
            [
                'id'                                       => Uuid::fromHexToBytes(Defaults::PRODUCT_SHIPMENT_BE_NL_4890_004_020),
                'product_code_delivery'                    => '4890',
                'source_zone'                              => Zone::BE,
                'destination_zone'                         => Zone::NL,
                'delivery_type'                            => DeliveryType::SHIPMENT,
                ProductDefinition::STOR_HOME_ALONE => 0,
                ProductDefinition::STOR_RETURN_IF_NOT_HOME => 0,
                ProductDefinition::STOR_INSURANCE => 1,
                ProductDefinition::STOR_SIGNATURE => 0,
                ProductDefinition::STOR_DELIVERY_CODE => 1,
                ProductDefinition::STOR_AGE_CHECK => 0,
            ],
        ];

        $this->insertProducts($connection, $products);
    }
}

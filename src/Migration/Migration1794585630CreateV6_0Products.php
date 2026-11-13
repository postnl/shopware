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
class Migration1794585630CreateV6_0Products extends ProductMigration
{
    public function getCreationTimestamp(): int
    {
        return 1794585630;
    }

    public function update(Connection $connection): void
    {
        $products = [
            [
                'id'                                       => Uuid::fromHexToBytes(Defaults::PRODUCT_MAILBOX_NL_NL_2948),
                'product_code_delivery'                    => '2948',
                'source_zone'                              => Zone::NL,
                'destination_zone'                         => Zone::NL,
                'delivery_type'                            => DeliveryType::MAILBOX,
                ProductDefinition::STOR_MAILBOX_48         => 1,
            ],
        ];

        $this->insertProducts($connection, $products);
    }
}

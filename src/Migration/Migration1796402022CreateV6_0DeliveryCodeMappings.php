<?php declare(strict_types=1);

namespace PostNL\Shopware6\Migration;

use Doctrine\DBAL\Connection;
use PostNL\Shopware6\Component\Migration\MappingMigration;
use PostNL\Shopware6\Defaults;
use PostNL\Shopware6\Entity\Product\Aggregate\ProductOptionRequiredMappingDefinition;

class Migration1796402022CreateV6_0DeliveryCodeMappings extends MappingMigration
{
    public function getCreationTimestamp(): int
    {
        return 1796402022;
    }

    public function update(Connection $connection): void
    {
        $this->insert($connection, ProductOptionRequiredMappingDefinition::ENTITY_NAME, [
            [
                'product_id' => Defaults::PRODUCT_SHIPMENT_NL_NL_3085_004_020,
                'option_id'  => Defaults::OPTION_004_020,
            ],
            [
                'product_id' => Defaults::PRODUCT_SHIPMENT_NL_BE_4946_004_020,
                'option_id'  => Defaults::OPTION_004_020,
            ],
            [
                'product_id' => Defaults::PRODUCT_SHIPMENT_BE_BE_4961_004_020,
                'option_id'  => Defaults::OPTION_004_020,
            ],
            [
                'product_id' => Defaults::PRODUCT_SHIPMENT_BE_NL_4890_004_020,
                'option_id'  => Defaults::OPTION_004_020,
            ],
        ]);
    }

    public function updateDestructive(Connection $connection): void
    {
        // implement update destructive
    }
}

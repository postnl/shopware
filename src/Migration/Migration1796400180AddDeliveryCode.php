<?php declare(strict_types=1);

namespace PostNL\Shopware6\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

/**
 * @internal
 */
class Migration1796400180AddDeliveryCode extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1796400180;
    }

    public function update(Connection $connection): void
    {
        $sql = <<<SQL
ALTER TABLE `postnl_product` 
    ADD `delivery_code` TINYINT(1) NULL DEFAULT NULL AFTER `signature`;

UPDATE `postnl_product` SET `delivery_code` = 0, `updated_at` = NOW() WHERE `source_zone` IN ('NL', 'BE') AND `destination_zone` IN ('NL', 'BE') AND `delivery_type` = 'shipment';
SQL;

        $connection->executeStatement($sql);
    }
}

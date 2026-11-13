<?php declare(strict_types=1);

namespace PostNL\Shopware6\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

/**
 * @internal
 */
class Migration1794585422AddMailbox48Hours extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1794585422;
    }

    public function update(Connection $connection): void
    {
        $sql = <<<SQL
ALTER TABLE `postnl_product` 
    ADD `mailbox_48` TINYINT(1) NULL DEFAULT NULL AFTER `track_and_trace`;

UPDATE `postnl_product` SET `mailbox_48` = 0, `updated_at` = NOW() WHERE `source_zone` = 'NL' AND `destination_zone` = 'NL' AND `delivery_type` = 'mailbox';
SQL;

        $connection->executeStatement($sql);
    }
}

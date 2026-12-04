<?php declare(strict_types=1);

namespace PostNL\Shopware6\Migration;

use Doctrine\DBAL\Connection;
use PostNL\Shopware6\Component\Migration\OptionMigration;
use PostNL\Shopware6\Defaults;
use Shopware\Core\Framework\Uuid\Uuid;

class Migration1796402008CreateV6_0DeliveryCodeOption extends OptionMigration
{
    public function getCreationTimestamp(): int
    {
        return 1796402008;
    }

    public function update(Connection $connection): void
    {
        $options = [
            [
                'id' => Uuid::fromHexToBytes(Defaults::OPTION_004_020),
                'name' => [
                    'en-GB' => 'Delivery code',
                    'de-DE' => 'Auslieferungscode',
                    'nl-NL' => 'Bezorgcode',
                ],
                'description' => [
                    'en-GB' => 'Required option for delivery code',
                    'de-DE' => 'Obligatorische Option für Auslieferungscode',
                    'nl-NL' => 'Vereiste optie voor bezorgcode',
                ],
                'characteristic' => '004',
                'option' => '020',
                'hidden' => 1,
            ],
        ];

        $this->insertOptions($connection, $options);
    }

    public function updateDestructive(Connection $connection): void
    {
        // implement update destructive
    }
}

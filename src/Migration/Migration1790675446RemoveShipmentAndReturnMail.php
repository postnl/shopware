<?php declare(strict_types=1);

namespace PostNL\Shopware6\Migration;

use Doctrine\DBAL\Connection;
use PostNL\Shopware6\Component\Migration\MailMigration;

/**
 * @internal
 */
class Migration1790675446RemoveShipmentAndReturnMail extends MailMigration
{
    public function getCreationTimestamp(): int
    {
        return 1790675446;
    }

    public function update(Connection $connection): void
    {
        $mailTemplateId = $this->getMailTemplateTypeId($connection, 'postnl_activate_shipment_and_return_label_mail');

        if(is_null($mailTemplateId))
        {
            return;
        }

        try {
            $connection->delete('mail_template_type', ['id' => $mailTemplateId]);
        }
        catch(\Exception)
        {
        }
    }
}

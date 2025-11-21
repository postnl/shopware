<?php

declare(strict_types=1);

namespace Postnl\Sdk\Service\ShipmentDelivery;

use LogicException;
use Postnl\Sdk\Enums\Version;
use Postnl\Sdk\Service\ShipmentDelivery\V4\ShipmentDeliveryV4;
use Postnl\Sdk\Transport\HttpTransport;

class ShipmentDeliveryFactory
{
    public static function create(Version $version, HttpTransport $client): ShipmentDeliveryInterface
    {
        return match ($version) {
            Version::V4 => new ShipmentDeliveryV4($client),
            default => throw new LogicException(sprintf('API version ["%s"] is not supported.', $version->value)),
        };
    }
}

<?php

declare(strict_types=1);

namespace Postnl\Sdk\Service\ReturnShipment;

use LogicException;
use Postnl\Sdk\Enums\Version;
use Postnl\Sdk\Service\ReturnShipment\V4\ReturnShipmentV4;
use Postnl\Sdk\Transport\HttpTransport;

class ReturnShipmentFactory
{
    public static function create(Version $version, HttpTransport $client): ReturnShipmentInterface
    {
        return match ($version) {
            Version::V4 => new ReturnShipmentV4($client),
            default => throw new LogicException(sprintf('API version ["%s"] is not supported.', $version->value)),
        };
    }
}

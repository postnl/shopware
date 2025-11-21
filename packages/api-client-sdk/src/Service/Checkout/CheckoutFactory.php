<?php

declare(strict_types=1);

namespace Postnl\Sdk\Service\Checkout;

use LogicException;
use Postnl\Sdk\Enums\Version;
use Postnl\Sdk\Service\Checkout\V1\CheckoutV1;
use Postnl\Sdk\Transport\HttpTransport;

final class CheckoutFactory
{
    public static function create(Version $version, HttpTransport $client): CheckoutInterface
    {
        return match ($version) {
            Version::V1 => new CheckoutV1($client),
            default => throw new LogicException(sprintf('API version ["%s"] is not supported.', $version->value)),
        };
    }
}

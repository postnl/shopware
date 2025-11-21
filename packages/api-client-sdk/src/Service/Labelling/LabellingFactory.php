<?php

namespace Postnl\Sdk\Service\Labelling;

use LogicException;
use Postnl\Sdk\Enums\Version;
use Postnl\Sdk\Service\Labelling\V4\LabellingV4;
use Postnl\Sdk\Transport\HttpTransport;

class LabellingFactory
{
    public static function create(Version $version, HttpTransport $client): LabellingV4
    {
        return match ($version) {
            Version::V4 => new LabellingV4($client),
            default => throw new LogicException(sprintf('API version ["%s"] is not supported.', $version->value)),
        };
    }
}

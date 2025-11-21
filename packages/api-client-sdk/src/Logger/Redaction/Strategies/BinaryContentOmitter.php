<?php

namespace Postnl\Sdk\Logger\Redaction\Strategies;

use Postnl\Sdk\Logger\Redaction\ParameterRedactorInterface;

class BinaryContentOmitter implements ParameterRedactorInterface
{
    public const MASK_VALUE = '[CONTENT OMITTED]';

    public function redactParam(string $value, string $maskValue = self::MASK_VALUE): string
    {
        return $maskValue;
    }
}

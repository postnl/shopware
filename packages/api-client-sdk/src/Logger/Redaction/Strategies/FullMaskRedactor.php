<?php

namespace Postnl\Sdk\Logger\Redaction\Strategies;

use Postnl\Sdk\Logger\Redaction\ParameterRedactorInterface;

class FullMaskRedactor implements ParameterRedactorInterface
{
    public const MASK_VALUE = "***REDACTED***";

    public function redactParam(string $value, string $maskValue = self::MASK_VALUE): string
    {
        return $maskValue;
    }
}

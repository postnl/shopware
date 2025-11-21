<?php

namespace Postnl\Sdk\Logger\Redaction;

interface ParameterRedactorInterface
{
    public const MASK_VALUE = "***";

    public function redactParam(string $value, string $maskValue = self::MASK_VALUE): string;
}

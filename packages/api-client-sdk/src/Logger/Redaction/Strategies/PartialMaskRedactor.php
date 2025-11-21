<?php

namespace Postnl\Sdk\Logger\Redaction\Strategies;

use Postnl\Sdk\Logger\Redaction\ParameterRedactorInterface;

class PartialMaskRedactor implements ParameterRedactorInterface
{
    public const MASK_VALUE = '***';

    private int $visibleStart;
    private int $visibleEnd;
    private string $maskCharacter;

    public function __construct(
        int $visibleStart = 4,
        int $visibleEnd = 4,
        string $maskCharacter = '*'
    ) {
        $this->visibleStart = $visibleStart;
        $this->visibleEnd = $visibleEnd;
        $this->maskCharacter = $maskCharacter;
    }

    public function redactParam(string $value, string $maskValue = self::MASK_VALUE): string
    {
        $length = mb_strlen($value);
        $minLength = $this->visibleStart + $this->visibleEnd;

        if ($length <= $minLength) {
            return $maskValue;
        }

        $start = mb_substr($value, 0, $this->visibleStart);
        $end = mb_substr($value, -$this->visibleEnd);
        $hiddenLength = $length - $minLength;

        return $start . str_repeat($this->maskCharacter, $hiddenLength) . $end;
    }
}

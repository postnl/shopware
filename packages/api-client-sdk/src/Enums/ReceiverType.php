<?php

declare(strict_types=1);

namespace Postnl\Sdk\Enums;

enum ReceiverType: string
{
    case Consumer = 'consumer';
    case Business = 'business';

    public static function getDefault(): self
    {
        return self::Consumer;
    }

    /**
     * Get from string with default fallback
     */
    public static function fromStringOrDefault(string $value): self
    {
        return self::tryFrom($value) ?? self::getDefault();
    }

    /**
     * Validate if the given value is a valid type.
     *
     * @param string $value
     * @return bool
     */
    public static function isValid(string $value): bool
    {
        return in_array($value, array_column(self::cases(), 'value'), true);
    }
}

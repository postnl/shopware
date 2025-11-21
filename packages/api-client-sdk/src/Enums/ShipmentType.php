<?php

declare(strict_types=1);

namespace Postnl\Sdk\Enums;

enum ShipmentType: string
{
    case Parcel    = 'parcel';
    case LetterBox = 'letterbox';
    case Pallet    = 'pallet';
    case Packet    = 'packet';

    public static function getDefault(): self
    {
        return self::Parcel;
    }

    /**
     * Get from string with default fallback
     */
    public static function fromStringOrDefault(string $value): self
    {
        return self::tryFrom($value) ?? self::getDefault();
    }
}

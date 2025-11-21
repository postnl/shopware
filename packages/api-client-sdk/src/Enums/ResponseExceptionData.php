<?php

declare(strict_types=1);

namespace Postnl\Sdk\Enums;

use Postnl\Sdk\Exception\Data\BadRequestValidationFaultData;
use Postnl\Sdk\Exception\Data\BadRequestWithDescriptionData;
use Postnl\Sdk\Exception\Data\DefaultResponseExceptionData;
use Postnl\Sdk\Exception\Data\FaultStringResponseExceptionData;

enum ResponseExceptionData: string
{
    case DEFAULT                 = DefaultResponseExceptionData::class;
    case FAULT_STRING            = FaultStringResponseExceptionData::class;
    case BAD_REQUEST_DESCRIPTION = BadRequestWithDescriptionData::class;
    case BAD_REQUEST_VALIDATION  = BadRequestValidationFaultData::class;

    /**
     * @return array<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::DEFAULT                 => 'Default response exception',
            self::FAULT_STRING            => 'Fault string response exception',
            self::BAD_REQUEST_DESCRIPTION => 'Bad request with description',
            self::BAD_REQUEST_VALIDATION  => 'Bad request validation fault',
        };
    }
}

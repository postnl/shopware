<?php

declare(strict_types=1);

namespace Postnl\Sdk\Enums;

enum Environment: string
{
    case PRODUCTION = 'production';
    case SANDBOX    = 'sandbox';
}

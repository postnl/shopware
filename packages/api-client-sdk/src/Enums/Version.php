<?php

declare(strict_types=1);

namespace Postnl\Sdk\Enums;

/**
 * Mirrors PostNL API versioning
 */
enum Version: int
{
    case V1 = 1;
    case V4 = 4;
}

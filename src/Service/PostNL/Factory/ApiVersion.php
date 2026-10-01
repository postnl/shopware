<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Factory;

enum ApiVersion: string
{
    case V2 = 'v2';
    case V4 = 'v4';
}

<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response;

use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Collection;

/**
 * @extends Collection<PickupLocationDTO>
 */
class PickupLocationCollection extends Collection
{
    protected function getExpectedClass(): ?string
    {
        return PickupLocationDTO::class;
    }
}
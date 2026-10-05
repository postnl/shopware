<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response;

use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Collection;

/**
 * @extends Collection<PostalCodeResultDTO>
 */
class PostalCodeResultCollection extends Collection
{
    protected function getExpectedClass(): ?string
    {
        return PostalCodeResultDTO::class;
    }
}
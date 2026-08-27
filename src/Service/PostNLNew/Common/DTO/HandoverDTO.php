<?php
declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\Common\DTO;

use DateTimeInterface;

class HandoverDTO
{
    public function __construct(
        protected DateTimeInterface $handoverDate,
        protected DateTimeInterface $deliveryDate
    )
    {
    }
}
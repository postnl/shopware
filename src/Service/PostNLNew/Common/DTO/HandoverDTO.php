<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\Common\DTO;

class HandoverDTO
{
    public function __construct(
        protected \DateTimeInterface $handoverDate,
        protected \DateTimeInterface $deliveryDate
    ) {}

    public function getHandoverDate(): \DateTimeInterface
    {
        return $this->handoverDate;
    }

    public function setHandoverDate(\DateTimeInterface $handoverDate): void
    {
        $this->handoverDate = $handoverDate;
    }

    public function getDeliveryDate(): \DateTimeInterface
    {
        return $this->deliveryDate;
    }

    public function setDeliveryDate(\DateTimeInterface $deliveryDate): void
    {
        $this->deliveryDate = $deliveryDate;
    }
}
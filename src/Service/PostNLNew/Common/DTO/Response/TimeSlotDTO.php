<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\Common\DTO\Response;

use PostNL\Shopware6\Service\PostNLNew\Common\Enum\DeliveryWindow;

class TimeSlotDTO
{
    public function __construct(
        protected \DateTime|\DateTimeImmutable $from,
        protected \DateTime|\DateTimeImmutable $until,
        protected bool $isAvailable,
        protected string $unavailableReason,
        protected DeliveryWindow $deliveryWindow,
        protected SustainabilityDTO $sustainability,
    ) {}

    public function getFrom(): \DateTimeImmutable|\DateTime
    {
        return $this->from;
    }

    public function getUntil(): \DateTimeImmutable|\DateTime
    {
        return $this->until;
    }

    public function isAvailable(): bool
    {
        return $this->isAvailable;
    }

    public function getUnavailableReason(): string
    {
        return $this->unavailableReason;
    }

    public function getDeliveryWindow(): DeliveryWindow
    {
        return $this->deliveryWindow;
    }

    public function getSustainability(): SustainabilityDTO
    {
        return $this->sustainability;
    }
}
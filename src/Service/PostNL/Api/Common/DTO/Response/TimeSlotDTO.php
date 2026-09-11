<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response;

use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\DataTransferObject;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\DeliveryWindow;

class TimeSlotDTO extends DataTransferObject
{
    protected string $key;

    public function __construct(
        protected \DateTimeInterface $from,
        protected ?\DateTimeInterface $until = null,
        protected DeliveryWindow $deliveryWindow,
        protected bool $isAvailable = false,
        protected ?string $unavailableReason = null,
        protected ?SustainabilityDTO $sustainability = null,
    ) {
        $this->key = md5(json_encode([
            $this->from->format('Y-m-d H:i:s'),
            $this->until?->format('Y-m-d H:i:s'),
            $this->deliveryWindow->value,
        ]));
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function getFrom(): \DateTimeInterface|null
    {
        return $this->from;
    }

    public function getUntil(): \DateTimeInterface|null
    {
        return $this->until;
    }

    public function isAvailable(): bool
    {
        return $this->isAvailable;
    }

    public function getUnavailableReason(): ?string
    {
        return $this->unavailableReason;
    }

    public function getDeliveryWindow(): DeliveryWindow
    {
        return $this->deliveryWindow;
    }

    public function getSustainability(): ?SustainabilityDTO
    {
        return $this->sustainability;
    }

}
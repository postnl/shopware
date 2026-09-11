<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request;

use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\DataTransferObject;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\DeliveryWindow;

class ShipmentDateDTO extends DataTransferObject
{
    protected \DateTime|\DateTimeImmutable $now;
    protected \DateTime|\DateTimeImmutable $cutoff;
    protected bool                         $isPastCutoffTime = false;

    /**
     * @param string           $cutoffTime          Timestring in the format HH:MM:SS
     * @param int[]            $handoverDays        Days should follow ISO 8601 numeric representation of the day of the week
     * @param int              $handoverDelayInDays The number of handover days the merchant needs to hand over the package to PostNL. 0 means it will be handed over on the same day the order was placed.
     * @param DeliveryWindow[] $deliveryWindows
     */
    public function __construct(
        protected string                            $cutoffTime,
        protected array                             $handoverDays,
        protected int                               $handoverDelayInDays = 0,
        protected array                             $deliveryWindows = [DeliveryWindow::DayTime],
        protected \DateTime|\DateTimeImmutable|null $handoverDate = null,
        protected \DateTime|\DateTimeImmutable|null $deliveryDate = null
    )
    {
        $this->now = new \DateTimeImmutable("now", new \DateTimeZone("Europe/Amsterdam"));
        $this->cutoff = new \DateTimeImmutable($cutoffTime, new \DateTimeZone('Europe/Amsterdam'));
        $this->isPastCutoffTime = $this->now > $this->cutoff;
    }

    public function getCutoffTime(): string
    {
        return $this->cutoffTime;
    }

    /**
     * @return int[]
     */
    public function getHandoverDays(): array
    {
        return $this->handoverDays;
    }

    public function getHandoverDelayInDays(): int
    {
        return $this->handoverDelayInDays;
    }

    /**
     * @return DeliveryWindow[]
     */
    public function getDeliveryWindows(): array
    {
        return $this->deliveryWindows;
    }

    public function getNow(): \DateTime|\DateTimeImmutable
    {
        return $this->now;
    }

    public function getCutoff(): \DateTime|\DateTimeImmutable
    {
        return $this->cutoff;
    }

    public function isPastCutoffTime(): bool
    {
        return $this->isPastCutoffTime;
    }

    public function getHandoverDate(): \DateTime|\DateTimeImmutable|null
    {
        return $this->handoverDate;
    }

    public function setHandoverDate(\DateTime|\DateTimeImmutable|null $handoverDate): void
    {
        $this->handoverDate = $handoverDate;
    }

    public function getDeliveryDate(): \DateTime|\DateTimeImmutable|null
    {
        return $this->deliveryDate;
    }

    public function setDeliveryDate(\DateTime|\DateTimeImmutable|null $deliveryDate): void
    {
        $this->deliveryDate = $deliveryDate;
    }
}
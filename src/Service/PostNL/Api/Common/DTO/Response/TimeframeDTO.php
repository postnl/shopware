<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response;

use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\DataTransferObject;

class TimeframeDTO extends DataTransferObject
{
    /**
     * @param \DateTimeInterface $date
     * @param TimeSlotDTO[]      $timeSlots
     */
    public function __construct(
        protected \DateTimeInterface $date,
        protected array              $timeSlots = [],
    ) {}

    public function getDate(): \DateTimeInterface
    {
        return $this->date;
    }

    public function getTimeSlots(): array
    {
        return $this->timeSlots;
    }

    public function addTimeslot(TimeSlotDTO $timeSlot)
    {
        $this->timeSlots[] = $timeSlot;
    }

    public function getAvailableSlots(): array
    {
        return array_filter($this->timeSlots, fn(TimeSlotDTO $timeSlot) => $timeSlot->isAvailable());
    }

    public function hasAvailableSlots(): bool
    {
        return array_any($this->timeSlots, fn(TimeSlotDTO $timeSlot) => $timeSlot->isAvailable());
    }
}
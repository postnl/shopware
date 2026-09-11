<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response;

use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\DataTransferObject;

class TimeframeDTO extends DataTransferObject
{
    public function __construct(
        protected \DateTimeInterface $date,
        protected TimeSlotCollection $timeSlots = new TimeSlotCollection(),
    ) {}

    public function getDate(): \DateTimeInterface
    {
        return $this->date;
    }

    public function getTimeSlots(): TimeSlotCollection
    {
        return $this->timeSlots;
    }

    public function addTimeslot(TimeSlotDTO $timeSlot)
    {
        $this->timeSlots->add($timeSlot);
    }

    public function getAvailableSlots(): TimeSlotCollection
    {
        return $this->timeSlots->filterAvailable();
    }

    public function hasAvailableSlots(): bool
    {
        return $this->timeSlots->any(fn(TimeSlotDTO $timeSlot) => $timeSlot->isAvailable());
    }

    public function sortTimeSlots(): static
    {
        $this->timeSlots->sortByDate();
        return $this;
    }
}
<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\Common\DTO\Response;

class TimeframeDTO
{
    /**
     * @param \DateTime|\DateTimeImmutable $date
     * @param TimeSlotDTO[]                $timeSlots
     */
    public function __construct(
        protected \DateTime|\DateTimeImmutable $date,
        protected array                        $timeSlots,
    ) {}

    public function getDate(): \DateTimeImmutable|\DateTime
    {
        return $this->date;
    }

    public function getTimeSlots(): array
    {
        return $this->timeSlots;
    }
}
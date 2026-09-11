<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response;

use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Collection;

/**
 * @extends Collection<TimeSlotDTO>
 */
class TimeSlotCollection extends Collection
{
    /**
     * @param iterable<TimeSlotDTO> $items
     */
    public function __construct(iterable $items = [])
    {
        foreach ($items as $item) {
            $this->add($item);
        }

        parent::__construct();
    }

    public function add($item): void
    {
        parent::set($item->getFrom()->format('Y-m-d H:is'), $item);
    }

    public function sortByDate(): void
    {
        $this->sort(fn(TimeSlotDTO $a, TimeSlotDTO $b): int => $a->getFrom()->getTimestamp() <=> $b->getFrom()->getTimestamp());
    }

    public function filterAvailable(): static
    {
        return $this->filter(fn(TimeSlotDTO $timeSlot): bool => $timeSlot->isAvailable());
    }

    protected function getExpectedClass(): ?string
    {
        return TimeSlotDTO::class;
    }
}
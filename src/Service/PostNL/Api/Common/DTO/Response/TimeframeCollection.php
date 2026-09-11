<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response;

use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Collection;

/**
 * @extends Collection<TimeframeDTO>
 */
class TimeframeCollection extends Collection
{
    /**
     * @param iterable<TimeframeDTO> $items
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
        parent::set($item->getDate()->format('Y-m-d'), $item);
    }

    public function sortByDate(): void
    {
        $this->items = $this->map(fn(TimeframeDTO $timeframe): TimeframeDTO => $timeframe->sortTimeSlots());
        $this->sort(fn(TimeframeDTO $a, TimeframeDTO $b): int => $a->getDate()->getTimestamp() <=> $b->getDate()->getTimestamp());
    }

    public function filterAvailable(): static
    {
        return $this->createNew(
            $this->filter(fn(TimeframeDTO $timeframe): bool => $timeframe->hasAvailableSlots())
            ->map(fn(TimeframeDTO $timeframe): TimeframeDTO => new TimeframeDTO($timeframe->getDate(), $timeframe->getAvailableSlots()))
        );
    }

    protected function getExpectedClass(): ?string
    {
        return TimeframeDTO::class;
    }
}
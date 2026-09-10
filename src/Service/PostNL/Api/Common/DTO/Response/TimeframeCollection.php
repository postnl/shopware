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
     * @param iterable<TimeframeDTO> $elements
     */
    public function __construct(iterable $elements = [])
    {
        foreach ($elements as $element) {
            $this->add($element);
        }

        parent::__construct();
    }

    public function add($element): void
    {
        parent::set($element->getDate()->format('Y-m-d'), $element);
    }

    public function sortByDate(): void
    {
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
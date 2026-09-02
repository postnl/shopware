<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\V4\Service;

use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentDateDTO;
use Psr\Log\LoggerInterface;

class ShipmentDateService
{
    public function __construct(
        protected LoggerInterface $logger,
    ) {}

    public function hydrateShipmentDates(
        ShipmentDateDTO $shipmentDateDTO,
    ): void
    {
        $this->hydrateHandoverDate($shipmentDateDTO);

        if (!$shipmentDateDTO->getDeliveryDate() instanceof \DateTimeInterface) {
            $this->hydrateDeliveryDate($shipmentDateDTO);
        }
    }

    public function hydrateDeliveryDate(ShipmentDateDTO $shipmentDateDTO): void
    {
        $handoverDate = $shipmentDateDTO->getHandoverDate() ?? $this->calculateHandoverDateBasedOnNow($shipmentDateDTO);
        $shipmentDateDTO->setDeliveryDate($handoverDate?->modify('+1 day'));
    }

    public function hydrateHandoverDate(ShipmentDateDTO $shipmentDateDTO): void
    {
        $shipmentDateDTO->setHandoverDate(match($shipmentDateDTO->getDeliveryDate() instanceof \DateTimeInterface) {
            true => $this->calculateHandoverDateBasedOnDeliveryDate($shipmentDateDTO),
            false => $this->calculateHandoverDateBasedOnNow($shipmentDateDTO),
        });
    }

    protected function calculateHandoverDateBasedOnDeliveryDate(ShipmentDateDTO $shipmentDateDTO): \DateTime|\DateTimeImmutable|null
    {
        return $shipmentDateDTO->getDeliveryDate()?->modify('-1 day')->setTime(0, 0, 0);
    }

    protected function calculateHandoverDateBasedOnNow(ShipmentDateDTO $shipmentDateDTO): \DateTime|\DateTimeImmutable|null
    {
        $handoverDelay = $shipmentDateDTO->getHandoverDelayInDays() - 1;
        $handoverDays = $shipmentDateDTO->getHandoverDays();

        // Increase delay by 1 day if we're already past the cutoff time today.
        if ($handoverDelay === 0 && $shipmentDateDTO->isPastCutoffTime()) {
            $handoverDelay += 1;
        }

        $availableDates = array_map(
            fn(int $i) => $shipmentDateDTO->getNow()->modify("+{$i} day")->setTime(0, 0, 0),
            range($handoverDelay, $handoverDelay + 7) // Ensure we select dates after the delay
        );
        $availableDates = array_filter(
            $availableDates,
            fn(\DateTimeInterface $date) => in_array($date->format('N'), $handoverDays)
        ); // Filter out days matching our selected handover days.
        $availableDates = array_values($availableDates); // Re-index the array

        return $availableDates[0]; // Grab the first possible one
    }
}
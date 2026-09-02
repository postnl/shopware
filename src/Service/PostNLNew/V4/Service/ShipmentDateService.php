<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\V4\Service;

use PostNL\Shopware6\Service\PostNLNew\Common\DTO\Request\ShipmentDateDTO;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

class ShipmentDateService
{
    public function __construct(
        protected LoggerInterface $logger = new NullLogger(),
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
        $delay = $shipmentDateDTO->getHandoverDelayInDays();

        /*
         * Reconstructed from the v2 API output (see the generated "v2 dates.json").
         *
         * PostNL delivers the parcel the day after it has been handed over. Therefore the possible
         * delivery days are derived from the configured handover days: every handover day "w" results
         * in a delivery on the next day (w + 1). A handover on Saturday would result in a Sunday
         * delivery, which PostNL does not do, so that day is dropped. Monday is always a possible
         * delivery day.
         *
         * ISO 8601 weekday numbers are used (Monday = 1 ... Sunday = 7).
         */
        $deliveryWeekdays = [1 => true]; // PostNL always delivers on Monday.
        foreach ($shipmentDateDTO->getHandoverDays() as $handoverDay) {
            $deliveryWeekday = ($handoverDay % 7) + 1;
            if ($deliveryWeekday !== 7) { // Never a Sunday delivery.
                $deliveryWeekdays[$deliveryWeekday] = true;
            }
        }

        /*
         * The delivery date is at least the next day. When the order is placed after the cut-off time
         * it can no longer be handed over the same day, so the earliest delivery shifts one day further.
         * PostNL only returns delivery dates within two weeks of "now".
         */
        $startOffset = $shipmentDateDTO->isPastCutoffTime() ? 2 : 1;
        $maxOffset   = 14;

        $now = \DateTimeImmutable::createFromInterface($shipmentDateDTO->getNow())->setTime(0, 0, 0);

        /*
         * Build the ordered list of handover dates (the day before each possible delivery date).
         * A Monday delivery bridges the weekend and therefore covers two consecutive handover-delay
         * steps, whereas every other delivery day covers a single step.
         */
        $handoverDates = [];
        for ($offset = $startOffset; $offset <= $maxOffset; $offset++) {
            $deliveryDate = $now->modify(sprintf('+%d day', $offset));
            $weekday = (int)$deliveryDate->format('N');

            if (!isset($deliveryWeekdays[$weekday])) {
                continue;
            }

            $handoverDate = $deliveryDate->modify('-1 day');
            $steps = $weekday === 1 ? 2 : 1;
            for ($step = 0; $step < $steps; $step++) {
                $handoverDates[] = $handoverDate;
            }
        }

        if ($delay < 0 || $delay >= count($handoverDates)) {
            // The delay pushes the delivery date beyond the two week window.
            return null;
        }

        return $handoverDates[$delay];
    }
}
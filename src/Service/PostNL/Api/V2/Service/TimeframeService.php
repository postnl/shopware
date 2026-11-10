<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\V2\Service;

use Firstred\PostNL\Entity\Request\GetTimeframes;
use Firstred\PostNL\Entity\Response\ResponseTimeframes;
use Firstred\PostNL\Entity\Timeframe;
use Firstred\PostNL\PostNL;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentDateDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\SustainabilityDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\TimeframeCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\TimeframeDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\TimeSlotDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\DeliveryWindow;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

class TimeframeService
{
    public function __construct(
        protected PostNL          $client,
        protected LoggerInterface $logger = new NullLogger(),
    ) {}

    public function getTimeframes(
        ShipmentDateDTO $shipmentDateDTO,
        AddressDTO      $recipientAddressDTO
    ): TimeframeCollection
    {
        $request = $this->buildRequest($shipmentDateDTO, $recipientAddressDTO);
        $response = $this->client->getTimeframes($request);

        return $this->transformResponse($response);
    }

    protected function buildRequest(
        ShipmentDateDTO $shipmentDateDTO,
        AddressDTO      $recipientAddressDTO
    ): GetTimeframes
    {
        $deliveryOptions = array_map(
            fn(DeliveryWindow $deliveryWindow) => match ($deliveryWindow) {
                DeliveryWindow::DayTime => 'Daytime',
                DeliveryWindow::Evening => 'Evening',
                DeliveryWindow::Guaranteed_1000 => 'Morning',
                DeliveryWindow::Guaranteed_1200 => 'Noon',
                DeliveryWindow::Guaranteed_1700 => 'Afternoon',
            },
            $shipmentDateDTO->getDeliveryWindows()
        );

        return new GetTimeframes(
            Timeframes: [
                new Timeframe(
                    $recipientAddressDTO->getCity(),
                    $recipientAddressDTO->getCountryIso(),
                    $shipmentDateDTO->getDeliveryDate(),
                    $shipmentDateDTO->getDeliveryDate()?->modify('+2 week'),
                    null,
                    null,
                    $deliveryOptions,
                    $recipientAddressDTO->getPostalCode(),
                    $recipientAddressDTO->getFullAddress(),
                    in_array(7, $shipmentDateDTO->getHandoverDays()) ? 'true' : 'false',
                    null,
                    null,
                    null,
                    $shipmentDateDTO->getDeliveryDate(),
                ),
            ]
        );
    }

    protected function transformResponse(ResponseTimeframes $response): TimeframeCollection
    {
        $timeframes = new TimeframeCollection();

        foreach ($response->getReasonNoTimeframes() as $reasonNoTimeframe) {
            $timeframe = $timeframes->get($reasonNoTimeframe->getDate()->format('Y-m-d')) ?? new TimeframeDTO($reasonNoTimeframe->getDate());

            foreach ($reasonNoTimeframe->getOptions() as $option) {
                $timeframe->addTimeslot(
                    timeSlot: new TimeSlotDTO(
                        from: $timeframe->getDate(),
                        until: null,
                        deliveryWindow: match ($option) {
                            'Daytime' => DeliveryWindow::DayTime,
                            'Evening' => DeliveryWindow::Evening,
                            'Morning' => DeliveryWindow::Guaranteed_1000,
                            'Noon' => DeliveryWindow::Guaranteed_1200,
                            'Afternoon' => DeliveryWindow::Guaranteed_1700,
                        },
                        isAvailable: false,
                        unavailableReason: $reasonNoTimeframe->getDescription(),
                        sustainability: new SustainabilityDTO(
                            code: $reasonNoTimeframe->getSustainability()?->getCode() ?: '00',
                            description: $reasonNoTimeframe->getSustainability()?->getDescription() ?: 'Not available',
                        ),
                    )
                );
            }

            $timeframes->add($timeframe);
        }

        foreach ($response->getTimeframes() as $availableTimeframe) {
            $timeframe = $timeframes->get($availableTimeframe->getDate()->format('Y-m-d')) ?? new TimeframeDTO($availableTimeframe->getDate());

            foreach ($availableTimeframe->getTimeframes() as $availableTimeSlot) {
                foreach ($availableTimeSlot->getOptions() as $option) {
                    $timeframe->addTimeslot(
                        timeSlot: new TimeSlotDTO(
                            from: new \DateTimeImmutable(
                                sprintf('%s %s', $availableTimeframe->getDate()->format('Y-m-d'), $availableTimeSlot->getFrom()),
                                $availableTimeframe->getDate()->getTimezone()
                            ),
                            until: new \DateTimeImmutable(
                                sprintf('%s %s', $availableTimeframe->getDate()->format('Y-m-d'), $availableTimeSlot->getTo()),
                                $availableTimeframe->getDate()->getTimezone()
                            ),
                            deliveryWindow: match ($option) {
                                'Daytime' => DeliveryWindow::DayTime,
                                'Evening' => DeliveryWindow::Evening,
                                'Morning' => DeliveryWindow::Guaranteed_1000,
                                'Noon' => DeliveryWindow::Guaranteed_1200,
                                'Afternoon' => DeliveryWindow::Guaranteed_1700,
                            },
                            isAvailable: true,
                            unavailableReason: null,
                            sustainability: new SustainabilityDTO(
                                code: $availableTimeSlot->getSustainability()?->getCode() ?: '00',
                                description: $availableTimeSlot->getSustainability()?->getDescription() ?: 'Not available',
                            ),
                        )
                    );
                }
            }

            $timeframes->add($timeframe);
        }

        return $timeframes;
    }
}
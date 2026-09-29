<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\V4\Service;

use Postnl\Sdk\Client\Client;
use Postnl\Sdk\Enums\Payload\Country;
use Postnl\Sdk\Enums\Payload\DeliveryWindowService;
use Postnl\Sdk\Enums\Payload\ShipmentType;
use Postnl\Sdk\RequestData\V4\Address;
use Postnl\Sdk\Service\Timeframes\Request\MultipleServicesTimeframeRequestInterface;
use Postnl\Sdk\Service\Timeframes\Response\MultipleServicesTimeframeResponseInterface;
use Postnl\Sdk\Service\Timeframes\V4\Request\MultipleServicesTimeframeRequest;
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
        protected Client $client,
        protected LoggerInterface $logger = new NullLogger(),
    ) {}

    public function getTimeframes(
        ShipmentDateDTO $shipmentDateDTO,
        AddressDTO      $recipientAddressDTO
    ): TimeframeCollection
    {
        $request = $this->buildRequest($shipmentDateDTO, $recipientAddressDTO);
        $response = $this->client->timeframes()->forMultipleServices($request);

        return $this->transformResponse($response);
    }

    protected function buildRequest(
        ShipmentDateDTO $shipmentDateDTO,
        AddressDTO      $recipientAddressDTO
    ): MultipleServicesTimeframeRequestInterface
    {
        return new MultipleServicesTimeframeRequest(
            handoverDate: $shipmentDateDTO->getHandoverDate(),
            receiverAddress: new Address(
                countryIso: Country::fromValue($recipientAddressDTO->getCountryIso()),
                postalCode: $recipientAddressDTO->getPostalCode(),
                street: $recipientAddressDTO->getFullAddress(),
                city: $recipientAddressDTO->getCity(),
            ),
            services: array_map(
                fn(DeliveryWindow $deliveryWindow) => match ($deliveryWindow) {
                    default => DeliveryWindowService::Daytime,
                    DeliveryWindow::Evening => DeliveryWindowService::Evening,
                    DeliveryWindow::Guaranteed_1000 => DeliveryWindowService::GuaranteedBefore10,
                    DeliveryWindow::Guaranteed_1200 => DeliveryWindowService::GuaranteedBefore12,
                    DeliveryWindow::Guaranteed_1700 => DeliveryWindowService::GuaranteedBefore17,
                },
                $shipmentDateDTO->getDeliveryWindows()
            ),
            shipmentType: ShipmentType::Parcel,
            numberOfDays: 14
        );
    }

    protected function transformResponse(MultipleServicesTimeframeResponseInterface $response): TimeframeCollection
    {
        $timeframes = new TimeframeCollection();

        foreach ($response->timeframes() as $responseTimeframe) {
            $timeframe = $timeframes->get($responseTimeframe->deliveryDate) ?? new TimeframeDTO(
                new \DateTimeImmutable($responseTimeframe->deliveryDate, new \DateTimeZone('Europe/Amsterdam'))
            );

            $service = DeliveryWindowService::fromValue($responseTimeframe->service);

            $timeframe->addTimeslot(
                match ($responseTimeframe->availability) {
                    true => new TimeslotDTO(
                        from: new \DateTimeImmutable(
                            sprintf('%s %s', $responseTimeframe->deliveryDate, $responseTimeframe->timeFrame->from),
                            new \DateTimeZone('Europe/Amsterdam')
                        ),
                        until: new \DateTimeImmutable(
                            sprintf('%s %s', $responseTimeframe->deliveryDate, $responseTimeframe->timeFrame->until),
                            new \DateTimeZone('Europe/Amsterdam')
                        ),
                        deliveryWindow: match ($service) {
                            DeliveryWindowService::Daytime => DeliveryWindow::DayTime,
                            DeliveryWindowService::Evening => DeliveryWindow::Evening,
                            DeliveryWindowService::GuaranteedBefore10 => DeliveryWindow::Guaranteed_1000,
                            DeliveryWindowService::GuaranteedBefore12 => DeliveryWindow::Guaranteed_1200,
                            DeliveryWindowService::GuaranteedBefore17 => DeliveryWindow::Guaranteed_1700,
                        },
                        isAvailable: true,
                        unavailableReason: null,
                        sustainability: new SustainabilityDTO(
                            code: $responseTimeframe->sustainability->code,
                            description: $responseTimeframe->sustainability->description,
                        ),
                    ),
                    default => new TimeslotDTO(
                        from: $timeframe->getDate(),
                        until: null,
                        deliveryWindow: match ($service) {
                            DeliveryWindowService::Daytime => DeliveryWindow::DayTime,
                            DeliveryWindowService::Evening => DeliveryWindow::Evening,
                            DeliveryWindowService::GuaranteedBefore10 => DeliveryWindow::Guaranteed_1000,
                            DeliveryWindowService::GuaranteedBefore12 => DeliveryWindow::Guaranteed_1200,
                            DeliveryWindowService::GuaranteedBefore17 => DeliveryWindow::Guaranteed_1700,
                        },
                        isAvailable: false,
                        unavailableReason: $responseTimeframe->reason,
                        sustainability: match (!is_null($responseTimeframe->sustainability)) {
                            true => new SustainabilityDTO(
                                code: $responseTimeframe->sustainability->code,
                                description: $responseTimeframe->sustainability->description,
                            ),
                            default => new SustainabilityDTO(
                                code: '00',
                                description: 'Not available'
                            ),
                        },
                    ),
                }
            );

            $timeframes->add($timeframe);
        }

        return $timeframes;
    }
}
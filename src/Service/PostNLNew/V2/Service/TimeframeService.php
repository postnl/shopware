<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\V2\Service;

use Firstred\PostNL\Entity\Request\GetTimeframes;
use Firstred\PostNL\Entity\Timeframe;
use Firstred\PostNL\PostNL;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\Request\ShipmentDateDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\DeliveryWindow;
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
    ): array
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

        $request = new GetTimeframes(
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

        $response = $this->client->getTimeframes($request);

        dd($response);
    }
}
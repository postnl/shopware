<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\V4\Service;

use Postnl\Sdk\Client\Client;
use Postnl\Sdk\Enums\Payload\Country;
use Postnl\Sdk\Enums\Payload\DeliveryWindowService;
use Postnl\Sdk\Enums\Payload\ShipmentType;
use Postnl\Sdk\Exception\PostnlExceptionInterface;
use Postnl\Sdk\RequestData\V4\Address;
use Postnl\Sdk\Service\Timeframes\V4\Request\MultipleServicesTimeframeRequest;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\Request\ShipmentDateDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\DeliveryWindow;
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
        AddressDTO $recipientAddressDTO
    ): void
    {
        $request = new MultipleServicesTimeframeRequest(
            handoverDate: $shipmentDateDTO->getHandoverDate(),
            receiverAddress: new Address(
                countryIso: Country::fromValue($recipientAddressDTO->getCountryIso()),
                postalCode: $recipientAddressDTO->getPostalCode(),
                companyName: $recipientAddressDTO->getCompanyName(),
                departmentName: $recipientAddressDTO->getDepartmentName(),
                city: $recipientAddressDTO->getCity(),
//                addressLine: $recipientAddressDTO->getFullAddress(),
            ),
            services: array_map(
                fn (DeliveryWindow $deliveryWindow) => match($deliveryWindow) {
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

        try {
            $response = $this->client->timeframes()->forMultipleServices($request);
            $timeframes = $response->timeframes();
            $available = $timeframes->filterAvailable();
        }
        catch (\Throwable $e) {
            dd($e);
        }

        dd($timeframes);
    }
}
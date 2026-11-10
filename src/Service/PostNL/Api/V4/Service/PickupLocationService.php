<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\V4\Service;

use Postnl\Sdk\Client\Client;
use Postnl\Sdk\Enums\Payload\Country;
use Postnl\Sdk\Enums\Payload\PickUpLocationType as PostnlPickUpLocationType;
use Postnl\Sdk\Exception\PostnlExceptionInterface;
use Postnl\Sdk\RequestData\V4\Address;
use Postnl\Sdk\Service\PickupLocations\Request\PickUpNearAddressRequestInterface;
use Postnl\Sdk\Service\PickupLocations\Response\PickUpLocationsResponseInterface;
use Postnl\Sdk\Service\PickupLocations\V4\Request\PickUpNearAddressRequest;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentDateDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\PickupLocationCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\PickupLocationDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\SustainabilityDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\PickupLocationType;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

class PickupLocationService
{
    public function __construct(
        protected Client          $client,
        protected LoggerInterface $logger = new NullLogger(),
    ) {}

    public function getPickupLocations(
        AddressDTO $recipientAddressDTO,
        ShipmentDateDTO $shipmentDateDTO,
    ): PickupLocationCollection
    {
        $request = $this->buildRequest($recipientAddressDTO, $shipmentDateDTO);

        try {
            $response = $this->client->pickupLocations()->nearAddress($request);
            return $this->transformResponse($response);
        }
        catch (PostnlExceptionInterface $e) {
            return new PickupLocationCollection();
        }
    }

    public function buildRequest(
        AddressDTO $recipientAddressDTO,
        ShipmentDateDTO $shipmentDateDTO,
    ): PickUpNearAddressRequestInterface
    {
        return new PickUpNearAddressRequest(
            receiverAddress: new Address(
                countryIso: Country::fromValue($recipientAddressDTO->getCountryIso()),
                postalCode: $recipientAddressDTO->getPostalCode(),
            ),
            locationTypes: [
                PostnlPickUpLocationType::Retail,
                PostnlPickUpLocationType::ParcelLocker
            ],
            pickupDate: $shipmentDateDTO->getDeliveryDate()->format('Y-m-d'),
        );
    }

    protected function transformResponse(
        PickUpLocationsResponseInterface $response,
    ): PickupLocationCollection
    {
        $locations = new PickupLocationCollection();

        foreach ($response->locations() as $pickupLocation) {
            $location = new PickupLocationDTO(
                id: $pickupLocation->pickupLocationId,
                name: $pickupLocation->name ?? '',
                locationType: match ($pickupLocation->locationType) {
                    PostnlPickUpLocationType::ParcelLocker->value => PickupLocationType::ParcelLocker,
                    default => PickupLocationType::Retail,
                },
                address: new AddressDTO(
                    countryIso: $pickupLocation->address->countryIso->value,
                    postalCode: $pickupLocation->address->postalCode,
                    street: $pickupLocation->address->street,
                    houseNumber: $pickupLocation->address->houseNumber,
                    houseNumberAddition: match ($pickupLocation->locationType) {
                        PostnlPickUpLocationType::ParcelLocker->value => null,
                        default => $pickupLocation->address->houseNumberAddition,
                    },
                    city: $pickupLocation->address->city,
                    companyName: $pickupLocation->address->companyName,
                    departmentName: $pickupLocation->address->departmentName,
                ),
                distance: $pickupLocation->distance,
                latitude: $pickupLocation->coordinates->latitude,
                longitude: $pickupLocation->coordinates->longitude,
                sustainability: new SustainabilityDTO(
                    code: $pickupLocation->sustainability?->code ?: '00',
                    description: $pickupLocation->sustainability?->description ?: 'Not available',
                )
            );

            $locations->add($location);
        }

        return $locations;
    }
}
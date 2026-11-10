<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\V2\Service;

use Firstred\PostNL\Entity\Location;
use Firstred\PostNL\Entity\Request\GetNearestLocations;
use Firstred\PostNL\Entity\Response\GetNearestLocationsResponse;
use Firstred\PostNL\PostNL;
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
        protected PostNL          $client,
        protected LoggerInterface $logger = new NullLogger(),
    ) {}

    public function getPickupLocations(
        AddressDTO $recipientAddressDTO,
        ShipmentDateDTO $shipmentDateDTO,
    ): PickupLocationCollection
    {
        $request = $this->buildRequest($recipientAddressDTO, $shipmentDateDTO);
        $response = $this->client->getNearestLocations($request);

        return $this->transformResponse($response);
    }

    public function buildRequest(
        AddressDTO $recipientAddressDTO,
        ShipmentDateDTO $shipmentDateDTO,
    ): GetNearestLocations
    {
        return new GetNearestLocations(
            Countrycode: $recipientAddressDTO->getCountryIso(),
            Location: new Location(
                Postalcode: $recipientAddressDTO->getPostalCode(),
                DeliveryDate: $shipmentDateDTO->getDeliveryDate(),
            )
        );
    }

    protected function transformResponse(
        GetNearestLocationsResponse $response,
    ): PickupLocationCollection
    {
        $locations = new PickupLocationCollection();

        foreach ($response->getGetLocationsResult()->getResponseLocation() as $pickupLocation) {
            $location = new PickupLocationDTO(
                id: $pickupLocation->getLocationCode(),
                name: $pickupLocation->getName() ?? '',
                locationType: $pickupLocation->getAddress()->getHouseNrExt() === 'PBA'
                    ? PickupLocationType::ParcelLocker
                    : PickupLocationType::Retail,
                address: new AddressDTO(
                    countryIso: $pickupLocation->getAddress()->getCountrycode(),
                    postalCode: $pickupLocation->getAddress()->getZipcode(),
                    street: $pickupLocation->getAddress()->getStreet(),
                    houseNumber: $pickupLocation->getAddress()->getHouseNr(),
                    houseNumberAddition: $pickupLocation->getAddress()->getHouseNrExt() === 'PBA'
                        ? null
                        : $pickupLocation->getAddress()->getHouseNrExt(),
                    city: $pickupLocation->getAddress()->getCity(),
                    companyName: $pickupLocation->getAddress()->getCompanyName(),
                    departmentName: $pickupLocation->getAddress()->getDepartment(),
                ),
                distance: intval($pickupLocation->getDistance()),
                latitude: floatval($pickupLocation->getLatitude()),
                longitude: floatval($pickupLocation->getLongitude()),
                sustainability: new SustainabilityDTO(
                    code: $pickupLocation->getSustainability()?->getCode() ?: '00',
                    description: $pickupLocation->getSustainability()?->getDescription() ?: 'Not available',
                )
            );

            $locations->add($location);
        }

        return $locations;
    }
}
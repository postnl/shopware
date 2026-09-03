<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\V4\Service;

use Postnl\Sdk\Client\Client;
use Postnl\Sdk\Enums\Payload\Country;
use Postnl\Sdk\Enums\Payload\PickUpLocationType;
use Postnl\Sdk\RequestData\V4\Address;
use Postnl\Sdk\Service\PickupLocations\Request\PickUpNearAddressRequestInterface;
use Postnl\Sdk\Service\PickupLocations\Response\Location\PickupLocation;
use Postnl\Sdk\Service\PickupLocations\Response\PickUpLocationsResponseInterface;
use Postnl\Sdk\Service\PickupLocations\V4\Request\PickUpNearAddressRequest;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\Response\PickupLocationCollection;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

class PickupLocationService
{
    public function __construct(
        protected Client $client,
        protected LoggerInterface $logger = new NullLogger(),
    ) {}

    public function getPickupLocations(
        AddressDTO $recipientAddressDTO,
    ): PickupLocationCollection
    {
        $request = $this->buildRequest($recipientAddressDTO);
        $response = $this->client->pickupLocations()->nearAddress($request);

        return $this->transformResponse($response);
    }

    public function buildRequest(
        AddressDTO $recipientAddressDTO,
    ): PickUpNearAddressRequestInterface
    {
        return new PickUpNearAddressRequest(
            numberOfLocations: 10,
            receiverAddress: new Address(
                countryIso: Country::fromValue($recipientAddressDTO->getCountryIso()),
                postalCode: $recipientAddressDTO->getPostalCode(),
            ),
            locationType: PickUpLocationType::ParcelLocker,
            pickupDate: (new \DateTimeImmutable())->format('Y-m-d'),
        );
    }

    protected function transformResponse(
        PickUpLocationsResponseInterface $response,
    ): PickupLocationCollection
    {
        dd(array_map(
            fn(PickupLocation $location) => sprintf(
                "%s %s %s%s %s %s",
                $location->name,
                $location->address->street,
                $location->address->houseNumber,
                $location->address->houseNumberAddition,
                $location->address->postalCode,
                $location->address->city,
            ),
            $response->locations()->all()
        ));
        return new PickupLocationCollection();
    }
}
<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\V2\Service;

use Firstred\PostNL\Entity\Location;
use Firstred\PostNL\Entity\Request\GetNearestLocations;
use Firstred\PostNL\Entity\Response\GetNearestLocationsResponse;
use Firstred\PostNL\Entity\Response\ResponseLocation;
use Firstred\PostNL\PostNL;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\Response\PickupLocationCollection;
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
    ): PickupLocationCollection
    {
        $request = $this->buildRequest($recipientAddressDTO);
        $response = $this->client->getNearestLocations($request);

        return $this->transformResponse($response);
    }

    public function buildRequest(
        AddressDTO $recipientAddressDTO,
    ): GetNearestLocations
    {
        return new GetNearestLocations(
            Countrycode: $recipientAddressDTO->getCountryIso(),
            Location: new Location(Postalcode: $recipientAddressDTO->getPostalCode())
        );
    }

    protected function transformResponse(
        GetNearestLocationsResponse $response,
    ): PickupLocationCollection
    {

        dd(array_map(
            fn(ResponseLocation $location) => sprintf(
                "%s %s %s%s %s %s",
                $location->getName(),
                $location->getAddress()->getStreet(),
                $location->getAddress()->getHouseNr(),
                $location->getAddress()->getHouseNrExt(),
                $location->getAddress()->getZipcode(),
                $location->getAddress()->getCity(),
            ),
            $response->getGetLocationsResult()->getResponseLocation()
        ));
        return new PickupLocationCollection();
    }
}
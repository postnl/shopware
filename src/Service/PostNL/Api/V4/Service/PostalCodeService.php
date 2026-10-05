<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\V4\Service;

use Postnl\Sdk\Client\Client;
use Postnl\Sdk\Service\Checkout\V1\Request\PostalCodeCheckRequest;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\PostalCodeDTO;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

class PostalCodeService
{
    public function __construct(
        protected Client          $client,
        protected LoggerInterface $logger = new NullLogger(),
    ) {}

    public function checkPostcode(
        PostalCodeDTO $postcodeDTO
    ): AddressDTO
    {
        $payload = new PostalCodeCheckRequest(
            postalCode: $postcodeDTO->getPostcode(),
            houseNumber: $postcodeDTO->getHouseNumber(),
            houseNumberAddition: $postcodeDTO->getHouseNumberAddition(),
        );

        $action = $this->client->extensions()->get('postal-code-check');
        $response = $action->execute($payload);

        dd($response->postalCodeAddresses());
    }
}
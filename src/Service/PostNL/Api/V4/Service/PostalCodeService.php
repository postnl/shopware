<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\V4\Service;

use Postnl\Sdk\Client\Client;
use Postnl\Sdk\Service\Checkout\V1\Request\PostalCodeCheckRequest;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\PostalCodeDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\PostalCodeResultCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\PostalCodeResultDTO;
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
    ): PostalCodeResultCollection
    {
        $payload = new PostalCodeCheckRequest(
            postalCode: $postcodeDTO->getPostcode(),
            houseNumber: $postcodeDTO->getHouseNumber(),
            houseNumberAddition: $postcodeDTO->getHouseNumberAddition(),
        );

        $action = $this->client->extensions()->get('postal-code-check');
        $response = $action->execute($payload);

        $result = new PostalCodeResultCollection();

        foreach ($response->postalCodeAddresses() as $postalCodeAddress) {
            $result->add(
                new PostalCodeResultDTO(
                    countryIso: 'NL',
                    postalCode: $postalCodeAddress->postalCode,
                    street: $postalCodeAddress->streetName,
                    houseNumber: (string)$postalCodeAddress->houseNumber,
                    //houseNumberAddition: $postalCodeAddress->houseNumberAddition, // Is currently missing
                    fullAddress: $postalCodeAddress->formattedAddress[0],
                    city: $postalCodeAddress->city,
                    formattedAddress: $postalCodeAddress->formattedAddress,
                )
            );
        }

        return $result;
    }
}
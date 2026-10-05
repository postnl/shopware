<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\V2\Service;

use Firstred\PostNL\PostNL;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\PostalCodeDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\PostalCodeResultCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\PostalCodeResultDTO;
use PostNL\Shopware6\Service\PostNL\Api\V2\SDK\Extension\PostcodeCheck\PostcodeCheckExtension;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

class PostalCodeService
{
    /**
     * @param PostNL&PostcodeCheckExtension $client
     */
    public function __construct(
        protected PostNL          $client,
        protected LoggerInterface $logger = new NullLogger(),
    ) {}

    public function checkPostcode(
        PostalCodeDTO $postcodeDTO
    ): PostalCodeResultCollection
    {
        $response = $this->client->getPostalCode(
            postalCode: $postcodeDTO->getPostcode(),
            houseNumber: $postcodeDTO->getHouseNumber(),
            houseNumberAddition: $postcodeDTO->getHouseNumberAddition()
        );

        $result = new PostalCodeResultCollection();

        foreach ($response->getPostalCodeResult() as $postalCodeAddress) {
            $result->add(
                new PostalCodeResultDTO(
                    countryIso: 'NL',
                    postalCode: $postalCodeAddress->getPostalCode(),
                    street: $postalCodeAddress->getStreetName(),
                    houseNumber: (string)$postalCodeAddress->getHouseNumber(),
                    houseNumberAddition: $postalCodeAddress->getHouseNumberAddition(),
                    fullAddress: $postalCodeAddress->getFormattedAddress()[0],
                    city: $postalCodeAddress->getCity(),
                    formattedAddress: $postalCodeAddress->getFormattedAddress(),
                )
            );
        }

        return $result;
    }
}
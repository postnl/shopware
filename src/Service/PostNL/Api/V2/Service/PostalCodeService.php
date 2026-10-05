<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\V2\Service;

use Firstred\PostNL\PostNL;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\PostalCodeDTO;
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
    ): AddressDTO
    {
        $response = $this->client->getPostalCode(
            postalCode: $postcodeDTO->getPostcode(),
            houseNumber: $postcodeDTO->getHouseNumber(),
            houseNumberAddition: $postcodeDTO->getHouseNumberAddition()
        );

        dd($response);
    }
}
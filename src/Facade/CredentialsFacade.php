<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Facade;

use PostNL\Shopware6\Service\Memo\StringHelper;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\CustomerCredentialsDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentDateDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\PickupLocationCollection;
use PostNL\Shopware6\Service\PostNL\Factory\ApiVersion;
use PostNL\Shopware6\Service\PostNL\Factory\ClientFactory;
use Psr\Log\LoggerInterface;

class CredentialsFacade
{

    public function __construct(
        protected ClientFactory   $clientFactory,
        protected LoggerInterface $logger
    ) {}

    /**
     * @param string|null            $productionApiKey
     * @param string|null            $sandboxApiKey
     * @param CustomerCredentialsDTO $customerCredentials
     * @return array<string, array<string, bool>>
     */
    public function test(
        #[\SensitiveParameter] ?string $productionApiKey,
        #[\SensitiveParameter] ?string $sandboxApiKey,
        CustomerCredentialsDTO        $customerCredentials,
    ): array
    {
        $result = [
            'production' => [],
            'sandbox' => [],
        ];

        if($productionApiKey) {
            $result['production'] = $this->testApiKey($productionApiKey, $customerCredentials, false);
        }

        if($sandboxApiKey) {
            $result['sandbox'] = $this->testApiKey($sandboxApiKey, $customerCredentials, true);
        }

        return $result;
    }

    /**
     * @return array<string, bool>
     */
    public function testApiKey(
        #[\SensitiveParameter] string $apiKey,
        CustomerCredentialsDTO        $customerCredentials,
        bool                          $sandbox
    ): array
    {
        $result = [];
        foreach (ApiVersion::getSupportedVersions() as $apiVersion) {
            $result[$apiVersion->value] = $this->testApiVersion($apiVersion, $apiKey, $customerCredentials, $sandbox);
        }

        return $result;
    }

    public function testApiVersion(
        ApiVersion                    $apiVersion,
        #[\SensitiveParameter] string $apiKey,
        CustomerCredentialsDTO        $customerCredentials,
        bool                          $sandbox
    ): bool
    {
        try {
            $this->logger->debug(
                "Testing API key",
                [
                    'apiKey'  => StringHelper::obfuscate($apiKey),
                    'sandbox' => $sandbox,
                ]
            );

            $apiClient = $this->clientFactory->createClient(
                apiKey: $apiKey,
                credentials: $customerCredentials,
                sandbox: $sandbox,
                apiVersion: $apiVersion,
            );

            $addressDTO = new AddressDTO(
                countryIso: 'NL',
                postalCode: '3532VA',
            );
            $shipmentDateDTO = new ShipmentDateDTO(
                cutoffTime: '12:00', // Irrelevant for the test but required by the DTO.
                handoverDays: [1, 2, 3, 4, 5, 6, 7], // Irrelevant for the test but required by the DTO.
                deliveryDate: new \DateTimeImmutable('+1 day'),
            );

            $response = $apiClient->getPickupLocations(
                recipientAddressDTO: $addressDTO,
                shipmentDateDTO: $shipmentDateDTO,
            );

            return $response instanceof PickupLocationCollection && $response->count() > 0;
        }
        catch (\Throwable $e) {
            $this->logger->error(
                $e->getMessage(),
                [
                    'exception' => (string)$e,
                ]
            );

            return false;
        }
    }
}


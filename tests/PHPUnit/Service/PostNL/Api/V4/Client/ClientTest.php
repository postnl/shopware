<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\V4\Client;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Postnl\Sdk\Service\Confirming\ConfirmingServiceInterface;
use Postnl\Sdk\Service\Confirming\Response\ConfirmingResponseInterface;
use Postnl\Sdk\Service\Confirming\Response\ConfirmingResponseItemsCollection;
use Postnl\Sdk\Service\Labelling\LabellingServiceInterface;
use Postnl\Sdk\Service\ReturnShipment\Response\ReturnShipmentResponseInterface;
use Postnl\Sdk\Service\ReturnShipment\Response\ReturnShipmentResponseItemsCollection;
use Postnl\Sdk\Service\ReturnShipment\ReturnShipmentServiceInterface;
use Postnl\Sdk\Service\PickupLocations\PickupLocationsServiceInterface;
use Postnl\Sdk\Service\PickupLocations\Response\PickUpLocationsCollection;
use Postnl\Sdk\Service\PickupLocations\Response\PickUpLocationsResponseInterface;
use Postnl\Sdk\Service\ShipmentDelivery\Response\ShipmentDeliveryResponseInterface;
use Postnl\Sdk\Service\ShipmentDelivery\Response\ShipmentDeliveryResponseItemsCollection;
use Postnl\Sdk\Service\ShipmentDelivery\ShipmentDeliveryServiceInterface;
use Postnl\Sdk\Service\Timeframes\Response\MultipleServicesTimeframeCollection;
use Postnl\Sdk\Service\Timeframes\Response\MultipleServicesTimeframeResponseInterface;
use Postnl\Sdk\Service\Timeframes\TimeframesServiceInterface;
use PostNL\Shopware6\PHPUnit\Service\PostNL\Api\V4\PostnlClientTestHelper;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Collection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ContactDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\LabelSettingsDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\PostalCodeDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentDateDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentItemDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentOptionsDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentType\StandardShipment;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\LabelCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\PickupLocationCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\PostalCodeResultCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\PostalCodeResultDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\TimeframeCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\PackageType;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\Zone;
use PostNL\Shopware6\Service\PostNL\Api\V4\Client\Client;
use PostNL\Shopware6\Service\PostNL\Api\V4\Service\PickupLocationService;
use PostNL\Shopware6\Service\PostNL\Api\V4\Service\PostalCodeService;
use PostNL\Shopware6\Service\PostNL\Api\V4\Service\ShipmentDateService;
use PostNL\Shopware6\Service\PostNL\Api\V4\Service\ShipmentService;
use PostNL\Shopware6\Service\PostNL\Api\V4\Service\TimeframeService;
use Psr\Log\NullLogger;

#[CoversClass(Client::class)]
#[UsesClass(PickupLocationService::class)]
#[UsesClass(PostalCodeService::class)]
#[UsesClass(ShipmentDateService::class)]
#[UsesClass(ShipmentService::class)]
#[UsesClass(TimeframeService::class)]
#[UsesClass(AddressDTO::class)]
#[UsesClass(ContactDTO::class)]
#[UsesClass(LabelSettingsDTO::class)]
#[UsesClass(PostalCodeDTO::class)]
#[UsesClass(PostalCodeResultDTO::class)]
#[UsesClass(PostalCodeResultCollection::class)]
#[UsesClass(ShipmentDateDTO::class)]
#[UsesClass(ShipmentDTO::class)]
#[UsesClass(ShipmentItemDTO::class)]
#[UsesClass(ShipmentOptionsDTO::class)]
#[UsesClass(StandardShipment::class)]
#[UsesClass(Collection::class)]
#[UsesClass(LabelCollection::class)]
#[UsesClass(PickupLocationCollection::class)]
#[UsesClass(TimeframeCollection::class)]
#[UsesClass(PackageType::class)]
#[UsesClass(Zone::class)]
class ClientTest extends TestCase
{
    use PostnlClientTestHelper;

    public function testCreateShipmentDelegation(): void
    {
        $shipmentDeliveryService = $this->createStub(ShipmentDeliveryServiceInterface::class);
        $response = $this->createStub(ShipmentDeliveryResponseInterface::class);
        $response->method('items')->willReturn(new ShipmentDeliveryResponseItemsCollection([]));
        $shipmentDeliveryService->method('labelConfirm')->willReturn($response);

        $postnlClient = $this->createPostnlClient([
            ShipmentDeliveryServiceInterface::class => $shipmentDeliveryService,
        ]);

        $client = new Client($postnlClient, new NullLogger());

        $shipmentDTO = new ShipmentDTO(
            shipmentType: new StandardShipment(),
            packageType: PackageType::Parcel,
            action: ShipmentDTO::CREATE_LABEL | ShipmentDTO::PREANNOUNCE,
            handoverDate: new \DateTimeImmutable('2026-10-01'),
            deliveryDate: new \DateTimeImmutable('2026-10-02')
        );
        $sender = new AddressDTO(countryIso: 'NL');
        $recipient = new AddressDTO(countryIso: 'NL');
        $contact = new ContactDTO(email: 'a@b.com');
        $options = new ShipmentOptionsDTO(productCode: '3085');

        $labels = $client->createShipment(
            $shipmentDTO,
            $sender,
            $recipient,
            $contact,
            $options,
            []
        );

        $this->assertCount(0, $labels);
    }

    public function testHydrateShipmentDatesDelegation(): void
    {
        $postnlClient = $this->createPostnlClient();
        $client = new Client($postnlClient, new NullLogger());

        $dto = new ShipmentDateDTO(
            cutoffTime: '17:00:00',
            handoverDays: [1, 2, 3, 4, 5]
        );
        $recipient = new AddressDTO(countryIso: 'NL');
        $sender = new AddressDTO(countryIso: 'NL');

        $client->hydrateShipmentDates($dto, $recipient, $sender);

        $this->assertInstanceOf(\DateTimeInterface::class, $dto->getDeliveryDate());
        $this->assertInstanceOf(\DateTimeInterface::class, $dto->getHandoverDate());
    }

    public function testGetTimeframesDelegation(): void
    {
        $timeframesService = $this->createStub(TimeframesServiceInterface::class);
        $response = $this->createStub(MultipleServicesTimeframeResponseInterface::class);
        $response->method('timeframes')->willReturn(new MultipleServicesTimeframeCollection([]));
        $timeframesService->method('forMultipleServices')->willReturn($response);

        $postnlClient = $this->createPostnlClient([
            TimeframesServiceInterface::class => $timeframesService,
        ]);
        $client = new Client($postnlClient, new NullLogger());

        $dto = new ShipmentDateDTO(
            cutoffTime: '17:00:00',
            handoverDays: [1, 2, 3],
            handoverDate: new \DateTimeImmutable('2026-10-01')
        );
        $recipient = new AddressDTO(countryIso: 'NL', postalCode: '1000AA', fullAddress: 'Hoofdstraat 1');

        $timeframes = $client->getTimeframes($dto, $recipient);
        $this->assertCount(0, $timeframes);
    }

    public function testGetPickupLocationsDelegation(): void
    {
        $pickupService = $this->createStub(PickupLocationsServiceInterface::class);
        $response = $this->createStub(PickUpLocationsResponseInterface::class);
        $response->method('locations')->willReturn(new PickUpLocationsCollection([]));
        $pickupService->method('nearAddress')->willReturn($response);

        $postnlClient = $this->createPostnlClient([
            PickupLocationsServiceInterface::class => $pickupService,
        ]);
        $client = new Client($postnlClient, new NullLogger());

        $recipient = new AddressDTO(countryIso: 'NL', postalCode: '1000AA');
        $dto = new ShipmentDateDTO(
            cutoffTime: '17:00:00',
            handoverDays: [1, 2, 3],
            deliveryDate: new \DateTimeImmutable('2026-10-02')
        );

        $locations = $client->getPickupLocations($recipient, $dto);
        $this->assertCount(0, $locations);
    }

    public function testCreateSmartReturnDelegation(): void
    {
        $responseLabel = (object)[
            'label' => 'RETURN_CONTENT',
            'outputType' => 'PDF',
            'labelType' => 'Return Label',
        ];
        $responseItem = (object)[
            'barcode' => null,
            'returnBarcode' => '3S-RETURN-V4',
            'labels' => [$responseLabel],
        ];

        $itemsCollection = $this->createSdkCollection(ReturnShipmentResponseItemsCollection::class, [$responseItem]);

        $response = $this->createStub(ReturnShipmentResponseInterface::class);
        $response->method('items')->willReturn($itemsCollection);

        $returnService = $this->createStub(ReturnShipmentServiceInterface::class);
        $returnService->method('generateReturn')->willReturn($response);

        $postnlClient = $this->createPostnlClient([
            ReturnShipmentServiceInterface::class => $returnService,
        ]);
        $client = new Client($postnlClient, new NullLogger());

        $shipmentDTO = new ShipmentDTO(
            shipmentType: new StandardShipment(),
            packageType: PackageType::Parcel,
            action: ShipmentDTO::CREATE_LABEL,
            handoverDate: new \DateTimeImmutable('2026-10-01'),
            deliveryDate: new \DateTimeImmutable('2026-10-02'),
            barcode: '3S-RETURN-V4'
        );
        $sender = new AddressDTO(countryIso: 'NL');
        $recipient = new AddressDTO(countryIso: 'NL');
        $contact = new ContactDTO(email: 'test@example.com');
        $options = new ShipmentOptionsDTO(productCode: '2285');

        $labels = $client->createSmartReturn(
            $shipmentDTO,
            $sender,
            $recipient,
            $contact,
            $options,
            []
        );

        $this->assertCount(1, $labels);
        $this->assertSame('3S-RETURN-V4', $labels->first()->getBarcode());
    }

    public function testCheckPostcodeDelegation(): void
    {
        $mockAddress = (object)[
            'postalCode' => '1000AA',
            'streetName' => 'Hoofdstraat',
            'houseNumber' => 10,
            'city' => 'Amsterdam',
            'formattedAddress' => ['Hoofdstraat 10', '1000AA Amsterdam'],
        ];

        $response = new class([$mockAddress]) {
            public function __construct(private array $addresses) {}
            public function postalCodeAddresses(): array {
                return $this->addresses;
            }
        };

        $action = new class($response) {
            public function __construct(private object $response) {}
            public function execute(object $payload): object {
                return $this->response;
            }
        };

        $extensions = new class($action) implements \Postnl\Sdk\Extension\ClientExtensionsInterface {
            public function __construct(private object $action) {}
            public function has(string $id): bool { return true; }
            public function get(string $id): object { return $this->action; }
            public function names(): array { return ['postal-code-check']; }
        };

        $postnlClient = $this->createPostnlClient([], $extensions);

        $client = new Client($postnlClient, new NullLogger());

        $dto = new PostalCodeDTO(postcode: '1000AA', houseNumber: '10');

        $results = $client->checkPostcode($dto);

        $this->assertCount(1, $results);
        $this->assertSame('1000AA', $results->first()->getPostalCode());
    }
}

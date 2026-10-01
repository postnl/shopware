<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\V2\Client;

use Firstred\PostNL\Entity\Label;
use Firstred\PostNL\Entity\Response\GenerateLabelResponse;
use Firstred\PostNL\Entity\Response\GetDeliveryDateResponse;
use Firstred\PostNL\Entity\Response\GetLocationsResult;
use Firstred\PostNL\Entity\Response\GetNearestLocationsResponse;
use Firstred\PostNL\Entity\Response\GetSentDateResponse;
use Firstred\PostNL\Entity\Response\ResponseShipment;
use Firstred\PostNL\Entity\Response\ResponseTimeframes;
use Firstred\PostNL\PostNL;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Collection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ContactDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\LabelSettingsDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentDateDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentItemDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentOptionsDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentType\StandardShipment;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\LabelCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\LabelDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\PickupLocationCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\TimeframeCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\DeliveryWindow;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelType;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\PackageType;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\Zone;
use PostNL\Shopware6\Service\PostNL\Api\V2\Client\Client;
use PostNL\Shopware6\Service\PostNL\Api\V2\Enum\PrinterType;
use PostNL\Shopware6\Service\PostNL\Api\V2\Service\PickupLocationService;
use PostNL\Shopware6\Service\PostNL\Api\V2\Service\ShipmentDateService;
use PostNL\Shopware6\Service\PostNL\Api\V2\Service\ShipmentService;
use PostNL\Shopware6\Service\PostNL\Api\V2\Service\TimeframeService;
use Psr\Log\NullLogger;

#[CoversClass(Client::class)]
#[UsesClass(PickupLocationService::class)]
#[UsesClass(ShipmentDateService::class)]
#[UsesClass(ShipmentService::class)]
#[UsesClass(TimeframeService::class)]
#[UsesClass(Collection::class)]
#[UsesClass(AddressDTO::class)]
#[UsesClass(ContactDTO::class)]
#[UsesClass(LabelSettingsDTO::class)]
#[UsesClass(ShipmentDateDTO::class)]
#[UsesClass(ShipmentDTO::class)]
#[UsesClass(ShipmentItemDTO::class)]
#[UsesClass(ShipmentOptionsDTO::class)]
#[UsesClass(StandardShipment::class)]
#[UsesClass(LabelCollection::class)]
#[UsesClass(LabelDTO::class)]
#[UsesClass(PickupLocationCollection::class)]
#[UsesClass(TimeframeCollection::class)]
#[UsesClass(DeliveryWindow::class)]
#[UsesClass(LabelType::class)]
#[UsesClass(PackageType::class)]
#[UsesClass(Zone::class)]
#[UsesClass(PrinterType::class)]
class ClientTest extends TestCase
{
    private PostNL $postNL;
    private Client $client;

    protected function setUp(): void
    {
        $this->postNL = $this->createStub(PostNL::class);
        $this->client = new Client($this->postNL, new NullLogger());
    }

    public function testCreateShipmentDelegation(): void
    {
        $responseLabel = new Label();
        $responseLabel->setContent('PDF_CONTENT');
        $responseLabel->setOutputType('PDF');
        $responseLabel->setLabeltype('Label');

        $responseShipment = new ResponseShipment();
        $responseShipment->setBarcode('3S123456');
        $responseShipment->setLabels([$responseLabel]);

        $response = new GenerateLabelResponse();
        $response->setResponseShipments([$responseShipment]);

        $this->postNL->method('generateLabel')->willReturn($response);

        $handover = new \DateTimeImmutable('2026-10-01 10:00:00');
        $delivery = new \DateTimeImmutable('2026-10-02 14:00:00');

        $shipmentDTO = new ShipmentDTO(
            shipmentType: new StandardShipment(),
            packageType: PackageType::Package,
            action: ShipmentDTO::CREATE_LABEL,
            handoverDate: $handover,
            deliveryDate: $delivery,
            barcode: '3S123456'
        );
        $senderAddressDTO = new AddressDTO(countryIso: 'NL', postalCode: '1000AA', street: 'Hoofdstraat', houseNumber: '1', city: 'Amsterdam');
        $recipientAddressDTO = new AddressDTO(countryIso: 'NL', postalCode: '2000BB', street: 'Kerkstraat', houseNumber: '2', city: 'Haarlem');
        $contactDTO = new ContactDTO(email: 'test@example.com', phone: '0612345678', firstName: 'John', lastName: 'Doe');
        $shipmentOptionsDTO = new ShipmentOptionsDTO(productCode: '3085');
        $shipmentItemDTOs = [new ShipmentItemDTO(label: 'Item 1', quantity: 1, weightInGrams: 500)];

        $labels = $this->client->createShipment(
            $shipmentDTO,
            $senderAddressDTO,
            $recipientAddressDTO,
            $contactDTO,
            $shipmentOptionsDTO,
            $shipmentItemDTOs
        );

        $this->assertCount(1, $labels);
        $this->assertSame('3S123456', $labels->first()->getBarcode());
    }

    public function testHydrateShipmentDatesDelegation(): void
    {
        $this->postNL->method('getDeliveryDate')->willReturn(
            new GetDeliveryDateResponse(DeliveryDate: '02-10-2026')
        );

        $sentDateResponse = new GetSentDateResponse();
        $sentDateResponse->setSentDate('01-10-2026');

        $this->postNL->method('getSentDate')->willReturn($sentDateResponse);

        $shipmentDateDTO = new ShipmentDateDTO(
            cutoffTime: '17:00:00',
            handoverDays: [1, 2, 3, 4, 5]
        );
        $recipient = new AddressDTO(countryIso: 'NL', postalCode: '1000AA');
        $sender = new AddressDTO(countryIso: 'NL', postalCode: '2000BB');

        $this->client->hydrateShipmentDates($shipmentDateDTO, $recipient, $sender);

        $this->assertInstanceOf(\DateTimeInterface::class, $shipmentDateDTO->getDeliveryDate());
        $this->assertInstanceOf(\DateTimeInterface::class, $shipmentDateDTO->getHandoverDate());
    }

    public function testGetTimeframesDelegation(): void
    {
        $response = new ResponseTimeframes(
            ReasonNoTimeframes: [],
            Timeframes: []
        );

        $this->postNL->method('getTimeframes')->willReturn($response);

        $shipmentDateDTO = new ShipmentDateDTO(
            cutoffTime: '17:00:00',
            handoverDays: [1, 2, 3],
            handoverDate: new \DateTimeImmutable('2026-10-01')
        );
        $recipient = new AddressDTO(countryIso: 'NL', postalCode: '1000AA', houseNumber: '1');

        $timeframes = $this->client->getTimeframes($shipmentDateDTO, $recipient);
        $this->assertCount(0, $timeframes);
    }

    public function testGetPickupLocationsDelegation(): void
    {
        $locationResult = new GetNearestLocationsResponse(
            GetLocationsResult: new GetLocationsResult(ResponseLocation: [])
        );

        $this->postNL->method('getNearestLocations')->willReturn($locationResult);

        $recipient = new AddressDTO(countryIso: 'NL', postalCode: '1000AA', houseNumber: '1');
        $shipmentDateDTO = new ShipmentDateDTO(
            cutoffTime: '17:00:00',
            handoverDays: [1, 2, 3],
            deliveryDate: new \DateTimeImmutable('2026-10-02')
        );

        $locations = $this->client->getPickupLocations($recipient, $shipmentDateDTO);
        $this->assertCount(0, $locations);
    }
}

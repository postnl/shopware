<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\V4\Service;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Postnl\Sdk\Enums\Payload\LabelOutputType as PostnlLabelOutputType;
use Postnl\Sdk\Service\Confirming\ConfirmingServiceInterface;
use Postnl\Sdk\Service\Confirming\Response\ConfirmingResponseInterface;
use Postnl\Sdk\Service\Confirming\Response\ConfirmingResponseItemsCollection;
use Postnl\Sdk\Service\Labelling\LabellingServiceInterface;
use Postnl\Sdk\Service\Labelling\Response\LabellingResponseInterface;
use Postnl\Sdk\Service\Labelling\Response\LabellingResponseItemsCollection;
use Postnl\Sdk\Service\ReturnShipment\Response\ReturnShipmentResponseInterface;
use Postnl\Sdk\Service\ReturnShipment\Response\ReturnShipmentResponseItemsCollection;
use Postnl\Sdk\Service\ReturnShipment\ReturnShipmentServiceInterface;
use Postnl\Sdk\Service\ShipmentDelivery\Response\ShipmentDeliveryResponseInterface;
use Postnl\Sdk\Service\ShipmentDelivery\Response\ShipmentDeliveryResponseItemsCollection;
use Postnl\Sdk\Service\ShipmentDelivery\ShipmentDeliveryServiceInterface;
use PostNL\Shopware6\PHPUnit\Service\PostNL\Api\V4\PostnlClientTestHelper;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Collection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ContactDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\InternationalShipmentDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\LabelSettingsDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentItemDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentOptionsDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentType\PickupPoint;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentType\StandardShipment;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\LabelCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\LabelDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\AgeCheck;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\ConfirmationType;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\DeliveryWindow;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\InternationalTrackingType;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelOrientation;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelOutputType;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelResolution;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelType;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\MailboxDuration;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\PackageType;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\TransactionCode;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\Zone;
use PostNL\Shopware6\Service\PostNL\Api\V4\Service\ShipmentService;
use Psr\Log\NullLogger;

#[CoversClass(ShipmentService::class)]
#[UsesClass(Collection::class)]
#[UsesClass(AddressDTO::class)]
#[UsesClass(ContactDTO::class)]
#[UsesClass(InternationalShipmentDTO::class)]
#[UsesClass(LabelSettingsDTO::class)]
#[UsesClass(ShipmentDTO::class)]
#[UsesClass(ShipmentItemDTO::class)]
#[UsesClass(ShipmentOptionsDTO::class)]
#[UsesClass(PickupPoint::class)]
#[UsesClass(StandardShipment::class)]
#[UsesClass(LabelCollection::class)]
#[UsesClass(LabelDTO::class)]
#[UsesClass(Zone::class)]
#[UsesClass(MailboxDuration::class)]
class ShipmentServiceTest extends TestCase
{
    use PostnlClientTestHelper;

    public function testCreateShipmentLabelConfirmDomestic(): void
    {
        $responseLabel1 = (object)[
            'label' => 'CONTENT_PDF',
            'outputType' => 'PDF',
            'labelType' => 'Label',
        ];
        $responseLabel2 = (object)[
            'label' => 'CONTENT_GIF',
            'outputType' => PostnlLabelOutputType::GIF,
            'labelType' => 'Return Label',
        ];
        $responseItem = (object)[
            'barcode' => '3S123456',
            'returnBarcode' => '3S987654',
            'labels' => [$responseLabel1, $responseLabel2],
        ];

        $itemsCollection = $this->createSdkCollection(ShipmentDeliveryResponseItemsCollection::class, [$responseItem]);

        $response = $this->createStub(ShipmentDeliveryResponseInterface::class);
        $response->method('items')->willReturn($itemsCollection);

        $deliveryService = $this->createStub(ShipmentDeliveryServiceInterface::class);
        $deliveryService->method('labelConfirm')->willReturn($response);

        $client = $this->createPostnlClient([
            ShipmentDeliveryServiceInterface::class => $deliveryService,
        ]);
        $service = new ShipmentService($client, new NullLogger());

        $shipmentDTO = new ShipmentDTO(
            shipmentType: new StandardShipment(),
            packageType: PackageType::Parcel,
            action: ShipmentDTO::CREATE_LABEL | ShipmentDTO::PREANNOUNCE,
            handoverDate: new \DateTimeImmutable('2026-10-01'),
            deliveryDate: new \DateTimeImmutable('2026-10-02')
        );
        $sender = new AddressDTO(countryIso: 'NL', postalCode: '1000AA', street: 'Senderstraat', houseNumber: '1', city: 'Amsterdam');
        $recipient = new AddressDTO(countryIso: 'NL', postalCode: '2000BB', fullAddress: 'Recstraat 2', city: 'Haarlem');
        $contact = new ContactDTO(email: 'a@b.com');
        $options = new ShipmentOptionsDTO(
            productCode: '3085',
            statedAddressOnly: true,
            returnWhenNotHome: true,
            adrLq: true,
            registered: true,
            deliveryWindow: DeliveryWindow::Evening,
            ageCheck: AgeCheck::Age18Plus,
            confirmation: ConfirmationType::Signature,
            insuredValue: 500.0
        );
        $items = [new ShipmentItemDTO(label: 'Item 1', quantity: 1, weightInGrams: 500)];
        $settings = new LabelSettingsDTO(
            labelOrientation: LabelOrientation::Portrait,
            labelType: LabelOutputType::PDF,
            labelResolution: LabelResolution::DPI_200
        );

        $labels = $service->createShipment(
            $shipmentDTO,
            $sender,
            $recipient,
            $contact,
            $options,
            $items,
            $settings
        );

        $this->assertCount(2, $labels);
        $this->assertSame('3S123456', $labels->first()->getBarcode());
        $this->assertSame('CONTENT_PDF', $labels->first()->getContent());
        $this->assertSame(LabelOutputType::PDF, $labels->first()->getOutputType());
        $this->assertSame(LabelType::Label, $labels->first()->getLabelType());

        $this->assertSame('3S987654', $labels->last()->getBarcode());
        $this->assertSame('CONTENT_GIF', $labels->last()->getContent());
        $this->assertSame(LabelOutputType::GIF, $labels->last()->getOutputType());
        $this->assertSame(LabelType::ReturnLabel, $labels->last()->getLabelType());
    }

    public function testCreateShipmentRequestLabelOnly(): void
    {
        $responseLabel = (object)[
            'label' => 'LABEL_ZPL',
            'outputType' => PostnlLabelOutputType::ZPL,
            'labelType' => 'Label',
        ];
        $responseItem = (object)[
            'barcode' => '3S555',
            'returnBarcode' => null,
            'labels' => [$responseLabel],
        ];

        $itemsCollection = $this->createSdkCollection(LabellingResponseItemsCollection::class, [$responseItem]);

        $response = $this->createStub(LabellingResponseInterface::class);
        $response->method('items')->willReturn($itemsCollection);

        $labellingService = $this->createStub(LabellingServiceInterface::class);
        $labellingService->method('requestLabel')->willReturn($response);

        $client = $this->createPostnlClient([
            LabellingServiceInterface::class => $labellingService,
        ]);
        $service = new ShipmentService($client, new NullLogger());

        $shipmentDTO = new ShipmentDTO(
            shipmentType: new PickupPoint('LOC-1234'),
            packageType: PackageType::Parcel,
            action: ShipmentDTO::CREATE_LABEL,
            handoverDate: new \DateTimeImmutable('2026-10-01'),
            deliveryDate: new \DateTimeImmutable('2026-10-02')
        );
        $sender = new AddressDTO(countryIso: 'NL');
        $recipient = new AddressDTO(countryIso: 'NL');
        $contact = new ContactDTO(email: 'a@b.com');
        $options = new ShipmentOptionsDTO(
            productCode: '3085',
            deliveryWindow: DeliveryWindow::Guaranteed_1000,
            ageCheck: AgeCheck::Age16Plus,
            confirmation: ConfirmationType::DeliveryCode
        );

        $labels = $service->createShipment(
            $shipmentDTO,
            $sender,
            $recipient,
            $contact,
            $options,
            []
        );

        $this->assertCount(1, $labels);
        $this->assertSame('3S555', $labels->first()->getBarcode());
        $this->assertSame('LABEL_ZPL', $labels->first()->getContent());
        $this->assertSame(LabelOutputType::ZPL, $labels->first()->getOutputType());
    }

    public function testCreateShipmentPreAnnounceOnlyConfirmingResponse(): void
    {
        $responseItem = (object)[
            'barcode' => '3S777',
            'returnBarcode' => '3S888',
            'labels' => [],
        ];

        $itemsCollection = $this->createSdkCollection(ConfirmingResponseItemsCollection::class, [$responseItem]);

        $response = $this->createStub(ConfirmingResponseInterface::class);
        $response->method('items')->willReturn($itemsCollection);

        $confirmingService = $this->createStub(ConfirmingServiceInterface::class);
        $confirmingService->method('preAnnounceShipment')->willReturn($response);

        $client = $this->createPostnlClient([
            ConfirmingServiceInterface::class => $confirmingService,
        ]);
        $service = new ShipmentService($client, new NullLogger());

        $shipmentDTO = new ShipmentDTO(
            shipmentType: new StandardShipment(),
            packageType: PackageType::Parcel,
            action: ShipmentDTO::PREANNOUNCE,
            handoverDate: new \DateTimeImmutable('2026-10-01'),
            deliveryDate: new \DateTimeImmutable('2026-10-02')
        );
        $sender = new AddressDTO(countryIso: 'NL');
        $recipient = new AddressDTO(countryIso: 'NL');
        $contact = new ContactDTO(email: 'a@b.com');
        $options = new ShipmentOptionsDTO(productCode: '3085');

        $labels = $service->createShipment(
            $shipmentDTO,
            $sender,
            $recipient,
            $contact,
            $options,
            []
        );

        $this->assertCount(2, $labels);
        $this->assertSame('3S777', $labels->first()->getBarcode());
        $this->assertSame(LabelType::Label, $labels->first()->getLabelType());
        $this->assertSame('3S888', $labels->last()->getBarcode());
        $this->assertSame(LabelType::ReturnLabel, $labels->last()->getLabelType());
    }

    public function testCreateInternationalShipment(): void
    {
        $itemsCollection = $this->createSdkCollection(ShipmentDeliveryResponseItemsCollection::class, []);

        $response = $this->createStub(ShipmentDeliveryResponseInterface::class);
        $response->method('items')->willReturn($itemsCollection);

        $deliveryService = $this->createStub(ShipmentDeliveryServiceInterface::class);
        $deliveryService->method('labelConfirm')->willReturn($response);

        $client = $this->createPostnlClient([
            ShipmentDeliveryServiceInterface::class => $deliveryService,
        ]);
        $service = new ShipmentService($client, new NullLogger());

        $shipmentDTO = new ShipmentDTO(
            shipmentType: new StandardShipment(),
            packageType: PackageType::Parcel,
            action: ShipmentDTO::CREATE_LABEL | ShipmentDTO::PREANNOUNCE,
            handoverDate: new \DateTimeImmutable('2026-10-01'),
            deliveryDate: new \DateTimeImmutable('2026-10-02')
        );
        $sender = new AddressDTO(countryIso: 'NL');
        $recipientUS = new AddressDTO(countryIso: 'US', postalCode: '90210', city: 'Beverly Hills');
        $contact = new ContactDTO(email: 'us@example.com');
        $options = new ShipmentOptionsDTO(productCode: '4945');
        $items = [
            new ShipmentItemDTO(label: 'Item 1', quantity: 2, weightInGrams: 250, value: 20.0, countryOfOrigin: 'NL', hsCode: '123456')
        ];
        $intDTO = new InternationalShipmentDTO(
            trackingType: InternationalTrackingType::InsuredPlus,
            currency: 'USD',
            documentNumber: 'DOC-999',
            transactionCode: TransactionCode::CommercialSample
        );
        $labelSettings = new LabelSettingsDTO(
            labelOrientation: LabelOrientation::Landscape,
            labelType: LabelOutputType::JPG,
            labelResolution: LabelResolution::DPI_300
        );

        $labels = $service->createShipment(
            $shipmentDTO,
            $sender,
            $recipientUS,
            $contact,
            $options,
            $items,
            $labelSettings,
            $intDTO
        );

        $this->assertCount(0, $labels);
    }

    public function testCreateInternationalShipmentThrowsExceptionWhenMissingData(): void
    {
        $client = $this->createPostnlClient();
        $service = new ShipmentService($client, new NullLogger());

        $shipmentDTO = new ShipmentDTO(
            shipmentType: new StandardShipment(),
            packageType: PackageType::Parcel,
            action: ShipmentDTO::CREATE_LABEL,
            handoverDate: new \DateTimeImmutable(),
            deliveryDate: new \DateTimeImmutable()
        );
        $sender = new AddressDTO(countryIso: 'NL');
        $recipientUS = new AddressDTO(countryIso: 'US');
        $contact = new ContactDTO(email: 'a@b.com');
        $options = new ShipmentOptionsDTO(productCode: '4945');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Shipment is international but missing international shipment data');

        $service->createShipment(
            $shipmentDTO,
            $sender,
            $recipientUS,
            $contact,
            $options,
            [],
            new LabelSettingsDTO(),
            null
        );
    }

    public function testCreateSmartReturn(): void
    {
        $responseLabel = (object)[
            'label' => 'RETURN_CONTENT',
            'outputType' => PostnlLabelOutputType::PDF,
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

        $client = $this->createPostnlClient([
            ReturnShipmentServiceInterface::class => $returnService,
        ]);
        $service = new ShipmentService($client, new NullLogger());

        $shipmentDTO = new ShipmentDTO(
            shipmentType: new StandardShipment(),
            packageType: PackageType::Parcel,
            action: ShipmentDTO::CREATE_LABEL,
            handoverDate: new \DateTimeImmutable('2026-10-01'),
            deliveryDate: new \DateTimeImmutable('2026-10-02'),
            barcode: '3S-RETURN-V4'
        );
        $sender = new AddressDTO(countryIso: 'NL', postalCode: '1000AA', street: 'Senderstraat', houseNumber: '1', city: 'Amsterdam');
        $recipient = new AddressDTO(countryIso: 'NL', postalCode: '2000BB', fullAddress: 'Recstraat 2', city: 'Haarlem');
        $contact = new ContactDTO(firstName: 'John', lastName: 'Doe', email: 'john@example.com', phone: '0612345678');
        $options = new ShipmentOptionsDTO(productCode: '2285');
        $items = [new ShipmentItemDTO(label: 'Item 1', quantity: 1, weightInGrams: 500)];

        $labels = $service->createSmartReturn(
            $shipmentDTO,
            $sender,
            $recipient,
            $contact,
            $options,
            $items
        );

        $this->assertCount(1, $labels);
        $this->assertSame('3S-RETURN-V4', $labels->first()->getBarcode());
        $this->assertSame(LabelType::ReturnLabel, $labels->first()->getLabelType());
    }

    public function testCreateShipmentWithMailboxDuration(): void
    {
        $responseLabel = (object)[
            'label' => 'CONTENT',
            'outputType' => 'PDF',
            'labelType' => 'Label',
        ];
        $responseItem = (object)[
            'barcode' => '3S-MAILBOX',
            'returnBarcode' => null,
            'labels' => [$responseLabel],
        ];

        $itemsCollection = $this->createSdkCollection(LabellingResponseItemsCollection::class, [$responseItem]);

        $response = $this->createStub(LabellingResponseInterface::class);
        $response->method('items')->willReturn($itemsCollection);

        $labellingService = $this->createStub(LabellingServiceInterface::class);
        $labellingService->method('requestLabel')->willReturn($response);

        $client = $this->createPostnlClient([
            LabellingServiceInterface::class => $labellingService,
        ]);
        $service = new ShipmentService($client, new NullLogger());

        $shipmentDTO = new ShipmentDTO(
            shipmentType: new StandardShipment(),
            packageType: PackageType::LetterBox,
            action: ShipmentDTO::CREATE_LABEL,
            handoverDate: new \DateTimeImmutable('2026-10-01'),
            deliveryDate: new \DateTimeImmutable('2026-10-02')
        );
        $sender = new AddressDTO(countryIso: 'NL');
        $recipient = new AddressDTO(countryIso: 'NL');
        $contact = new ContactDTO(email: 'a@b.com');
        $options = new ShipmentOptionsDTO(
            productCode: '2928',
            mailboxDuration: MailboxDuration::In24Hours
        );

        $labels = $service->createShipment(
            $shipmentDTO,
            $sender,
            $recipient,
            $contact,
            $options,
            []
        );

        $this->assertCount(1, $labels);
    }

    public function testCreateInternationalShipmentUntracked(): void
    {
        $itemsCollection = $this->createSdkCollection(LabellingResponseItemsCollection::class, []);

        $response = $this->createStub(LabellingResponseInterface::class);
        $response->method('items')->willReturn($itemsCollection);

        $labellingService = $this->createStub(LabellingServiceInterface::class);
        $labellingService->method('requestLabel')->willReturn($response);

        $client = $this->createPostnlClient([
            LabellingServiceInterface::class => $labellingService,
        ]);
        $service = new ShipmentService($client, new NullLogger());

        $shipmentDTO = new ShipmentDTO(
            shipmentType: new StandardShipment(),
            packageType: PackageType::Packet,
            action: ShipmentDTO::CREATE_LABEL,
            handoverDate: new \DateTimeImmutable('2026-10-01'),
            deliveryDate: new \DateTimeImmutable('2026-10-02')
        );
        $sender = new AddressDTO(countryIso: 'NL');
        $recipientUS = new AddressDTO(countryIso: 'US', postalCode: '90210', city: 'Beverly Hills');
        $contact = new ContactDTO(email: 'us@example.com');
        $options = new ShipmentOptionsDTO(productCode: '4945');
        $items = [
            new ShipmentItemDTO(label: 'Item 1', quantity: 1, weightInGrams: 200, value: 10.0, countryOfOrigin: 'NL', hsCode: '123456')
        ];
        $intDTO = new InternationalShipmentDTO(
            trackingType: InternationalTrackingType::Untracked,
            currency: 'USD',
            documentNumber: 'DOC-123',
            transactionCode: TransactionCode::SaleOfGoods
        );

        $labels = $service->createShipment(
            $shipmentDTO,
            $sender,
            $recipientUS,
            $contact,
            $options,
            $items,
            new LabelSettingsDTO(),
            $intDTO
        );

        $this->assertCount(0, $labels);
    }
}

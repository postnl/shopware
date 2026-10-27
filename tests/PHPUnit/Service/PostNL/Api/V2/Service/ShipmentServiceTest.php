<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\V2\Service;

use Firstred\PostNL\Entity\Address;
use Firstred\PostNL\Entity\Label;
use Firstred\PostNL\Entity\Request\GetLocation;
use Firstred\PostNL\Entity\Response\GenerateLabelResponse;
use Firstred\PostNL\Entity\Response\GetLocationsInAreaResponse;
use Firstred\PostNL\Entity\Response\GetLocationsResult;
use Firstred\PostNL\Entity\Response\ResponseLocation;
use Firstred\PostNL\Entity\Response\ResponseShipment;
use Firstred\PostNL\PostNL;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Collection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ContactDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\InternationalShipmentDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\LabelSettingsDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentDateDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentItemDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentOptionsDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentType\PickupPoint;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentType\StandardShipment;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\LabelCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\LabelDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\DeliveryWindow;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\InternationalTrackingType;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelOrientation;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelOutputType;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelPosition;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelResolution;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelType;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\PackageType;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\TransactionCode;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\Zone;
use PostNL\Shopware6\Service\PostNL\Api\V2\Enum\PrinterType;
use PostNL\Shopware6\Service\PostNL\Api\V2\Service\ShipmentService;
use Psr\Log\NullLogger;

#[CoversClass(ShipmentService::class)]
#[UsesClass(AddressDTO::class)]
#[UsesClass(ContactDTO::class)]
#[UsesClass(InternationalShipmentDTO::class)]
#[UsesClass(LabelSettingsDTO::class)]
#[UsesClass(ShipmentDTO::class)]
#[UsesClass(ShipmentItemDTO::class)]
#[UsesClass(ShipmentOptionsDTO::class)]
#[UsesClass(PickupPoint::class)]
#[UsesClass(StandardShipment::class)]
#[UsesClass(Collection::class)]
#[UsesClass(LabelCollection::class)]
#[UsesClass(LabelDTO::class)]
#[UsesClass(PackageType::class)]
#[UsesClass(Zone::class)]
#[UsesClass(InternationalTrackingType::class)]
#[UsesClass(TransactionCode::class)]
#[UsesClass(DeliveryWindow::class)]
#[UsesClass(LabelOrientation::class)]
#[UsesClass(LabelOutputType::class)]
#[UsesClass(LabelPosition::class)]
#[UsesClass(LabelResolution::class)]
#[UsesClass(LabelType::class)]
#[UsesClass(PrinterType::class)]
class ShipmentServiceTest extends TestCase
{
    private PostNL $postNL;
    private ShipmentService $service;

    protected function setUp(): void
    {
        $this->postNL = $this->createStub(PostNL::class);
        $this->service = new ShipmentService($this->postNL, new NullLogger());
    }

    private function createDummyGenerateLabelResponse(string $barcode = '3S123456'): GenerateLabelResponse
    {
        $label1 = new Label();
        $label1->setContent('BASE64_1');
        $label1->setOutputType('PDF');
        $label1->setLabeltype('Label');

        $label2 = new Label();
        $label2->setContent('BASE64_2');
        $label2->setOutputType('GIF');
        $label2->setLabeltype('Return Label');

        $responseShipment = new ResponseShipment();
        $responseShipment->setBarcode($barcode);
        $responseShipment->setLabels([$label1, $label2]);

        $response = new GenerateLabelResponse();
        $response->setResponseShipments([$responseShipment]);

        return $response;
    }

    public function testCreateShipmentThrowsExceptionWhenNotCreateLabel(): void
    {
        $shipmentDTO = new ShipmentDTO(
            shipmentType: new StandardShipment(),
            packageType: PackageType::Parcel,
            action: ShipmentDTO::PREANNOUNCE,
            handoverDate: new \DateTimeImmutable(),
            deliveryDate: new \DateTimeImmutable()
        );
        $sender = new AddressDTO(countryIso: 'NL');
        $recipient = new AddressDTO(countryIso: 'NL');
        $contact = new ContactDTO(email: 'a@b.com');
        $options = new ShipmentOptionsDTO(productCode: '3085');

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('This method is for creating labels only.');

        $this->service->createShipment(
            $shipmentDTO,
            $sender,
            $recipient,
            $contact,
            $options,
            []
        );
    }

    public function testCreateDomesticShipmentStandard(): void
    {
        $this->postNL->method('generateLabel')->willReturn($this->createDummyGenerateLabelResponse('3S123456'));

        $shipmentDTO = new ShipmentDTO(
            shipmentType: new StandardShipment(),
            packageType: PackageType::Parcel,
            action: ShipmentDTO::CREATE_LABEL,
            handoverDate: new \DateTimeImmutable('2026-10-01'),
            deliveryDate: new \DateTimeImmutable('2026-10-02'),
            barcode: '3S123456',
            reference: 'REF-DOMESTIC'
        );
        $sender = new AddressDTO(countryIso: 'NL', postalCode: '1000AA', street: 'Senderstraat', houseNumber: '1', city: 'Amsterdam', companyName: 'Sender Inc');
        $recipient = new AddressDTO(countryIso: 'NL', postalCode: '2000BB', fullAddress: 'Hoofdstraat 10', city: 'Haarlem', companyName: 'Rec Corp');
        $contact = new ContactDTO(email: 'john@example.com', phone: '0612345678', firstName: 'John', lastName: 'Doe');
        $options = new ShipmentOptionsDTO(
            productCode: '3085',
            deliveryWindow: DeliveryWindow::Evening,
            insuredValue: 500.0
        );
        $items = [
            new ShipmentItemDTO(label: 'Item 1', quantity: 2, weightInGrams: 300),
            new ShipmentItemDTO(label: 'Item 2', quantity: 1, weightInGrams: 400),
        ];
        $labelSettings = new LabelSettingsDTO(
            labelOrientation: LabelOrientation::Landscape,
            labelType: LabelOutputType::GIF,
            labelResolution: LabelResolution::DPI_300
        );

        $labels = $this->service->createShipment(
            $shipmentDTO,
            $sender,
            $recipient,
            $contact,
            $options,
            $items,
            $labelSettings
        );

        $this->assertCount(2, $labels);
        $this->assertSame('3S123456', $labels->first()->getBarcode());
        $this->assertSame('BASE64_1', $labels->first()->getContent());
        $this->assertSame(LabelOutputType::PDF, $labels->first()->getOutputType());
        $this->assertSame(LabelType::Label, $labels->first()->getLabelType());

        $this->assertSame('3S123456', $labels->last()->getBarcode());
        $this->assertSame('BASE64_2', $labels->last()->getContent());
        $this->assertSame(LabelOutputType::GIF, $labels->last()->getOutputType());
        $this->assertSame(LabelType::ReturnLabel, $labels->last()->getLabelType());
    }

    public function testCreateDomesticShipmentPickupPoint(): void
    {
        $this->postNL->method('generateLabel')->willReturn($this->createDummyGenerateLabelResponse('3S-PICKUP'));

        $pickupAddress = new Address();
        $pickupAddress->setCountrycode('NL');
        $pickupAddress->setZipcode('3000CC');
        $pickupAddress->setStreet('Pakketpunt');
        $pickupAddress->setHouseNr('5');
        $pickupAddress->setCity('Rotterdam');

        $pickupResponseLocation = new ResponseLocation();
        $pickupResponseLocation->setLocationCode('LOC-999');
        $pickupResponseLocation->setName('Pickup Point Name');
        $pickupResponseLocation->setAddress($pickupAddress);

        $getLocationResult = new GetLocationsResult(ResponseLocation: [$pickupResponseLocation]);
        $getLocationResponse = new GetLocationsInAreaResponse(GetLocationsResult: $getLocationResult);
        $this->postNL->method('getLocation')->willReturn($getLocationResponse);

        $shipmentDTO = new ShipmentDTO(
            shipmentType: new PickupPoint('LOC-999'),
            packageType: PackageType::Parcel,
            action: ShipmentDTO::CREATE_LABEL,
            handoverDate: new \DateTimeImmutable('2026-10-01'),
            deliveryDate: new \DateTimeImmutable('2026-10-02'),
            barcode: '3S-PICKUP'
        );
        $sender = new AddressDTO(countryIso: 'NL');
        $recipient = new AddressDTO(countryIso: 'NL');
        $contact = new ContactDTO(email: 'a@b.com');
        $options = new ShipmentOptionsDTO(productCode: '3085');

        $labels = $this->service->createShipment(
            $shipmentDTO,
            $sender,
            $recipient,
            $contact,
            $options,
            []
        );

        $this->assertCount(2, $labels);
    }

    public function testCreateInternationalShipmentEU(): void
    {
        $this->postNL->method('generateLabel')->willReturn($this->createDummyGenerateLabelResponse('3S-INT-EU'));

        $shipmentDTO = new ShipmentDTO(
            shipmentType: new StandardShipment(),
            packageType: PackageType::Parcel,
            action: ShipmentDTO::CREATE_LABEL,
            handoverDate: new \DateTimeImmutable('2026-10-01'),
            deliveryDate: new \DateTimeImmutable('2026-10-02'),
            barcode: '3S-INT-EU'
        );
        $sender = new AddressDTO(countryIso: 'NL');
        $recipientDE = new AddressDTO(countryIso: 'DE', postalCode: '10115', city: 'Berlin');
        $contact = new ContactDTO(email: 'test@de.de');
        $options = new ShipmentOptionsDTO(productCode: '4944');
        $items = [
            new ShipmentItemDTO(label: 'Item 1', quantity: 1, weightInGrams: 200, hsCode: '123456', countryOfOrigin: 'NL', value: 25.0),
            new ShipmentItemDTO(label: 'Item 2', quantity: 2, weightInGrams: 100, hsCode: '654321', countryOfOrigin: 'NL', value: 15.0),
            new ShipmentItemDTO(label: 'Item 3', quantity: 1, weightInGrams: 50, hsCode: '111111', countryOfOrigin: 'NL', value: 5.0),
            new ShipmentItemDTO(label: 'Item 4', quantity: 1, weightInGrams: 50, hsCode: '222222', countryOfOrigin: 'NL', value: 5.0),
            new ShipmentItemDTO(label: 'Item 5', quantity: 1, weightInGrams: 50, hsCode: '333333', countryOfOrigin: 'NL', value: 5.0),
            new ShipmentItemDTO(label: 'Item 6 (sliced)', quantity: 1, weightInGrams: 50, hsCode: '444444', countryOfOrigin: 'NL', value: 5.0),
        ];
        $intDTO = new InternationalShipmentDTO(
            trackingType: InternationalTrackingType::Insured,
            currency: 'EUR',
            documentNumber: 'INV-100',
            transactionCode: TransactionCode::ReturnedGoods
        );

        $labels = $this->service->createShipment(
            $shipmentDTO,
            $sender,
            $recipientDE,
            $contact,
            $options,
            $items,
            new LabelSettingsDTO(),
            $intDTO
        );

        $this->assertCount(2, $labels);
    }

    public function testCreateInternationalShipmentROWInsuredPlusAndGift(): void
    {
        $this->postNL->method('generateLabel')->willReturn($this->createDummyGenerateLabelResponse('3S-INT-ROW'));

        $shipmentDTO = new ShipmentDTO(
            shipmentType: new StandardShipment(),
            packageType: PackageType::Parcel,
            action: ShipmentDTO::CREATE_LABEL,
            handoverDate: new \DateTimeImmutable('2026-10-01'),
            deliveryDate: new \DateTimeImmutable('2026-10-02'),
            barcode: '3S-INT-ROW'
        );
        $sender = new AddressDTO(countryIso: 'NL');
        $recipientUS = new AddressDTO(countryIso: 'US', postalCode: '90210', city: 'Beverly Hills');
        $contact = new ContactDTO(email: 'us@example.com');
        $options = new ShipmentOptionsDTO(productCode: '4945');
        $items = [new ShipmentItemDTO(label: 'Gift Item', quantity: 1, weightInGrams: 500, value: 50.0)];

        $intDTO = new InternationalShipmentDTO(
            trackingType: InternationalTrackingType::InsuredPlus,
            currency: 'USD',
            documentNumber: 'DOC-GIFT',
            transactionCode: TransactionCode::Gift
        );

        $labels = $this->service->createShipment(
            $shipmentDTO,
            $sender,
            $recipientUS,
            $contact,
            $options,
            $items,
            new LabelSettingsDTO(),
            $intDTO
        );

        $this->assertCount(2, $labels);
    }

    public function testCreateInternationalShipmentThrowsWhenMissingData(): void
    {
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

        $this->service->createShipment(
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
        $this->postNL->method('generateLabel')->willReturn($this->createDummyGenerateLabelResponse('3S-RETURN'));

        $shipmentDTO = new ShipmentDTO(
            shipmentType: new StandardShipment(),
            packageType: PackageType::Parcel,
            action: ShipmentDTO::CREATE_LABEL,
            handoverDate: new \DateTimeImmutable('2026-10-01'),
            deliveryDate: new \DateTimeImmutable('2026-10-02'),
            barcode: '3S-RETURN'
        );
        $sender = new AddressDTO(countryIso: 'NL', postalCode: '1000AA', street: 'Senderstraat', houseNumber: '1', city: 'Amsterdam');
        $recipient = new AddressDTO(countryIso: 'NL', postalCode: '2000BB', fullAddress: 'Recstraat 2', city: 'Haarlem');
        $contact = new ContactDTO(firstName: 'John', lastName: 'Doe', email: 'john@example.com', phone: '0612345678');
        $options = new ShipmentOptionsDTO(productCode: '2285');
        $items = [new ShipmentItemDTO(label: 'Item 1', quantity: 1, weightInGrams: 500)];

        $labels = $this->service->createSmartReturn(
            $shipmentDTO,
            $sender,
            $recipient,
            $contact,
            $options,
            $items
        );

        $this->assertCount(2, $labels);
        $this->assertSame('3S-RETURN', $labels->first()->getBarcode());
    }

    public function testCreateSmartReturnWithOptions3250(): void
    {
        $this->postNL->method('generateLabel')->willReturn($this->createDummyGenerateLabelResponse('3S-RETURN-3250'));

        $shipmentDTO = new ShipmentDTO(
            shipmentType: new StandardShipment(),
            packageType: PackageType::Parcel,
            action: ShipmentDTO::CREATE_LABEL,
            handoverDate: new \DateTimeImmutable('2026-10-01'),
            deliveryDate: new \DateTimeImmutable('2026-10-02'),
            barcode: '3S-RETURN-3250'
        );
        $sender = new AddressDTO(countryIso: 'NL', postalCode: '1000AA', street: 'Senderstraat', houseNumber: '1', city: 'Amsterdam');
        $recipient = new AddressDTO(countryIso: 'NL', postalCode: '2000BB', fullAddress: 'Recstraat 2', city: 'Haarlem');
        $contact = new ContactDTO(firstName: 'John', lastName: 'Doe', email: 'john@example.com', phone: '0612345678');
        $options = new ShipmentOptionsDTO(productCode: '3250');
        $items = [new ShipmentItemDTO(label: 'Item 1', quantity: 1, weightInGrams: 500)];

        $labels = $this->service->createSmartReturn(
            $shipmentDTO,
            $sender,
            $recipient,
            $contact,
            $options,
            $items
        );

        $this->assertCount(2, $labels);
        $this->assertSame('3S-RETURN-3250', $labels->first()->getBarcode());
    }
}

<?php

declare(strict_types=1);

namespace Tests\Unit\Service\ReturnShipment\V4\Request;

use Postnl\Sdk\Enums\LabelOrientation;
use Postnl\Sdk\Enums\LabelOutputType;
use Postnl\Sdk\Enums\LabelResolution;
use Postnl\Sdk\Enums\PrintMethod;
use Postnl\Sdk\RequestData\Interfaces\RequestPayloadInterface;
use Postnl\Sdk\RequestData\V4\LabelSettings;
use Postnl\Sdk\RequestData\V4\ReturnOptions;
use Postnl\Sdk\RequestData\V4\ReturnReceiver;
use Postnl\Sdk\RequestData\V4\ReturnSender;
use Postnl\Sdk\RequestData\V4\ShippingItem;
use Postnl\Sdk\Service\ReturnShipment\V4\Request\ReturnShipmentRequest;
use Tests\Feature\AbstractTestCase;

final class ReturnShipmentRequestTest extends AbstractTestCase
{
    public function testCanCreateEmptyRequest(): void
    {
        $request = new ReturnShipmentRequest();

        $this->assertIsArray($request->toArray());
        $this->assertEmpty($request->toArray());
    }

    public function testWithSenderAddsSenderToRequest(): void
    {
        $senderData = [
            'address' => [
                'street'      => 'Main Street',
                'houseNumber' => '123',
                'postalCode'  => '1234AB',
                'city'        => 'Amsterdam',
                'countryIso'  => 'NL',
            ],
            'contact' => [
                'firstName' => 'John',
                'lastName'  => 'Doe',
                'email'     => 'john.doe@example.com',
            ],
        ];

        $sender = ReturnSender::fromArray($senderData);

        $request = (new ReturnShipmentRequest())->withSender($sender);
        $data = $request->toArray();

        $this->assertArrayHasKey('sender', $data);
        $this->assertSame($senderData, $data['sender']);
    }

    public function testWithReceiverAddsReceiverToRequest(): void
    {
        $receiverData = [
            'customerNumber' => '11223344',
            'customerCode'   => 'DEVC',
            'address'        => [
                'street'      => 'Waldorpstraat',
                'houseNumber' => '3',
                'postalCode'  => '2521CA',
                'city'        => 'Den Haag',
                'countryIso'  => 'NL',
            ],
        ];

        $receiver = ReturnReceiver::fromArray($receiverData);

        $request = (new ReturnShipmentRequest())->withReceiver($receiver);
        $data = $request->toArray();

        $this->assertArrayHasKey('receiver', $data);
        $this->assertEquals($receiverData, $data['receiver']);
    }

    public function testWithLabelSettingsAddsLabelSettingsToRequest(): void
    {
        $labelSettingsData = [
            'outputType'         => LabelOutputType::PDF->value,
            'orientation'        => LabelOrientation::Landscape->value,
            'printMethod'        => PrintMethod::Retail->value,
            'resolution'         => LabelResolution::DPI_300->value,
        ];

        $labelSettings = LabelSettings::fromArray($labelSettingsData);

        $request = (new ReturnShipmentRequest())->withLabelSettings($labelSettings);
        $data = $request->toArray();

        $this->assertArrayHasKey('labelSettings', $data);
        $this->assertEquals($labelSettingsData, $data['labelSettings']);
    }

    public function testWithReturnOptionsAddsReturnOptionsToRequest(): void
    {
        $returnOptionsData = [
            'returnPeriod'   => 30,
            'valuableReturn' => true,
        ];

        $returnOptions = ReturnOptions::fromArray($returnOptionsData);

        $request = (new ReturnShipmentRequest())->withReturnOptions($returnOptions);
        $data = $request->toArray();

        $this->assertArrayHasKey('returnOptions', $data);
        $this->assertEquals($returnOptionsData, $data['returnOptions']);
    }

    public function testAddItemAddsItemToRequest(): void
    {
        $itemData = [
            'barcode'            => '3SDEVC123456789',
            'customerReferences' => [
                'shipmentReference' => 'shipmentReference',
                'costCenter'        => 'costCenter',
            ],
        ];

        $item = ShippingItem::fromArray($itemData);

        $request = (new ReturnShipmentRequest())->addItem($item);
        $data = $request->toArray();

        $this->assertArrayHasKey('items', $data);
        $this->assertIsArray($data['items']);
        $this->assertCount(1, $data['items']);
        $this->assertEquals($itemData, $data['items'][0]);
    }

    public function testAddItemCanAddMultipleItems(): void
    {
        $item1Data = [
            'barcode'            => '3SDEVC001',
            'customerReferences' => [
                'shipmentReference' => 'shipmentReference',
                'costCenter'        => 'costCenter',
            ],
        ];
        $item2Data = [
            'barcode'            => '3SDEVC002',
            'customerReferences' => [
                'shipmentReference' => 'shipmentReference',
                'costCenter'        => 'costCenter',
            ],
        ];
        $item3Data = [
            'barcode'            => '3SDEVC003',
            'customerReferences' => [
                'shipmentReference' => 'shipmentReference',
                'costCenter'        => 'costCenter',
            ],
        ];

        $item1 = ShippingItem::fromArray($item1Data);
        $item2 = ShippingItem::fromArray($item2Data);
        $item3 = ShippingItem::fromArray($item3Data);

        $request = (new ReturnShipmentRequest())
            ->addItem($item1)
            ->addItem($item2)
            ->addItem($item3);

        $data = $request->toArray();

        $this->assertCount(3, $data['items']);
        $this->assertEquals($item1Data, $data['items'][0]);
        $this->assertEquals($item2Data, $data['items'][1]);
        $this->assertEquals($item3Data, $data['items'][2]);
    }

    public function testFluentInterfaceAllowsChaining(): void
    {
        $sender = ReturnSender::fromArray([
            'address' => [
                'houseNumber' => '1',
                'postalCode'  => '1234AB',
                'countryIso'  => 'NL',
            ],
            'contact' => [
                'lastName' => 'John',
            ],
        ]);

        $receiver = ReturnReceiver::fromArray([
            'customerNumber' => '11223344',
            'customerCode'   => 'DEVC',
            'address'        => [
                'street'      => 'Street',
                'houseNumber' => '1',
                'postalCode'  => '1234AB',
                'city'        => 'City',
                'countryIso'  => 'NL',
            ],
        ]);

        $labelSettings = LabelSettings::fromArray(['outputType' => 'PDF']);
        $returnOptions = ReturnOptions::fromArray(['returnPeriod' => 0, 'valuableReturn' => true]);

        $item = ShippingItem::fromArray([
            'barcode'            => '3SDEVC123',
            'customerReferences' => ['reference' => 'REF-123'],
        ]);

        $request = (new ReturnShipmentRequest())
            ->withSender($sender)
            ->withReceiver($receiver)
            ->withLabelSettings($labelSettings)
            ->withReturnOptions($returnOptions)
            ->addItem($item);

        $data = $request->toArray();

        $this->assertArrayHasKey('sender', $data);
        $this->assertArrayHasKey('receiver', $data);
        $this->assertArrayHasKey('labelSettings', $data);
        $this->assertArrayHasKey('returnOptions', $data);
        $this->assertArrayHasKey('items', $data);
        $this->assertCount(1, $data['items']);
    }

    public function testFromArrayCreatesRequestFromArrayData(): void
    {
        $data = [
            'sender'        => [
                'name'    => 'John Doe',
                'contact' => [
                    'lastName' => 'John',
                ],
                'address' => [
                    'street'      => 'Main Street',
                    'houseNumber' => '123',
                    'postalCode'  => '1234AB',
                    'city'        => 'Amsterdam',
                    'countryIso' => 'NL',
                ],
            ],
            'receiver'      => [
                'customerNumber' => '11223344',
                'customerCode'   => 'DEVC',
                'address'        => [
                    'street'      => 'Waldorpstraat',
                    'houseNumber' => '3',
                    'postalCode'  => '2521CA',
                    'city'        => 'Den Haag',
                    'countryIso' => 'NL',
                ],
            ],
            'labelSettings' => [
                'outputType' => 'PDF',
                'labelType'  => 'RETURN',
            ],
            'returnOptions' => [
                'returnDate' => '2025-11-15',
            ],
            'items'         => [
                [
                    'barcode'            => '3SDEVC001',
                    'customerReferences' => [
                        'shipmentReference' => 'shipmentReference',
                        'costCenter'        => 'costCenter',
                    ],
                ],
            ],
        ];

        $request = ReturnShipmentRequest::fromArray($data);

        $this->assertInstanceOf(ReturnShipmentRequest::class, $request);
        $this->assertIsArray($request->toArray());
    }

    public function testFromArrayHandlesPartialData(): void
    {
        $data = [
            'labelSettings' => ['outputType' => 'PDF'],
        ];

        $request = ReturnShipmentRequest::fromArray($data);

        $this->assertInstanceOf(ReturnShipmentRequest::class, $request);
    }

    public function testFromArrayHandlesEmptyArray(): void
    {
        $request = ReturnShipmentRequest::fromArray([]);

        $this->assertInstanceOf(ReturnShipmentRequest::class, $request);
        $this->assertEmpty($request->toArray());
    }

    public function testFromArrayHandlesMultipleItems(): void
    {
        $data = [
            'items' => [
                [
                    'barcode'            => '3SDEVC001',
                    'customerReferences' => [
                        'shipmentReference' => 'shipmentReference',
                        'costCenter'        => 'costCenter',
                    ],
                ],
                [
                    'barcode'            => '3SDEVC002',
                    'customerReferences' => [
                        'shipmentReference' => 'shipmentReference',
                        'costCenter'        => 'costCenter',
                    ],
                ],
                [
                    'barcode'            => '3SDEVC003',
                    'customerReferences' => [
                        'shipmentReference' => 'shipmentReference',
                        'costCenter'        => 'costCenter',
                    ],
                ],
            ],
        ];

        $request = ReturnShipmentRequest::fromArray($data);

        $this->assertInstanceOf(ReturnShipmentRequest::class, $request);
    }

    public function testToArrayReturnsImmutableCopy(): void
    {
        $request = (new ReturnShipmentRequest())->withLabelSettings(new LabelSettings());

        $data1 = $request->toArray();
        $data2 = $request->toArray();

        $this->assertSame($data1, $data2);
    }

    public function testImplementsDataInterface(): void
    {
        $request = new ReturnShipmentRequest();

        $this->assertInstanceOf(RequestPayloadInterface::class, $request);
    }
}

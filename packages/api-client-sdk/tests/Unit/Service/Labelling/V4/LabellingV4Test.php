<?php

namespace Tests\Unit\Service\Labelling\V4;

use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\MockObject\MockObject;
use Postnl\Sdk\Enums\HttpHeader;
use Postnl\Sdk\Enums\HttpMethod;
use Postnl\Sdk\Service\Labelling\V4\LabellingV4;
use Postnl\Sdk\Service\Labelling\V4\Response\LabellingResponse;
use Postnl\Sdk\Service\ReturnShipment\V4\Request\ReturnShipmentRequest;
use Postnl\Sdk\Transport\HttpTransport;
use Tests\Feature\AbstractTestCase;

final class LabellingV4Test extends AbstractTestCase
{
    private HttpTransport&MockObject $httpTransportMock;

    private LabellingV4 $labelling;

    private const BARCODE_A   = '3SDEVC330399657';
    private const BARCODE_B = '3SDEVC330399659';

    /** @var array<string,mixed> */
    private const CORRECT_RETURN_PAYLOAD = [
        'items' => [
            [
                'shipmentReference' => 'shipmentReference_A',
                'label'             => [
                    'content'    => 'XYZ123ABC456DEF789...',
                    'outputType' => 'PDF',
                    'labelType'  => 'New Return Label',
                ],
                'barcode'           => self::BARCODE_A,
                'productService'    => [
                    'productData' => 'Express Returns',
                    'services'    => [
                        'Drop-off Label on request',
                    ],
                ],
            ],
            [
                'shipmentReference' => 'shipmentReference_B',
                'label'             => [
                    'content'    => 'ABCDEF987654321XYZ...',
                    'outputType' => 'PNG',
                    'labelType'  => 'New Return Label 2',
                ],
                'barcode'           => self::BARCODE_B,
                'productService'    => [
                    'productData' => 'Priority Returns',
                    'services'    => [
                        'Email Label',
                    ],
                ],
            ],
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->httpTransportMock = $this->createMock(HttpTransport::class);
        $this->labelling = new LabellingV4($this->httpTransportMock);
    }

    public function testRequestLabelMakesCorrectHttpRequest(): void
    {
        $payload = new ReturnShipmentRequest();

        $responseBody = json_encode(self::CORRECT_RETURN_PAYLOAD, JSON_THROW_ON_ERROR);

        $response = new Response(
            200,
            ['Content-Type' => HttpHeader::CONTENT_TYPE->commonValue()],
            $responseBody
        );

        $this->httpTransportMock->expects($this->once())
            ->method('request')
            ->with(
                HttpMethod::POST,
                '/shipment/delivery/v4/label',
                $this->callback(function (array $options) {
                    return isset($options['json']);
                })
            )
            ->willReturn($response);

        $result = $this->labelling->requestLabel($payload);

        $this->assertInstanceOf(LabellingResponse::class, $result);
        $this->assertEquals(200, $result->statusCode());
    }

    public function testRequestLabelReturnsValidLabellingResponse(): void
    {
        $payload = new ReturnShipmentRequest();

        $responseBody = json_encode(self::CORRECT_RETURN_PAYLOAD, JSON_THROW_ON_ERROR);

        $response = new Response(
            200,
            ['Content-Type' => HttpHeader::CONTENT_TYPE->commonValue()],
            $responseBody
        );

        $this->httpTransportMock->expects($this->once())
            ->method('request')
            ->willReturn($response);

        $result = $this->labelling->requestLabel($payload);

        $this->assertInstanceOf(LabellingResponse::class, $result);

        $collection = $result->collection();
        $this->assertCount(2, $collection);
        $this->assertEquals('shipmentReference_A', $collection->first()->shipmentReference);
        $this->assertEquals(self::BARCODE_A, $collection->first()->barcode);
    }

    public function testRequestLabelWithMultipleItems(): void
    {
        $payload = new ReturnShipmentRequest();
        $responseBody = json_encode(self::CORRECT_RETURN_PAYLOAD, JSON_THROW_ON_ERROR);

        $response = new Response(
            200,
            ['Content-Type' => HttpHeader::CONTENT_TYPE->commonValue()],
            $responseBody
        );

        $this->httpTransportMock->expects($this->once())
            ->method('request')
            ->willReturn($response);

        $result = $this->labelling->requestLabel($payload);
        $collection = $result->collection();

        $this->assertCount(2, $collection);
        $this->assertEquals('shipmentReference_A', $collection->get(0)->shipmentReference);
        $this->assertEquals('shipmentReference_B', $collection->get(1)->shipmentReference);
    }

    public function testRequestLabelWithEmptyItemsArray(): void
    {
        $payload = new ReturnShipmentRequest();

        $responseBody = json_encode(['items' => []], JSON_THROW_ON_ERROR);

        $response = new Response(
            200,
            ['Content-Type' => HttpHeader::CONTENT_TYPE->commonValue()],
            $responseBody
        );

        $this->httpTransportMock->expects($this->once())
            ->method('request')
            ->willReturn($response);

        $result = $this->labelling->requestLabel($payload);
        $collection = $result->collection();

        $this->assertCount(0, $collection);
        $this->assertTrue($collection->isEmpty());
    }

    public function testRequestLabelPassesCorrectPayloadToHttpTransport(): void
    {
        $payload = new ReturnShipmentRequest();

        $responseBody = json_encode(self::CORRECT_RETURN_PAYLOAD, JSON_THROW_ON_ERROR);

        $response = new Response(
            200,
            ['Content-Type' => HttpHeader::CONTENT_TYPE->commonValue()],
            $responseBody
        );

        $this->httpTransportMock->expects($this->once())
            ->method('request')
            ->with(
                HttpMethod::POST,
                '/shipment/delivery/v4/label',
                $this->callback(function (array $options) use ($payload) {
                    return isset($options['json'])
                        && $options['json'] === $payload->toArray();
                })
            )
            ->willReturn($response);

        $this->labelling->requestLabel($payload);
    }

    public function testRequestLabelPreservesResponseHeaders(): void
    {
        $payload      = new ReturnShipmentRequest();
        $responseBody = json_encode(self::CORRECT_RETURN_PAYLOAD, JSON_THROW_ON_ERROR);

        $expectedHeaders = [
            'Content-Type'      => [HttpHeader::CONTENT_TYPE->commonValue()],
            'X-Request-Id'      => ['test-request-id-123'],
            'X-RateLimit-Limit' => ['100'],
        ];

        $response = new Response(
            200,
            $expectedHeaders,
            $responseBody
        );

        $this->httpTransportMock->expects($this->once())
            ->method('request')
            ->willReturn($response);

        $returnResponse = $this->labelling->requestLabel($payload);

        $this->assertEquals(
            [HttpHeader::CONTENT_TYPE->commonValue()],
            $returnResponse->getResponse()->getHeader('Content-Type')
        );
        $this->assertEquals(['test-request-id-123'], $returnResponse->getResponse()->getHeader('X-Request-Id'));
        $this->assertEquals(['100'], $returnResponse->getResponse()->getHeader('X-RateLimit-Limit'));
    }
}

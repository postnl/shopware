<?php

declare(strict_types=1);

namespace Tests\Unit\Service\ReturnShipment\V4;

use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\MockObject\MockObject;
use Postnl\Sdk\Enums\HttpHeader;
use Postnl\Sdk\Enums\HttpMethod;
use Postnl\Sdk\Service\ReturnShipment\V4\Request\ReturnShipmentRequest;
use Postnl\Sdk\Service\ReturnShipment\V4\Response\GenerateReturnResponse;
use Postnl\Sdk\Service\ReturnShipment\V4\ReturnShipmentV4;
use Postnl\Sdk\Transport\HttpTransport;
use Tests\Feature\AbstractTestCase;

final class ReturnShipmentV4Test extends AbstractTestCase
{
    private HttpTransport&MockObject $httpTransportMock;

    private ReturnShipmentV4 $returnShipment;

    private const BARCODE   = '3SDEVC330399651';
    private const BARCODE_2 = '3SDEVC330399652';

    /** @var array<string,mixed> */
    private const GOLDEN_RETURN_PAYLOAD = [
        'items' => [
            [
                'shipmentReference' => 'shipmentReference_1',
                'label'             => [
                    'content'    => 'JVBERi0xLjMKJeLjz0aCAxNTY5Cj4+CnN0cmVhbQp4OQwLy8QIAlmL/n9lNRtT2fda04wgM',
                    'outputType' => 'PDF',
                    'labelType'  => 'Return Label',
                ],
                'barcode'           => self::BARCODE,
                'productService'    => [
                    'productData' => 'Returns Homedress',
                    'services'    => [
                        'Online Label on request',
                    ],
                ],
            ],
            [
                'shipmentReference' => 'shipmentReference_2',
                'label'             => [
                    'content'    => 'JVBERCnN0cmVhbQp4OQwLy8QIAlmLi0xLjMKJeLjz0aCAxNTY5Cj4+/n9lNRtT2fda04wgM',
                    'outputType' => 'ZPL',
                    'labelType'  => 'Return Label 2',
                ],
                'barcode'           => self::BARCODE_2,
                'productService'    => [
                    'productData' => 'Returns',
                    'services'    => [
                        'In-box Label on request',
                    ],
                ],
            ],
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->httpTransportMock = $this->createMock(HttpTransport::class);
        $this->returnShipment = new ReturnShipmentV4($this->httpTransportMock);
    }

    public function testGenerateReturnMakesCorrectHttpRequest(): void
    {
        $payload = new ReturnShipmentRequest();

        $responseBody = json_encode(self::GOLDEN_RETURN_PAYLOAD, JSON_THROW_ON_ERROR);

        $response = new Response(
            200,
            ['Content-Type' => HttpHeader::CONTENT_TYPE->commonValue()],
            $responseBody
        );

        $this->httpTransportMock->expects($this->once())
            ->method('request')
            ->with(
                HttpMethod::POST,
                '/shipment/delivery/v4/return/generate',
                $this->callback(function (array $options) {
                    return isset($options['json']);
                })
            )
            ->willReturn($response);

        $result = $this->returnShipment->generateReturn($payload);

        $this->assertInstanceOf(GenerateReturnResponse::class, $result);
        $this->assertEquals(200, $result->statusCode());
    }

    public function testGenerateReturnReturnsValidResponse(): void
    {
        $payload = new ReturnShipmentRequest();

        $responseBody = json_encode(self::GOLDEN_RETURN_PAYLOAD, JSON_THROW_ON_ERROR);

        $response = new Response(
            200,
            ['Content-Type' => HttpHeader::CONTENT_TYPE->commonValue()],
            $responseBody
        );

        $this->httpTransportMock->expects($this->once())
            ->method('request')
            ->willReturn($response);

        $result = $this->returnShipment->generateReturn($payload);

        $this->assertInstanceOf(GenerateReturnResponse::class, $result);

        $collection = $result->collection();
        $this->assertCount(2, $collection);
        $this->assertEquals('shipmentReference_1', $collection->first()->shipmentReference);
        $this->assertEquals(self::BARCODE, $collection->first()->barcode);
    }

    public function testGenerateReturnWithMultipleItems(): void
    {
        $payload = new ReturnShipmentRequest();
        $responseBody = json_encode(self::GOLDEN_RETURN_PAYLOAD, JSON_THROW_ON_ERROR);

        $response = new Response(
            200,
            ['Content-Type' => HttpHeader::CONTENT_TYPE->commonValue()],
            $responseBody
        );

        $this->httpTransportMock->expects($this->once())
            ->method('request')
            ->willReturn($response);

        $result = $this->returnShipment->generateReturn($payload);
        $collection = $result->collection();

        $this->assertCount(2, $collection);
        $this->assertEquals('shipmentReference_1', $collection->get(0)->shipmentReference);
        $this->assertEquals('shipmentReference_2', $collection->get(1)->shipmentReference);
    }

    public function testGenerateReturnWithEmptyItemsArray(): void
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

        $result = $this->returnShipment->generateReturn($payload);
        $collection = $result->collection();

        $this->assertCount(0, $collection);
        $this->assertTrue($collection->isEmpty());
    }

    public function testGenerateReturnPassesCorrectPayloadToHttpTransport(): void
    {
        $payload = new ReturnShipmentRequest();

        $responseBody = json_encode(self::GOLDEN_RETURN_PAYLOAD, JSON_THROW_ON_ERROR);

        $response = new Response(
            200,
            ['Content-Type' => HttpHeader::CONTENT_TYPE->commonValue()],
            $responseBody
        );

        $this->httpTransportMock->expects($this->once())
            ->method('request')
            ->with(
                HttpMethod::POST,
                '/shipment/delivery/v4/return/generate',
                $this->callback(function (array $options) use ($payload) {
                    return isset($options['json'])
                        && $options['json'] === $payload->toArray();
                })
            )
            ->willReturn($response);

        $this->returnShipment->generateReturn($payload);
    }

    public function testGenerateReturnPreservesResponseHeaders(): void
    {
        $payload      = new ReturnShipmentRequest();
        $responseBody = json_encode(self::GOLDEN_RETURN_PAYLOAD, JSON_THROW_ON_ERROR);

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

        $returnResponse = $this->returnShipment->generateReturn($payload);

        $this->assertEquals(
            [HttpHeader::CONTENT_TYPE->commonValue()],
            $returnResponse->getResponse()->getHeader('Content-Type')
        );
        $this->assertEquals(['test-request-id-123'], $returnResponse->getResponse()->getHeader('X-Request-Id'));
        $this->assertEquals(['100'], $returnResponse->getResponse()->getHeader('X-RateLimit-Limit'));
    }
}

<?php

declare(strict_types=1);

namespace Tests\Unit\Service\ReturnShipment\V4\Response;

use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Postnl\Sdk\Client\AbstractApiResponse;
use Postnl\Sdk\Enums\HttpHeader as HttpHeaderEnum;
use Postnl\Sdk\ResponseData\V4\ShippingItemsCollection;
use Postnl\Sdk\Service\ReturnShipment\V4\Response\GenerateReturnResponse;

final class GenerateReturnResponseTest extends TestCase
{
    public function testCollectionReturnsShippingItemsCollection(): void
    {
        $responseBody = json_encode([
            'items' => [
                [
                    'shipmentReference' => 'REF-12345',
                    'barcode'           => '3SDEVC123456789',
                    'label'             => [
                        'content'    => 'JVBERi0xLjQKJeLjz9MK...',
                        'outputType' => 'PDF',
                        'labelType'  => 'RETURN',
                    ],
                    'productService'    => [
                        'productData' => '4940',
                        'services'    => [],
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $psrResponse = new Response(
            200,
            ['Content-Type' => HttpHeaderEnum::CONTENT_TYPE->commonValue()],
            $responseBody
        );

        $response = new GenerateReturnResponse($psrResponse);
        $collection = $response->collection();

        $this->assertInstanceOf(ShippingItemsCollection::class, $collection);
        $this->assertCount(1, $collection);
    }

    public function testCollectionReturnsEmptyCollectionWhenNoItems(): void
    {
        $responseBody = json_encode(['items' => []], JSON_THROW_ON_ERROR);

        $psrResponse = new Response(
            200,
            ['Content-Type' => HttpHeaderEnum::CONTENT_TYPE->commonValue()],
            $responseBody
        );

        $response = new GenerateReturnResponse($psrResponse);
        $collection = $response->collection();

        $this->assertInstanceOf(ShippingItemsCollection::class, $collection);
        $this->assertCount(0, $collection);
        $this->assertTrue($collection->isEmpty());
    }

    public function testCollectionReturnsEmptyCollectionWhenItemsKeyMissing(): void
    {
        $responseBody = json_encode(['data' => []], JSON_THROW_ON_ERROR);

        $psrResponse = new Response(
            200,
            ['Content-Type' => HttpHeaderEnum::CONTENT_TYPE->commonValue()],
            $responseBody
        );

        $response = new GenerateReturnResponse($psrResponse);
        $collection = $response->collection();

        $this->assertInstanceOf(ShippingItemsCollection::class, $collection);
        $this->assertCount(0, $collection);
    }

    public function testCollectionHandlesMultipleItems(): void
    {
        $responseBody = json_encode([
            'items' => [
                [
                    'shipmentReference' => 'REF-001',
                    'barcode'           => '3SDEVC111111111',
                    'label'             => [
                        'content'    => 'label1',
                        'outputType' => 'PDF',
                        'labelType'  => 'RETURN',
                    ],
                    'productService'    => [
                        'productData' => '4940',
                        'services'    => [],
                    ],
                ],
                [
                    'shipmentReference' => 'REF-002',
                    'barcode'           => '3SDEVC222222222',
                    'label'             => [
                        'content'    => 'label2',
                        'outputType' => 'PDF',
                        'labelType'  => 'RETURN',
                    ],
                    'productService'    => [
                        'productData' => '4940',
                        'services'    => ['001'],
                    ],
                ],
                [
                    'shipmentReference' => 'REF-003',
                    'barcode'           => '3SDEVC333333333',
                    'label'             => [
                        'content'    => 'label3',
                        'outputType' => 'PDF',
                        'labelType'  => 'RETURN',
                    ],
                    'productService'    => [
                        'productData' => '4940',
                        'services'    => ['001', '002'],
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $psrResponse = new Response(
            200,
            ['Content-Type' => HttpHeaderEnum::CONTENT_TYPE->commonValue()],
            $responseBody
        );

        $response = new GenerateReturnResponse($psrResponse);
        $collection = $response->collection();

        $this->assertCount(3, $collection);
        $this->assertEquals('REF-001', $collection->get(0)->shipmentReference);
        $this->assertEquals('REF-002', $collection->get(1)->shipmentReference);
        $this->assertEquals('REF-003', $collection->get(2)->shipmentReference);
    }

    public function testCollectionPreservesItemData(): void
    {
        $expectedReference = 'REF-PRESERVE-TEST';
        $expectedBarcode = '3SDEVC999999999';
        $expectedLabelContent = 'JVBERi0xLjQKJeLjz9MK...';
        $expectedProductData = '4940';

        $responseBody = json_encode([
            'items' => [
                [
                    'shipmentReference' => $expectedReference,
                    'barcode'           => $expectedBarcode,
                    'label'             => [
                        'content'    => $expectedLabelContent,
                        'outputType' => 'PDF',
                        'labelType'  => 'RETURN',
                    ],
                    'productService'    => [
                        'productData' => $expectedProductData,
                        'services'    => ['001', '002'],
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $psrResponse = new Response(
            200,
            ['Content-Type' => HttpHeaderEnum::CONTENT_TYPE->commonValue()],
            $responseBody
        );

        $response = new GenerateReturnResponse($psrResponse);
        $collection = $response->collection();
        $firstItem = $collection->first();

        $this->assertEquals($expectedReference, $firstItem->shipmentReference);
        $this->assertEquals($expectedBarcode, $firstItem->barcode);
        $this->assertEquals($expectedLabelContent, $firstItem->label->content);
        $this->assertEquals('PDF', $firstItem->label->outputType);
        $this->assertEquals('RETURN', $firstItem->label->labelType);
        $this->assertEquals($expectedProductData, $firstItem->productService->productData);
        $this->assertEquals(['001', '002'], $firstItem->productService->services);
    }

    public function testExtendsAbstractApiResponse(): void
    {
        $responseBody = json_encode(['items' => []], JSON_THROW_ON_ERROR);

        $psrResponse = new Response(
            200,
            ['Content-Type' => HttpHeaderEnum::CONTENT_TYPE->commonValue()],
            $responseBody
        );

        $response = new GenerateReturnResponse($psrResponse);

        $this->assertInstanceOf(AbstractApiResponse::class, $response);
    }

    public function testInheritsStatusCodeFromPsrResponse(): void
    {
        $responseBody = json_encode(['items' => []], JSON_THROW_ON_ERROR);

        $psrResponse = new Response(
            201,
            ['Content-Type' => HttpHeaderEnum::CONTENT_TYPE->commonValue()],
            $responseBody
        );

        $response = new GenerateReturnResponse($psrResponse);

        $this->assertEquals(201, $response->statusCode());
    }

    public function testInheritsHeadersFromPsrResponse(): void
    {
        $responseBody = json_encode(['items' => []], JSON_THROW_ON_ERROR);

        $psrResponse = new Response(
            200,
            [
                'Content-Type' => HttpHeaderEnum::CONTENT_TYPE->commonValue(),
                'X-Request-Id' => 'test-id-123',
                'X-RateLimit-Limit' => '100',
            ],
            $responseBody
        );

        $response = new GenerateReturnResponse($psrResponse);

        $this->assertEquals(
            [HttpHeaderEnum::CONTENT_TYPE->commonValue()],
            $response->getResponse()->getHeader('Content-Type')
        );
        $this->assertEquals(['test-id-123'], $response->getResponse()->getHeader('X-Request-Id'));
        $this->assertEquals(['100'], $response->getResponse()->getHeader('X-RateLimit-Limit'));
    }

    public function testCollectionCanBeCalledMultipleTimes(): void
    {
        $responseBody = json_encode([
            'items' => [
                [
                    'shipmentReference' => 'REF-12345',
                    'barcode'           => '3SDEVC123456789',
                    'label'             => [
                        'content'    => 'content',
                        'outputType' => 'PDF',
                        'labelType'  => 'RETURN',
                    ],
                    'productService'    => [
                        'productData' => '4940',
                        'services'    => [],
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $psrResponse = new Response(
            200,
            ['Content-Type' => HttpHeaderEnum::CONTENT_TYPE->commonValue()],
            $responseBody
        );

        $response = new GenerateReturnResponse($psrResponse);

        $collection1 = $response->collection();
        $collection2 = $response->collection();

        $this->assertCount(1, $collection1);
        $this->assertCount(1, $collection2);
        $this->assertEquals($collection1->first()->shipmentReference, $collection2->first()->shipmentReference);
    }

    public function testToArrayReturnsDecodedResponseBody(): void
    {
        $expectedData = [
            'items' => [
                [
                    'shipmentReference' => 'REF-12345',
                    'barcode' => '3SDEVC123456789',
                    'label' => [
                        'content' => 'content',
                        'outputType' => 'PDF',
                        'labelType' => 'RETURN',
                    ],
                    'productService' => [
                        'productData' => '4940',
                        'services' => [],
                    ],
                ],
            ],
        ];

        $responseBody = json_encode($expectedData, JSON_THROW_ON_ERROR);

        $psrResponse = new Response(
            200,
            ['Content-Type' => HttpHeaderEnum::CONTENT_TYPE->commonValue()],
            $responseBody
        );

        $response = new GenerateReturnResponse($psrResponse);

        $this->assertEquals($expectedData, $response->toArray());
    }
}

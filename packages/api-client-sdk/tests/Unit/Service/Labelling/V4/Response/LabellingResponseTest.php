<?php

namespace Tests\Unit\Service\Labelling\V4\Response;

use GuzzleHttp\Psr7\Response;
use Postnl\Sdk\Client\AbstractApiResponse;
use Postnl\Sdk\Enums\HttpHeader as HttpHeaderEnum;
use Postnl\Sdk\ResponseData\V4\ShippingItemsCollection;
use Postnl\Sdk\Service\Labelling\V4\Response\LabellingResponse;
use Tests\Feature\AbstractTestCase;

final class LabellingResponseTest extends AbstractTestCase
{
    public function testReturnsLabellingResponseCollection(): void
    {
        $responseBody = json_encode([
            'items' => [
                [
                    'shipmentReference' => 'REF-98765',
                    'barcode'           => '3SDEVC987653451',
                    'label'             => [
                        'content'    => 'ABCDEF1234567890...',
                        'outputType' => 'DOCK',
                        'labelType'  => 'LABEL',
                    ],
                    'productService'    => [
                        'productData' => '4955',
                        'services'    => ['010'],
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $psrResponse = new Response(
            200,
            ['Content-Type' => HttpHeaderEnum::CONTENT_TYPE->commonValue()],
            $responseBody
        );

        $response = new LabellingResponse($psrResponse);
        $collection = $response->collection();

        $this->assertInstanceOf(ShippingItemsCollection::class, $collection);
        $this->assertCount(1, $collection);
    }

    public function testLabellingResponseReturnsEmptyCollectionWhenNoItems(): void
    {
        $responseBody = json_encode(['items' => []], JSON_THROW_ON_ERROR);

        $psrResponse = new Response(
            200,
            ['Content-Type' => HttpHeaderEnum::CONTENT_TYPE->commonValue()],
            $responseBody
        );

        $response = new LabellingResponse($psrResponse);
        $collection = $response->collection();

        $this->assertInstanceOf(ShippingItemsCollection::class, $collection);
        $this->assertCount(0, $collection);
        $this->assertTrue($collection->isEmpty());
    }

    public function testLabellingResponseReturnsEmptyCollectionWhenItemsKeyMissing(): void
    {
        $responseBody = json_encode(['data' => []], JSON_THROW_ON_ERROR);

        $psrResponse = new Response(
            200,
            ['Content-Type' => HttpHeaderEnum::CONTENT_TYPE->commonValue()],
            $responseBody
        );

        $response = new LabellingResponse($psrResponse);
        $collection = $response->collection();

        $this->assertInstanceOf(ShippingItemsCollection::class, $collection);
        $this->assertCount(0, $collection);
    }

    public function testLabellingResponseCollectionHandlesMultipleItems(): void
    {
        $responseBody = json_encode([
            'items' => [
                [
                    'shipmentReference' => 'REF-101',
                    'barcode'           => '3SDEVC444444444',
                    'label'             => [
                        'content'    => 'labelX',
                        'outputType' => 'DOCK',
                        'labelType'  => 'LABEL',
                    ],
                    'productService'    => [
                        'productData' => '4950',
                        'services'    => ['050'],
                    ],
                ],
                [
                    'shipmentReference' => 'REF-102',
                    'barcode'           => '3SDEVC555555555',
                    'label'             => [
                        'content'    => 'labelY',
                        'outputType' => 'DOCK',
                        'labelType'  => 'LABEL',
                    ],
                    'productService'    => [
                        'productData' => '4951',
                        'services'    => ['051', '052'],
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $httpResponse = new Response(
            200,
            ['Content-Type' => HttpHeaderEnum::CONTENT_TYPE->commonValue()],
            $responseBody
        );

        $labellingResponse = new LabellingResponse($httpResponse);
        $itemsCollection = $labellingResponse->collection();

        $this->assertCount(2, $itemsCollection);
        $this->assertEquals('REF-101', $itemsCollection->get(0)->shipmentReference);
        $this->assertEquals('REF-102', $itemsCollection->get(1)->shipmentReference);
    }

    public function testLabellingResponseCollectionReturnsExpectedItemAttributes(): void
    {
        $shipmentReference = 'REF-NEW-TEST';
        $barcode = '3SDEVC888888888';
        $labelContent = 'XYZ123ABC456DEF...';
        $productData = '4950';

        $jsonResponseBody = json_encode([
            'items' => [
                [
                    'shipmentReference' => $shipmentReference,
                    'barcode'           => $barcode,
                    'label'             => [
                        'content'    => $labelContent,
                        'outputType' => 'DOCK',
                        'labelType'  => 'LABEL',
                    ],
                    'productService'    => [
                        'productData' => $productData,
                        'services'    => ['050', '051'],
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $httpResponse = new Response(
            200,
            ['Content-Type' => HttpHeaderEnum::CONTENT_TYPE->commonValue()],
            $jsonResponseBody
        );

        $labellingResponse = new LabellingResponse($httpResponse);
        $itemsCollection = $labellingResponse->collection();
        $item = $itemsCollection->first();

        $this->assertEquals($shipmentReference, $item->shipmentReference);
        $this->assertEquals($barcode, $item->barcode);
        $this->assertEquals($labelContent, $item->label->content);
        $this->assertEquals('DOCK', $item->label->outputType);
        $this->assertEquals('LABEL', $item->label->labelType);
        $this->assertEquals($productData, $item->productService->productData);
        $this->assertEquals(['050', '051'], $item->productService->services);
    }

    public function testLabellingResponseExtendsAbstractApiResponse(): void
    {
        $responseBody = json_encode(['items' => []], JSON_THROW_ON_ERROR);

        $psrResponse = new Response(
            200,
            ['Content-Type' => HttpHeaderEnum::CONTENT_TYPE->commonValue()],
            $responseBody
        );

        $response = new LabellingResponse($psrResponse);

        $this->assertInstanceOf(AbstractApiResponse::class, $response);
    }

    public function testLabellingResponseInheritsStatusCodeFromPsrResponse(): void
    {
        $responseBody = json_encode(['items' => []], JSON_THROW_ON_ERROR);

        $psrResponse = new Response(
            201,
            ['Content-Type' => HttpHeaderEnum::CONTENT_TYPE->commonValue()],
            $responseBody
        );

        $response = new LabellingResponse($psrResponse);

        $this->assertEquals(201, $response->statusCode());
    }

    public function testLabellingResponseInheritsHeadersFromPsrResponse(): void
    {
        $responseBody = json_encode(['items' => []], JSON_THROW_ON_ERROR);

        $psrResponse = new Response(
            200,
            [
                'Content-Type' => HttpHeaderEnum::CONTENT_TYPE->commonValue(),
                'X-Request-Id' => 'test-id',
                'X-RateLimit-Limit' => '200',
            ],
            $responseBody
        );

        $response = new LabellingResponse($psrResponse);

        $this->assertEquals(
            [HttpHeaderEnum::CONTENT_TYPE->commonValue()],
            $response->getResponse()->getHeader('Content-Type')
        );
        $this->assertEquals(['test-id'], $response->getResponse()->getHeader('X-Request-Id'));
        $this->assertEquals(['200'], $response->getResponse()->getHeader('X-RateLimit-Limit'));
    }

    public function testCollectionReturnsSameResultOnRepeatedCalls(): void
    {
        $responseBody = json_encode([
            'items' => [
                [
                    'shipmentReference' => 'REF-67890',
                    'barcode'           => '3SDEVC123654321',
                    'label'             => [
                        'content'    => 'differentContent',
                        'outputType' => 'DOCK',
                        'labelType'  => 'LABEL',
                    ],
                    'productService'    => [
                        'productData' => '4951',
                        'services'    => ['010'],
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $psrResponse = new Response(
            200,
            ['Content-Type' => HttpHeaderEnum::CONTENT_TYPE->commonValue()],
            $responseBody
        );

        $response = new LabellingResponse($psrResponse);

        $collection1 = $response->collection();
        $collection2 = $response->collection();

        $this->assertCount(1, $collection1);
        $this->assertCount(1, $collection2);
        $this->assertEquals($collection1->first()->shipmentReference, $collection2->first()->shipmentReference);
    }

    public function testToArrayDecodesResponseBodyCorrectly(): void
    {
        $expectedData = [
            'items' => [
                [
                    'shipmentReference' => 'REF-54321',
                    'barcode' => '3SDEVC987654908',
                    'label' => [
                        'content' => 'anotherContent',
                        'outputType' => 'DOCK',
                        'labelType' => 'LABEL',
                    ],
                    'productService' => [
                        'productData' => '4951',
                        'services' => ['005'],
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

        $response = new LabellingResponse($psrResponse);

        $this->assertEquals($expectedData, $response->toArray());
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature\Return;

use Postnl\Sdk\Enums\HttpHeader;
use Postnl\Sdk\Middlewares\ApiKeyAuthMiddleware;
use Postnl\Sdk\Middlewares\TraceIdMiddleware;
use Postnl\Sdk\RequestData\V4\Address;
use Postnl\Sdk\RequestData\V4\Contact;
use Postnl\Sdk\RequestData\V4\CustomerReferences;
use Postnl\Sdk\RequestData\V4\LabelSettings;
use Postnl\Sdk\RequestData\V4\ReturnOptions;
use Postnl\Sdk\RequestData\V4\ReturnReceiver;
use Postnl\Sdk\RequestData\V4\ReturnSender;
use Postnl\Sdk\RequestData\V4\ShippingItem;
use Postnl\Sdk\Service\ReturnShipment\V4\Request\ReturnShipmentRequest;
use Tests\Feature\AbstractTestCase;
use GuzzleHttp\Psr7\Response;
use Postnl\Sdk\Client\Postnl;
use Postnl\Sdk\Config\ClientConfig;
use Postnl\Sdk\Enums\Version;
use Tests\Feature\TestClientBuilder;

class ShipmentReturnGenerationTest extends AbstractTestCase
{
    private ReturnShipmentRequest $builder;
    private ClientConfig $clientConfig;

    /**
     * @var array<array<string, mixed>>
     */
    private array $history = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->history      = [];
        $this->clientConfig = new ClientConfig(apiKey: 'api-key', isSandbox: true);

        $this->builder = new ReturnShipmentRequest();
        $this->builder
            ->withSender(
                sender: new ReturnSender(
                    address: new Address(houseNumber: '3', postalCode: '2532 CA', countryIso: 'NL'),
                    contact: new Contact(
                        lastName: 'Verzender'
                    )
                )
            )
            ->withReceiver(
                new ReturnReceiver(
                    customerNumber: '11223344',
                    customerCode: 'DEVC',
                    address: new Address(houseNumber: '2', postalCode: '2352 CA', countryIso: 'NL'),
                )
            )
            ->withLabelSettings(new LabelSettings())
            ->withReturnOptions(new ReturnOptions())
            ->addItem(
                new ShippingItem(
                    barcode: '3SDEVC123456789',
                    customerReferences: new CustomerReferences()
                )
            );
    }

    public function testShipmentReturnGenerationReturnsSuccess(): void
    {
        $client = TestClientBuilder::create()
            ->withQueue([
                new Response(
                    200,
                    ['Content-Type' => HttpHeader::CONTENT_TYPE->commonValue()],
                    '{"successFulBarcodes":[]}'
                ),
            ])
            ->withHistoryContainer($this->history)
            ->build();

        $postNl = new Postnl(config: $this->clientConfig, httpClient: $client);
        $actualResponse = $postNl->returnShipment(Version::V4)->generateReturn($this->builder);

        $this->assertSame(200, $actualResponse->statusCode());
        $this->assertArrayHasKey('successFulBarcodes', $actualResponse->toArray());

        $this->assertStringStartsWith(ClientConfig::SANDBOX_BASE_URI, (string) $this->history[0]['request']->getUri());
    }

    public function testActivateParcelReturnSendsCorrectRequest(): void
    {
        $client = TestClientBuilder::create()
            ->withQueue([
                new Response(
                    200,
                    ['Content-Type' => HttpHeader::CONTENT_TYPE->commonValue()],
                    '{"successFulBarcodes":[]}'
                ),
            ])
            ->unshiftMiddleware((new ApiKeyAuthMiddleware($this->clientConfig))->create(), TraceIdMiddleware::NAME)
            ->withHistoryContainer($this->history)
            ->build();

        $postNl = new Postnl(config: $this->clientConfig, httpClient: $client);
        $postNl->returnShipment(Version::V4)->generateReturn($this->builder);

        $this->assertCount(1, $this->history);

        $request = $this->history[0]['request'];
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame('/shipment/delivery/v4/return/generate', $request->getUri()->getPath());
        $this->assertSame('application/json', $request->getHeaderLine('Content-Type'));
        $this->assertSame('api-key', $request->getHeaderLine(HttpHeader::API_KEY->value));

        $body = (string) $request->getBody();
        $payload = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

        $this->assertArrayHasKey('sender', $payload);
        $this->assertArrayHasKey('receiver', $payload);
        $this->assertArrayHasKey('labelSettings', $payload);
        $this->assertArrayHasKey('returnOptions', $payload);
        $this->assertArrayHasKey('items', $payload);
        $this->assertCount(1, $payload['items']);

        $this->assertSame('NL', $payload['sender']['address']['countryIso']);
        $this->assertSame('NL', $payload['receiver']['address']['countryIso']);
        $this->assertSame('3SDEVC123456789', $payload['items'][0]['barcode']);
    }

    public function testGenerateReturnWithMultipleItems(): void
    {
        $client = TestClientBuilder::create()
            ->withQueue([
                new Response(
                    200,
                    ['Content-Type' => HttpHeader::CONTENT_TYPE->commonValue()],
                    '{"successFulBarcodes":[]}'
                ),
            ])
            ->withHistoryContainer($this->history)
            ->build();

        $postNl = new Postnl(config: $this->clientConfig, httpClient: $client);

        $builder = clone $this->builder;
        $builder->addItem(new ShippingItem('3SDEVC987654321', new CustomerReferences()));

        $postNl->returnShipment(Version::V4)->generateReturn($builder);


        $payload = json_decode((string) $this->history[0]['request']->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertCount(2, $payload['items']);
    }
}

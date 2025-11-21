<?php

declare(strict_types=1);

namespace Tests\Feature\Client;

use Postnl\Sdk\Service\ReturnShipment\V4\ReturnShipmentV4;
use Tests\Feature\AbstractTestCase;
use Generator;
use GuzzleHttp\ClientInterface as GuzzleClientInterface;
use LogicException;
use Postnl\Sdk\Client\Postnl;
use Postnl\Sdk\Config\ClientConfig;
use Postnl\Sdk\Enums\Version;
use Postnl\Sdk\Service\Checkout\V1\CheckoutV1;
use Postnl\Sdk\Service\ShipmentDelivery\V4\ShipmentDeliveryV4;
use Psr\Log\NullLogger;

final class PostnlTest extends AbstractTestCase
{
    private Postnl $postNl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->postNl = new Postnl(
            config: new ClientConfig(apiKey: 'api-key', isSandbox: true),
            httpClient: $this->createMock(GuzzleClientInterface::class),
            logger: new NullLogger()
        );
    }

    /**
     * @dataProvider checkoutVersionsProvider
     */
    public function testCheckoutReturnsCheckoutInstanceByVersion(Version $version, string $expectedClass): void
    {
        $checkout = $this->postNl->checkout($version);

        $this->assertInstanceOf(
            $expectedClass,
            $checkout,
            sprintf('Version %s must return a %s instance.', $version->value, $expectedClass)
        );
    }

    public function testCheckoutUnsupportedVersionThrowsException(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessageMatches('/not supported/i');

        $this->postNl->checkout(Version::V4);
    }

    /**
     * @return Generator
     */
    public static function checkoutVersionsProvider(): Generator
    {
        yield [Version::V1, CheckoutV1::class];
    }

    /**
     * @dataProvider returnShipmentVersionProvider
     */
    public function testReturnShipmentReturnsInstanceByVersion(Version $version, string $expectedClass): void
    {
        $service = $this->postNl->returnShipment($version);

        $this->assertInstanceOf(
            $expectedClass,
            $service,
            sprintf('Version %s must return a %s instance.', $version->value, $expectedClass)
        );
    }

    public function testReturnShipmentUnsupportedVersionThrowsException(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessageMatches('/not supported/i');

        $this->postNl->returnShipment(Version::V1);
    }

    /**
     * @return Generator
     */
    public static function returnShipmentVersionProvider(): Generator
    {
        yield [Version::V4, ReturnShipmentV4::class];
    }

    /**
     * @dataProvider shipmentVersionProvider
     */
    public function testShipmentDeliveryReturnsInstanceByVersion(Version $version, string $expectedClass): void
    {
        $service = $this->postNl->shipmentDelivery($version);

        $this->assertInstanceOf(
            $expectedClass,
            $service,
            sprintf('Version %s must return a %s instance.', $version->value, $expectedClass)
        );
    }

    public function testShipmentDeliveryUnsupportedVersionThrowsException(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessageMatches('/not supported/i');

        $this->postNl->returnShipment(Version::V1);
    }

    /**
     * @return Generator
     */
    public static function shipmentVersionProvider(): Generator
    {
        yield [Version::V4, ShipmentDeliveryV4::class];
    }
}

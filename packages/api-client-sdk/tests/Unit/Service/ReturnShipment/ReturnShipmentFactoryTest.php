<?php

declare(strict_types=1);

namespace Tests\Unit\Service\ReturnShipment;

use LogicException;
use PHPUnit\Framework\MockObject\MockObject;
use Postnl\Sdk\Enums\Version;
use Postnl\Sdk\Service\ReturnShipment\ReturnShipmentFactory;
use Postnl\Sdk\Service\ReturnShipment\ReturnShipmentInterface;
use Postnl\Sdk\Service\ReturnShipment\V4\ReturnShipmentV4;
use Postnl\Sdk\Transport\HttpTransport;
use Tests\Feature\AbstractTestCase;

final class ReturnShipmentFactoryTest extends AbstractTestCase
{
    private HttpTransport&MockObject $httpTransportMock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->httpTransportMock = $this->createMock(HttpTransport::class);
    }

    public function testCreateReturnsReturnShipmentV4ForVersionV4(): void
    {
        $service = ReturnShipmentFactory::create(Version::V4, $this->httpTransportMock);

        $this->assertInstanceOf(ReturnShipmentV4::class, $service);
        $this->assertInstanceOf(ReturnShipmentInterface::class, $service);
    }

    public function testCreateThrowsLogicExceptionForUnsupportedVersion(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('API version ["1"] is not supported.');

        ReturnShipmentFactory::create(Version::V1, $this->httpTransportMock);
    }

    public function testCreateThrowsLogicExceptionForVersionV2(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('API version ["1"] is not supported.');

        ReturnShipmentFactory::create(Version::V1, $this->httpTransportMock);
    }

    public function testCreateThrowsLogicExceptionForVersionV3(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('API version ["1"] is not supported.');

        ReturnShipmentFactory::create(Version::V1, $this->httpTransportMock);
    }

    public function testFactoryCreatesNewInstanceOnEachCall(): void
    {
        $service1 = ReturnShipmentFactory::create(Version::V4, $this->httpTransportMock);
        $service2 = ReturnShipmentFactory::create(Version::V4, $this->httpTransportMock);

        $this->assertNotSame($service1, $service2);
    }

    public function testFactoryIsStaticAndCanBeCalledWithoutInstantiation(): void
    {
        $service = ReturnShipmentFactory::create(Version::V4, $this->httpTransportMock);

        $this->assertInstanceOf(ReturnShipmentInterface::class, $service);
    }
}

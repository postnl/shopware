<?php

namespace Tests\Unit\Service\Labelling;

use LogicException;
use PHPUnit\Framework\MockObject\MockObject;
use Postnl\Sdk\Enums\Version;
use Postnl\Sdk\Service\Labelling\LabellingFactory;
use Postnl\Sdk\Service\Labelling\LabellingInterface;
use Postnl\Sdk\Service\Labelling\V4\LabellingV4;
use Postnl\Sdk\Transport\HttpTransport;
use Tests\Feature\AbstractTestCase;

final class LabellingFactoryTest extends AbstractTestCase
{
    private HttpTransport&MockObject $httpTransportMock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->httpTransportMock = $this->createMock(HttpTransport::class);
    }

    public function testCreateReturnsLabellingFactoryV4ForVersionV4(): void
    {
        $service = LabellingFactory::create(Version::V4, $this->httpTransportMock);

        $this->assertInstanceOf(LabellingV4::class, $service);
        $this->assertInstanceOf(LabellingInterface::class, $service);
    }

    public function testCreateThrowsLogicExceptionForUnsupportedVersion(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('API version ["1"] is not supported.');

        LabellingFactory::create(Version::V1, $this->httpTransportMock);
    }

    public function testCreateThrowsLogicExceptionForVersionV2(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('API version ["1"] is not supported.');

        LabellingFactory::create(Version::V1, $this->httpTransportMock);
    }

    public function testCreateThrowsLogicExceptionForVersionV3(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('API version ["1"] is not supported.');

        LabellingFactory::create(Version::V1, $this->httpTransportMock);
    }

    public function testFactoryCreatesNewInstanceOnEachCall(): void
    {
        $service1 = LabellingFactory::create(Version::V4, $this->httpTransportMock);
        $service2 = LabellingFactory::create(Version::V4, $this->httpTransportMock);

        $this->assertNotSame($service1, $service2);
    }

    public function testFactoryIsStaticAndCanBeCalledWithoutInstantiation(): void
    {
        $service = LabellingFactory::create(Version::V4, $this->httpTransportMock);

        $this->assertInstanceOf(LabellingInterface::class, $service);
    }
}

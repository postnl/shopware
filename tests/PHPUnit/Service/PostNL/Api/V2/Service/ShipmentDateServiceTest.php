<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\V2\Service;

use Firstred\PostNL\Entity\Response\GetDeliveryDateResponse;
use Firstred\PostNL\Entity\Response\GetSentDateResponse;
use Firstred\PostNL\PostNL;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentDateDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\DeliveryWindow;
use PostNL\Shopware6\Service\PostNL\Api\V2\Service\ShipmentDateService;
use Psr\Log\NullLogger;

#[CoversClass(ShipmentDateService::class)]
#[UsesClass(AddressDTO::class)]
#[UsesClass(ShipmentDateDTO::class)]
#[UsesClass(DeliveryWindow::class)]
class ShipmentDateServiceTest extends TestCase
{
    private PostNL $postNL;
    private ShipmentDateService $service;

    protected function setUp(): void
    {
        $this->postNL = $this->createStub(PostNL::class);
        $this->service = new ShipmentDateService($this->postNL, new NullLogger());
    }

    public function testHydrateShipmentDatesWhenDeliveryDateIsNull(): void
    {
        $this->postNL->method('getDeliveryDate')->willReturn(
            new GetDeliveryDateResponse(DeliveryDate: '05-10-2026')
        );

        $sentDateResponse = new GetSentDateResponse();
        $sentDateResponse->setSentDate('04-10-2026');
        $this->postNL->method('getSentDate')->willReturn($sentDateResponse);

        $dto = new ShipmentDateDTO(
            cutoffTime: '17:00:00',
            handoverDays: [1, 2, 3, 4, 5, 7],
            handoverDelayInDays: 1,
            deliveryWindows: [
                DeliveryWindow::DayTime,
                DeliveryWindow::Evening,
                DeliveryWindow::Guaranteed_1000,
                DeliveryWindow::Guaranteed_1200,
                DeliveryWindow::Guaranteed_1700,
            ]
        );
        $receiver = new AddressDTO(countryIso: 'NL', postalCode: '1000AA', city: 'Amsterdam', fullAddress: 'Hoofdstraat 1');
        $sender = new AddressDTO(countryIso: 'NL', postalCode: '2000BB');

        $this->service->hydrateShipmentDates($dto, $receiver, $sender);

        $this->assertInstanceOf(\DateTimeImmutable::class, $dto->getDeliveryDate());
        $this->assertSame('2026-10-05', $dto->getDeliveryDate()->format('Y-m-d'));
        $this->assertInstanceOf(\DateTimeImmutable::class, $dto->getHandoverDate());
        $this->assertSame('2026-10-04', $dto->getHandoverDate()->format('Y-m-d'));
    }

    public function testHydrateShipmentDatesWhenDeliveryDateAlreadySet(): void
    {
        $postNL = $this->createMock(PostNL::class);
        $postNL->expects($this->never())->method('getDeliveryDate');

        $sentDateResponse = new GetSentDateResponse();
        $sentDateResponse->setSentDate('01-10-2026');
        $postNL->method('getSentDate')->willReturn($sentDateResponse);

        $service = new ShipmentDateService($postNL, new NullLogger());

        $existingDelivery = new \DateTimeImmutable('2026-10-03');
        $dto = new ShipmentDateDTO(
            cutoffTime: '17:00:00',
            handoverDays: [1, 2, 3],
            deliveryDate: $existingDelivery
        );
        $receiver = new AddressDTO(countryIso: 'NL', postalCode: '1000AA', city: 'Amsterdam');
        $sender = new AddressDTO(countryIso: 'NL', postalCode: '2000BB');

        $service->hydrateShipmentDates($dto, $receiver, $sender);

        $this->assertSame($existingDelivery, $dto->getDeliveryDate());
        $this->assertInstanceOf(\DateTimeImmutable::class, $dto->getHandoverDate());
    }

    public function testHydrateDeliveryDateNonNLReceiverFiltersNonDaytimeWindows(): void
    {
        $this->postNL->method('getDeliveryDate')->willReturn(
            new GetDeliveryDateResponse(DeliveryDate: '06-10-2026')
        );

        $dto = new ShipmentDateDTO(
            cutoffTime: '17:00:00',
            handoverDays: [1, 2, 3],
            deliveryWindows: [DeliveryWindow::DayTime, DeliveryWindow::Evening]
        );
        $receiverBE = new AddressDTO(countryIso: 'BE', postalCode: '2000', city: 'Antwerpen');
        $sender = new AddressDTO(countryIso: 'NL', postalCode: '1000AA');

        $this->service->hydrateDeliveryDate($dto, $receiverBE, $sender);

        $this->assertSame('2026-10-06', $dto->getDeliveryDate()->format('Y-m-d'));
    }

    public function testHydrateDeliveryDateThrowsExceptionOnInvalidDate(): void
    {
        $response = new GetDeliveryDateResponse();
        $this->postNL->method('getDeliveryDate')->willReturn($response);

        $dto = new ShipmentDateDTO(cutoffTime: '17:00:00', handoverDays: [1]);
        $receiver = new AddressDTO(countryIso: 'NL');
        $sender = new AddressDTO(countryIso: 'NL');

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Delivery date is not a valid date');
        $this->service->hydrateDeliveryDate($dto, $receiver, $sender);
    }

    public function testHydrateHandoverDateThrowsExceptionOnInvalidDate(): void
    {
        $response = new GetSentDateResponse();
        $this->postNL->method('getSentDate')->willReturn($response);

        $dto = new ShipmentDateDTO(
            cutoffTime: '17:00:00',
            handoverDays: [1],
            deliveryDate: new \DateTimeImmutable('2026-10-02')
        );
        $receiver = new AddressDTO(countryIso: 'NL');

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Sent date is not a valid date');

        $reflection = new \ReflectionMethod($this->service, 'hydrateHandoverDate');
        $reflection->setAccessible(true);
        $reflection->invoke($this->service, $dto, $receiver);
    }
}

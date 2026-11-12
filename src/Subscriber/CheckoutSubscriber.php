<?php

namespace PostNL\Shopware6\Subscriber;

use PostNL\Shopware6\Defaults;
use PostNL\Shopware6\Facade\CheckoutFacade;
use PostNL\Shopware6\Service\PostNL\Factory\ClientFactory;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\PickupLocationDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\TimeframeDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\TimeSlotDTO;
use PostNL\Shopware6\Service\PostNL\Delivery\DeliveryType;
use PostNL\Shopware6\Service\PostNL\DTOBuilder;
use PostNL\Shopware6\Service\PostNL\Factory\ApiFactory;
use PostNL\Shopware6\Service\Shopware\CartService;
use PostNL\Shopware6\Service\Shopware\ConfigService;
use PostNL\Shopware6\Service\Shopware\DataExtractor\ShippingMethodDataExtractor;
use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\Struct\ArrayStruct;
use Shopware\Storefront\Page\Checkout\Confirm\CheckoutConfirmPageLoadedEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class CheckoutSubscriber implements EventSubscriberInterface
{

    public static function getSubscribedEvents()
    {
        return [
            CheckoutConfirmPageLoadedEvent::class => 'onCheckoutConfirmPageLoaded',
        ];
    }

    public function __construct(
        protected ClientFactory $clientFactory,

        protected ApiFactory $apiFactory,
        protected CartService $cartService,
        protected CheckoutFacade $checkoutFacade,
        protected ConfigService $configService,
        protected ShippingMethodDataExtractor $shippingMethodDataExtractor,
        protected LoggerInterface $logger,
    ) {}

    /**
     * @param CheckoutConfirmPageLoadedEvent $event
     * @return void
     */
    public function onCheckoutConfirmPageLoaded(CheckoutConfirmPageLoadedEvent $event)
    {
        $deliveryType = $this->shippingMethodDataExtractor->extractDeliveryType($event->getSalesChannelContext()->getShippingMethod());

        if (empty($deliveryType)) {
            return;
        }

        $this->logger->debug(
            'Handling checkout data for PostNL shipping method',
            [
                'shippingMethod' => $event->getSalesChannelContext()->getShippingMethod(),
            ]
        );

        switch ($deliveryType) {
            case DeliveryType::SHIPMENT:
                $this->handleShipment($event);
                break;
            case DeliveryType::PICKUP:
                $this->handlePickup($event);
                break;
            case DeliveryType::MAILBOX:
                $this->handleMailbox($event);
                break;
        }
    }

    protected function handleShipment(CheckoutConfirmPageLoadedEvent $event): void
    {
        $address = $event->getPage()->getCart()->getDeliveries()->first()->getLocation()->getAddress();

        if (!in_array($address->getCountry()->getIso(), ['NL', 'BE'])) {
            return;
        }

        $client = $this->clientFactory->createClientForSalesChannel($event->getSalesChannelContext()->getSalesChannelId(), $event->getContext());
        $config = $this->configService->getConfiguration($event->getSalesChannelContext()->getSalesChannelId(), $event->getContext());

        $shipmentDates = DTOBuilder::buildShipmentDateDTO($config);
        $senderAddress = DTOBuilder::buildAddressDTOFromSenderAddressConfiguration($config->getSenderAddress());
        $recipientAddress = DTOBuilder::buildAddressDTOFromAddressEntity($address);

        $client->hydrateShipmentDates($shipmentDates, $recipientAddress, $senderAddress);
        $timeframes = $client->getTimeframes($shipmentDates, $recipientAddress);
        $timeframes = $timeframes->filterAvailable();
        $timeframes->sortByDate();

        $availableDeliveryKeys = $timeframes->reduce(
            fn(array $out, TimeframeDTO $timeFrame) => [...$out, ...$timeFrame->getTimeSlots()->map(fn(TimeSlotDTO $timeSlot) => $timeSlot->getKey())],
            []
        );

        $existingDeliveryKey = $this->cartService->getByKey(Defaults::CUSTOM_FIELDS_DELIVERY_DATE_KEY, $event->getSalesChannelContext());

        if (is_null($existingDeliveryKey) || !in_array($existingDeliveryKey, $availableDeliveryKeys)) {
            $timeSlot = $timeframes->first()->getTimeSlots()->first();
            $event->getPage()->setCart(
                $this->cartService->addData(
                    [
                        Defaults::CUSTOM_FIELDS_DELIVERY_DATE_KEY => $timeSlot->getKey(),
                        Defaults::CUSTOM_FIELDS_TIMEFRAME_KEY     => $timeSlot,
                    ],
                    $event->getSalesChannelContext()
                )
            );
        }

        $event->getSalesChannelContext()->getShippingMethod()->addExtension(
            'postnl_shipment',
            new ArrayStruct($timeframes->slice(0, $config->getDeliveryDaysNumberOfChoices())->getItems())
        );
    }

    protected function handlePickup(CheckoutConfirmPageLoadedEvent $event): void
    {
        $address = $event->getPage()->getCart()->getDeliveries()->first()->getLocation()->getAddress();

        $client = $this->clientFactory->createClientForSalesChannel($event->getSalesChannelContext()->getSalesChannelId(), $event->getContext());
        $config = $this->configService->getConfiguration($event->getSalesChannelContext()->getSalesChannelId(), $event->getContext());

        $shipmentDates = DTOBuilder::buildShipmentDateDTO($config);
        $senderAddress = DTOBuilder::buildAddressDTOFromSenderAddressConfiguration($config->getSenderAddress());
        $recipientAddress = DTOBuilder::buildAddressDTOFromAddressEntity($address);

        $client->hydrateShipmentDates($shipmentDates, $recipientAddress, $senderAddress);

        $locations = $client->getPickupLocations($recipientAddress, $shipmentDates);

        $existingLocationCode = $this->cartService->getByKey('pickupPointLocationCode', $event->getSalesChannelContext());
        $availableLocationCodes = $locations->map(fn(PickupLocationDTO $location) => $location->getId());

        if ($locations->count() > 0 && (is_null($existingLocationCode) || !in_array($existingLocationCode, $availableLocationCodes))) {
            $locationCode = $locations->first()->getId();
            $event->getPage()->setCart(
                $this->cartService->addData(
                    [
                        'pickupPointLocationCode' => (int)$locationCode,
                    ],
                    $event->getSalesChannelContext()
                )
            );
        }

        $event->getSalesChannelContext()->getShippingMethod()->addExtension(
            'postnl_pickup',
            new ArrayStruct($locations->slice(0, $config->getPickupPointsNumberOfChoices())->getItems())
        );
    }

    protected function handleMailbox(CheckoutConfirmPageLoadedEvent $event): void {}
}

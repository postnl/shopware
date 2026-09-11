<?php

namespace PostNL\Shopware6\Subscriber;

use Firstred\PostNL\Entity\Location;
use Firstred\PostNL\Entity\Request\GetNearestLocations;
use Firstred\PostNL\Entity\Response\GetLocationsResult;
use Firstred\PostNL\Entity\Response\ResponseLocation;
use PostNL\Shopware6\Defaults;
use PostNL\Shopware6\Facade\CheckoutFacade;
use PostNL\Shopware6\Service\PostNL\Api\Common\Client\ClientFactoryInterface;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentDateDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\TimeframeDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\TimeSlotDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\DeliveryWindow;
use PostNL\Shopware6\Service\PostNL\Delivery\DeliveryType;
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
        protected ClientFactoryInterface $clientFactory,

        protected ApiFactory       $apiFactory,
        protected CartService      $cartService,
        protected CheckoutFacade   $checkoutFacade,
        protected ConfigService    $configService,
        protected ShippingMethodDataExtractor $shippingMethodDataExtractor,
        protected LoggerInterface  $logger,
    ) {}

    /**
     * @param CheckoutConfirmPageLoadedEvent $event
     * @return void
     */
    public function onCheckoutConfirmPageLoaded(CheckoutConfirmPageLoadedEvent $event)
    {
        $deliveryType = $this->shippingMethodDataExtractor->extractDeliveryType($event->getSalesChannelContext()->getShippingMethod());

        if(empty($deliveryType)) {
            return;
        }

        $this->logger->debug('Handling checkout data for PostNL shipping method', [
            'shippingMethod' => $event->getSalesChannelContext()->getShippingMethod()
        ]);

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

        $shipmentDates = new ShipmentDateDTO(
            cutoffTime: $config->getCutOffTime(),
            handoverDays: array_map(
                fn(string $day) => (int)$day,
                $config->getDropoffDays()
            ),
            handoverDelayInDays: $config->getShippingDuration(),
            deliveryWindows: array_map(
                fn(string $option) => match($option) {
                    default => DeliveryWindow::DayTime,
                    'Evening' => DeliveryWindow::Evening,
                },
                $config->getDeliveryOptions()
            ),
        );

        $recipientAddress = new AddressDTO(
            countryIso: $address->getCountry()->getIso(),
            postalCode: $address->getZipcode(),
            fullAddress: $address->getStreet(),
            city: $address->getCity(),
            companyName: $address->getCompany(),
            departmentName: $address->getDepartment(),
        );

        $senderAddress = new AddressDTO(
            countryIso: $config->getSenderAddress()->getCountrycode(),
            postalCode: $config->getSenderAddress()->getZipcode(),
            street: $config->getSenderAddress()->getStreet(),
            houseNumber: $config->getSenderAddress()->getHouseNr(),
            houseNumberAddition: $config->getSenderAddress()->getHouseNrExt(),
            city: $config->getSenderAddress()->getCity(),
            companyName: $config->getSenderAddress()->getCompanyName(),
        );

        $client->hydrateShipmentDates($shipmentDates, $recipientAddress, $senderAddress);
        $timeframes = $client->getTimeframes($shipmentDates, $recipientAddress);
        $timeframes = $timeframes->filterAvailable();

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
                        Defaults::CUSTOM_FIELDS_TIMEFRAME_KEY => $timeSlot,
                    ],
                    $event->getSalesChannelContext()
                )
            );
        }

        $event->getSalesChannelContext()->getShippingMethod()->addExtension('postnl_shipment', new ArrayStruct($timeframes->getItems()));
    }

    protected function handlePickup(CheckoutConfirmPageLoadedEvent $event): void
    {
        $this->logger->debug('Handling checkout data for pickup point shipping method');

        try {
            $apiClient = $this->apiFactory->createClientForSalesChannel(
                $event->getSalesChannelContext()->getSalesChannelId(),
                $event->getContext()
            );
        } catch (\Throwable $e) {
            $this->logger->error('Could not get an API client for saleschannel', [
                'salesChannelId' => $event->getSalesChannelContext()->getSalesChannelId(),
                'exception' => $e,
            ]);
            return;
        }

        $address = $event->getPage()->getCart()->getDeliveries()->first()->getLocation()->getAddress();

        $this->logger->debug('Getting nearest pickup points for address', [
            'address' => $address,
        ]);

        try {
            $locationRequest = new GetNearestLocations($address->getCountry()->getIso(), new Location($address->getZipcode()));
            $locationResponse = $apiClient->getNearestLocations($locationRequest);
        } catch (\Throwable $e) {
            $this->logger->error('Could not fetch nearest pickup points', [
                'exception' => $e->getMessage(),
                'address' => $address
            ]);
            return;
        }

        $locationsResult = $locationResponse->getGetLocationsResult();

        if (!$locationsResult instanceof GetLocationsResult) {
            $this->logger->error('Get Nearest Locations: API returned an unexpected result', [
                //'result' => $locationsResult
            ]);
            return;
        }

        $this->logger->debug('Fetched nearest pickup points for address', [
            'address' => $address,
            //'result' => $locationsResult,
        ]);

        $config = $this->configService->getConfiguration($event->getSalesChannelContext()->getSalesChannelId(), $event->getContext());

        $pickupPoints = new ArrayStruct();
        $locationCode = null;
        foreach ($locationsResult->getResponseLocation() as $i => $responseLocation) {
            if (is_null($locationCode)) {
                $locationCode = $responseLocation->getLocationCode();
            }

            if ($i >= $config->getPickupPointsNumberOfChoices()) {
                break;
            }

            // Note: TerminalType is one of several fields no longer used by the API and will always be null.
            // We're abusing it to set a constant for use in the template.
            $responseLocation->setTerminalType(Defaults::PICKUP_POINT_TYPE_STORE);

            if($responseLocation->getAddress()->getHouseNrExt() === 'PBA') {
                $responseLocation->getAddress()->setHouseNrExt('');
                $responseLocation->setTerminalType(Defaults::PICKUP_POINT_TYPE_PBA);
            }

            $pickupPoints->set($responseLocation->getId(), $responseLocation);
        }

        if (!$event->getPage()->getCart()->hasExtensionOfType(CartService::EXTENSION, ArrayStruct::class)) {
            $event->getPage()->setCart($this->cartService->addData([
                'pickupPointLocationCode' => (int)$locationCode,
            ], $event->getSalesChannelContext()));
        }

        $existingLocationCode = $this->cartService->getByKey('pickupPointLocationCode', $event->getSalesChannelContext());

        $availableLocationCodes = array_map(function ($location) {
            /** @var ResponseLocation $location */
            return $location->getLocationCode();
        }, $pickupPoints->all());

        if (!in_array($existingLocationCode, $availableLocationCodes)) {
            $event->getPage()->setCart($this->cartService->addData([
                'pickupPointLocationCode' => (int)$locationCode,
            ], $event->getSalesChannelContext()));
        }

        $this->logger->debug('Setting closest pickup points', [
            //'pickupPoints' => $pickupPoints,
        ]);

        $event->getSalesChannelContext()->getShippingMethod()->addExtension('postnl_pickup', $pickupPoints);
    }

    protected function handleMailbox(CheckoutConfirmPageLoadedEvent $event): void
    {
    }
}

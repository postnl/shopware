<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Controller\StoreApi;

use PostNL\Shopware6\Defaults;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\SustainabilityDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\TimeSlotDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\DeliveryWindow;
use PostNL\Shopware6\Service\Shopware\CartService;
use Shopware\Core\Framework\Validation\DataBag\RequestDataBag;
use Shopware\Core\System\SalesChannel\ContextTokenResponse;
use Shopware\Core\System\SalesChannel\SalesChannel\AbstractContextSwitchRoute;
use Shopware\Core\System\SalesChannel\SalesChannelContext;

class ContextSwitchRoute extends AbstractContextSwitchRoute
{
    private AbstractContextSwitchRoute $decorated;

    private CartService $cartService;

    public function __construct(
        AbstractContextSwitchRoute $decorated,
        CartService                $cartService
    )
    {
        $this->decorated = $decorated;
        $this->cartService = $cartService;
    }

    public function getDecorated(): AbstractContextSwitchRoute
    {
        return $this->decorated;
    }

    public function switchContext(RequestDataBag $data, SalesChannelContext $context): ContextTokenResponse
    {
        $parameters = $data->only(
            'postnl-shipping-delivery-time',
            'postnl-pickup-location'
        );

        foreach ($parameters as $key => $value) {
            switch ($key) {
                case 'postnl-shipping-delivery-time':
                    $this->handleDeliveryTime($value, $context);
                    break;
                case 'postnl-pickup-location':
                    $this->handlePickupLocationCode($value, $context);
                    break;
            }
        }

        return $this->getDecorated()->switchContext($data, $context);
    }

    private function handleDeliveryTime(string $data, SalesChannelContext $context): void
    {
        $data = json_decode($data);

        $timeSlot = new TimeSlotDTO(
            from: new \DateTimeImmutable($data->from->date, new \DateTimeZone($data->from->timezone)),
            until: new \DateTimeImmutable($data->until->date, new \DateTimeZone($data->until->timezone)),
            deliveryWindow: DeliveryWindow::from($data->deliveryWindow),
            isAvailable: $data->isAvailable,
            sustainability: new SustainabilityDTO(
                code: $data->sustainability->code,
                description: $data->sustainability->description,
            )
        );

        $this->cartService->addData(
            [
                Defaults::CUSTOM_FIELDS_TIMEFRAME_KEY     => $timeSlot,
                Defaults::CUSTOM_FIELDS_DELIVERY_DATE_KEY => $timeSlot->getKey(),
            ],
            $context
        );
    }

    private function handlePickupLocationCode(string $locationCode, SalesChannelContext $context): void
    {
        $this->cartService->addData(
            [
                'pickupPointLocationCode' => (int)$locationCode
            ],
            $context
        );
    }
}
<?php
declare(strict_types=1);

namespace PostNL\Shopware6\Facade;

use PostNL\Shopware6\Defaults;
use PostNL\Shopware6\Service\PostNL\AbstractShipmentService;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\LabelDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelType;
use PostNL\Shopware6\Service\PostNL\Delivery\Zone\ZoneService;
use PostNL\Shopware6\Service\PostNL\Label\Label;
use PostNL\Shopware6\Service\PostNL\Label\MergedLabelResponse;
use PostNL\Shopware6\Service\PostNL\LabelMailer;
use PostNL\Shopware6\Service\Shopware\ConfigService;
use PostNL\Shopware6\Service\Shopware\DataExtractor\OrderDataExtractor;
use PostNL\Shopware6\Service\Shopware\OrderService;
use PostNL\Shopware6\Struct\Attribute\OrderReturnAttributeStruct;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Struct\ArrayStruct;
use Shopware\Core\Framework\Struct\StructCollection;

class ShipmentFacade
{

    public function __construct(
        protected ConfigService           $configService,
        protected OrderService            $orderService,
        protected OrderDataExtractor      $orderDataExtractor,
        protected AbstractShipmentService $shipmentService,
        protected LabelMailer             $mailer
    ) {}

    /**
     * @deprecated Generating barcodes is no longer supported as V4 can only generate domestic labels. Rely on automatic generation by the API for barcodes.
     * @param string[] $orderIds
     * @param Context  $context
     * @return array<string, string>
     * @throws \Firstred\PostNL\Exception\PostNLException
     */
    public function generateBarcodes(array $orderIds, Context $context): array
    {
        $orders = $this->orderService->getOrders($orderIds, $context);

        $ordersWithoutBarcode = $orders->filter(
            function (OrderEntity $order) {
                $customFields = $order->getCustomFields() ?? [];
                if (!array_key_exists(Defaults::CUSTOM_FIELDS_KEY, $customFields)) {
                    return false;
                }
                return !array_key_exists('barCode', $customFields[Defaults::CUSTOM_FIELDS_KEY]);
            }
        );

        return $this->shipmentService->generateBarcodesForOrders($ordersWithoutBarcode, $context);
    }

    /**
     * @param string[] $orderIds
     * @param Context  $context
     * @return string[]
     * @throws \Exception
     */
    public function determineSourceZones(array $orderIds, Context $context): array
    {
        $sourceZones = [];

        foreach ($orderIds as $orderId) {
            $order = $this->orderService->getOrder($orderId, $context);

            $config = $this->configService->getConfiguration($order->getSalesChannelId(), $context);

            $sourceZones[] = $config->getSenderAddress()->getCountrycode();
        }

        return array_values(array_unique($sourceZones));
    }

    /**
     * @param string[] $orderIds
     * @param Context  $context
     * @return string[]
     * @throws \Exception
     */
    public function determineDestinationZones(array $orderIds, Context $context): array
    {
        $deliveryZones = [];

        foreach ($orderIds as $orderId) {
            $order = $this->orderService->getOrder($orderId, $context);

            $config = $this->configService->getConfiguration($order->getSalesChannelId(), $context);

            $deliveryCountry = $this->orderDataExtractor->extractDeliveryCountry($order);

            $deliveryZones[] = ZoneService::getDestinationZone(
                $config->getSenderAddress()->getCountrycode(),
                $deliveryCountry->getIso()
            );
        }

        return array_values(array_unique($deliveryZones));
    }

    /**
     * @param string[] $orderIds
     * @param string   $productId
     * @param Context  $context
     * @return void
     */
    public function changeProduct(
        array   $orderIds,
        string  $productId,
        Context $context
    ): void
    {
        foreach ($orderIds as $orderId) {
            $this->orderService->updateOrderCustomFields($orderId, ['productId' => $productId], $context);
        }
    }

    /**
     * @param string[] $orderIds
     * @param bool     $confirmShipments
     * @param Context  $context
     * @return MergedLabelResponse
     */
    public function shipOrders(
        array   $orderIds,
        bool    $confirmShipments,
        Context $context
    ): MergedLabelResponse
    {
        $orders = $this->orderService->getOrders($orderIds, $context);
        return $this->shipmentService->shipOrders($orders, $confirmShipments, $context);
    }


    public function createSmartReturnForOrders(array $orderIds, string $mailTemplateId, Context $context): StructCollection
    {
        $orders = $this->orderService->getOrders($orderIds, $context);
        $context->addState(OrderReturnAttributeStruct::S_SMART_RETURN);

        $errors = new StructCollection();

        foreach ($orders as $order) {
            try {
                $labels = $this->shipmentService->createLabelsForSmartReturnsNew($order, true, $context);

                $printLabels = $labels->filter(fn(LabelDTO $label) => $label->getLabelType() === LabelType::PrintcodeLabel);

                if ($printLabels->count() > 0) {
                    $labels = $printLabels;
                }
            }
            catch (\Exception $e) {
                $errors->add(
                    new ArrayStruct(
                        [
                            'type'         => 'label',
                            'orderNumber'  => $order->getOrderNumber(),
                            'errorMessage' => $e->getMessage(),
                        ]
                    )
                );
                continue;
            }

            $_labels = [];
            foreach ($labels as $label) {
                $_labels[] = new Label($label->getContent(), $label->getBarcode() ?? '', 'pdf');
            }

            try {
                $this->mailer->send($order, $_labels, $mailTemplateId, $context);
            }
            catch (\Exception $e) {
                $errors->add(
                    new ArrayStruct(
                        [
                            'type'         => 'mail',
                            'orderNumber'  => $order->getOrderNumber(),
                            'errorMessage' => $e->getMessage(),
                        ]
                    )
                );
            }
        }

        return $errors;
    }
}

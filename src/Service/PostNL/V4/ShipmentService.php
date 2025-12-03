<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\V4;

use Postnl\Sdk\Enums\Version;
use Postnl\Sdk\RequestData\V4\Address;
use Postnl\Sdk\RequestData\V4\ShipmentDelivery\Sender;
use Postnl\Sdk\RequestData\V4\ShipmentDelivery\ShipmentDeliveryRequest;
use PostNL\Shopware6\Service\Attribute\Factory\AttributeFactory;
use PostNL\Shopware6\Service\PostNL\AbstractShipmentService;
use PostNL\Shopware6\Service\PostNL\Delivery\Zone\Zone;
use PostNL\Shopware6\Service\PostNL\Label\Extractor\LabelExtractorInterface;
use PostNL\Shopware6\Service\PostNL\Label\LabelDefaults;
use PostNL\Shopware6\Service\PostNL\Label\LabelInterface;
use PostNL\Shopware6\Service\PostNL\Label\MergedLabelResponse;
use PostNL\Shopware6\Service\PostNL\LabelService;
use PostNL\Shopware6\Service\PostNL\Product\ProductService;
use PostNL\Shopware6\Service\PostNL\V4\Factory\ApiFactory;
use PostNL\Shopware6\Service\Shopware\ConfigService;
use PostNL\Shopware6\Service\Shopware\DataExtractor\OrderDataExtractor;
use PostNL\Shopware6\Service\Shopware\OrderService;
use PostNL\Shopware6\Struct\Attribute\OrderAttributeStruct;
use Shopware\Core\Checkout\Order\OrderCollection;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Framework\Context;

class ShipmentService extends AbstractShipmentService
{
    public function __construct(
        protected AbstractShipmentService $decorated,
        protected ApiFactory              $apiFactory,
        protected OrderDataExtractor      $orderDataExtractor,
        protected OrderService            $orderService,
        protected ConfigService           $configService,
        LabelService                      $labelService,
        protected LabelExtractorInterface $labelExtractor,
        protected AttributeFactory        $attributeFactory,
        protected ProductService          $productService
    )
    {
        parent::__construct($labelService);
    }

    public function getDecorated(): AbstractShipmentService
    {
        return $this->decorated;
    }

    public function generateBarcodesForOrders(OrderCollection $orders, Context $context): array
    {
        return $this->getDecorated()->generateBarcodesForOrders($orders, $context);
    }

    public function shipOrder(OrderEntity $order, bool $confirm, Context $context): array
    {
        return $this->getDecorated()->shipOrder($order, $confirm, $context);
    }

    public function shipOrders(OrderCollection $orders, bool $confirm, Context $context): MergedLabelResponse
    {
        $config = $this->configService->getConfiguration(null, $context);

        /* Does not work yet, isn't needed yet, and when it is it should be moved to the foreach
        $printerType = PrinterFileType::getPrefixForConfigFiletype($config->getPrinterFile());
        if ($printerType != PrinterFileType::PDFPrefix) {
            $printerType .= " " . $config->getPrinterDPI();
        }
        */
        $printerType = 'GraphicFile|PDF';

        $pdfLabelFormat = $config->getPrinterFormat() === 'a4' ? LabelDefaults::LABEL_FORMAT_A4 : LabelDefaults::LABEL_FORMAT_A6;

        /** @var LabelInterface[] $labels */
        $labels = [];

        // Yes, this should be getSalesChannelIds.
        foreach (array_unique(array_values($orders->getSalesChannelIs())) as $salesChannelId) {
            $apiClient = $this->apiFactory->createClientForSalesChannel($salesChannelId, $context);

            $salesChannelOrders = $orders->filterBySalesChannelId($salesChannelId);

            foreach ($salesChannelOrders as $salesChannelOrder) {
                /** @var OrderAttributeStruct $orderAttributes */
                $orderAttributes = $this->attributeFactory->createFromEntity($salesChannelOrder, $context);
                $product = $this->productService->getProduct($orderAttributes->getProductId(), $context);

                if ($product->getDestinationZone() === Zone::GLOBAL) {
                    $pdfLabelFormat = LabelDefaults::LABEL_FORMAT_A4;
                }

                $payload = $this->buildShipmentRequest(); // TODO build shipment payload

                if ($confirm) {
                    $response = $apiClient->shipmentDelivery(Version::V4)->labelConfirm($payload);
                }
                else {
                    $response = $apiClient->labelling(Version::V4)->requestLabel($payload);
                }

                dd($response);

                $this->orderService->updateOrderCustomFields($salesChannelOrder->getId(), ['confirm' => $confirm], $context);
            }
        }

        return $this->mergeLabels($labels, $config->getPrinterFile(), $pdfLabelFormat);
    }

    protected function buildShipmentRequest(
        OrderEntity $order,
        Context     $context
    ): ShipmentDeliveryRequest
    {
        $config = $this->configService->getConfiguration($order->getSalesChannelId(), $context);
        $customerData = $config->getCustomerData();
        $senderAddress = $config->getSenderAddress();

        return new ShipmentDeliveryRequest()
            ->withSender(
                new Sender(
                    customerNumber: $customerData->getCustomerNumber(),
                    customerCode: $customerData->getCustomerCode(),
                    address: new Address(
                        houseNumber: $senderAddress->getHouseNr(),
                        postalCode: $senderAddress->getZipcode(),
                        countryIso: $senderAddress->getCountrycode(),

                        companyName: $senderAddress->getCompanyName(),
                        street: $senderAddress->getStreet(),
                        houseNumberAddition: $senderAddress->getHouseNrExt(),
                        city: $senderAddress->getCity(),
                    )
                )
            )
    }
}
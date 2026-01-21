<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\V4;

use Postnl\Sdk\Enums\LabelContentOrientation;
use Postnl\Sdk\Enums\LabelMergeType;
use Postnl\Sdk\Enums\LabelOrientation;
use Postnl\Sdk\Enums\LabelOutputType;
use Postnl\Sdk\Enums\Language;
use Postnl\Sdk\Enums\ReceiverType;
use Postnl\Sdk\Enums\ShipmentType;
use Postnl\Sdk\Enums\Version;
use Postnl\Sdk\Exception\HttpSdkException;
use Postnl\Sdk\RequestData\V4\Address;
use Postnl\Sdk\RequestData\V4\Contact;
use Postnl\Sdk\RequestData\V4\CustomerReferences;
use Postnl\Sdk\RequestData\V4\Dimensions;
use Postnl\Sdk\RequestData\V4\LabelSettings;
use Postnl\Sdk\RequestData\V4\ShipmentDelivery\Receiver;
use Postnl\Sdk\RequestData\V4\ShipmentDelivery\Sender;
use Postnl\Sdk\RequestData\V4\ShipmentDelivery\ShipmentDeliveryRequest;
use Postnl\Sdk\ResponseData\V4\ShippingItem;
use PostNL\Shopware6\Defaults;
use PostNL\Shopware6\Entity\Product\ProductEntity;
use PostNL\Shopware6\Service\Attribute\Factory\AttributeFactory;
use PostNL\Shopware6\Service\PostNL\AbstractShipmentService;
use PostNL\Shopware6\Service\PostNL\Delivery\DeliveryType;
use PostNL\Shopware6\Service\PostNL\Label\Extractor\LabelExtractorInterface;
use PostNL\Shopware6\Service\PostNL\Label\Label;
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
use PostNL\Shopware6\Struct\Config\ConfigStruct;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\RequestExceptionInterface;
use Shopware\Core\Checkout\Order\Aggregate\OrderLineItem\OrderLineItemCollection;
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

                $payload = $this->buildShipmentRequest($salesChannelOrder, $product, $context);
                $this->hydrateItems($payload, $salesChannelOrder, $context);
                $this->hydrateLabelSettings($payload, $config, $context);

                try {
                    $response = match ($confirm) {
                        true => $apiClient->shipmentDelivery(Version::V4)->labelConfirm($payload),
                        false => $apiClient->labelling(Version::V4)->requestLabel($payload),
                    };
                }
                catch (HttpSdkException $e) {
                    dd($e->getRequest()->getUri(), $e->getResponseExceptionData());
                }
                catch (RequestExceptionInterface $e) {
                    dd($e->getRequest()->getUri(), $e->getMessage());
                }
                catch (ClientExceptionInterface $e) {
                    dd($e->getMessage());
                }

                foreach ($response->shippingItemsCollection() as $shippingItem) {
                    if ($shippingItem->label->isEmpty()) {
                        continue;
                    }

                    $labels[] = new Label(
                        $shippingItem->label->content ?? $shippingItem->label->mergedLabelContent,
                        $shippingItem->barcode,
                        $shippingItem->label->outputType->value
                    );
                }

                $this->orderService->updateOrderCustomFields($salesChannelOrder->getId(), ['confirm' => $confirm], $context);
            }
        }

        return $this->mergeLabels($labels, $config->getPrinterFile(), $pdfLabelFormat);
    }

    protected function buildShipmentRequest(
        OrderEntity   $order,
        ProductEntity $product,
        Context       $context
    ): ShipmentDeliveryRequest
    {
        $config = $this->configService->getConfiguration($order->getSalesChannelId(), $context);
        $customerData = $config->getCustomerData();
        $senderAddress = $config->getSenderAddress();
        $customer = $this->orderDataExtractor->extractCustomer($order);
        $receiverAddress = $this->orderDataExtractor->extractDeliveryAddress($order);

        return (new ShipmentDeliveryRequest())
            ->shipmentType($product->getDeliveryType() === DeliveryType::MAILBOX ? ShipmentType::LetterBox : ShipmentType::Parcel)
            ->sender(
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
            ->receiver(
                new Receiver(
                    contact: new Contact(
                        lastName: $customer->getLastName(),
                        firstName: $customer->getFirstName(),
                        email: $customer->getEmail(),
                        language: Language::EN->value,
                    ),
                    address: new Address(
                        postalCode: $receiverAddress->getZipcode(),
                        countryIso: $receiverAddress->getCountry()?->getIso(),
                        companyName: $receiverAddress->getCompany(),
                        departmentName: $receiverAddress->getDepartment(),
                        city: $receiverAddress->getCity(),
                        department: $receiverAddress->getDepartment(),
                        addressLine: $receiverAddress->getStreet(),
                    ),
                    receiverType: (empty($receiverAddress->getCompany()) ? ReceiverType::Consumer : ReceiverType::Business)->value
                )
            );
    }

    protected function hydrateLabelSettings(
        ShipmentDeliveryRequest $payload,
        ConfigStruct            $config,
        Context                 $context
    ): void
    {
        $payload->labelSettings(
            new LabelSettings(
                outputType: LabelOutputType::PDF->value, // TODO Future version: Use label settings from config
                resolution: null, // TODO Future version: Use label settings from config
                pageOrientation: LabelOrientation::Portrait->value, // Broken in API, currently always Portrait
                mergeType: LabelMergeType::SinglePdf->value, // Keep single for now, or maybe forever
                //mergeType: $config->getPrinterFormat() === 'a4' ? LabelMergeType::PdfA6ToA4->value : LabelMergeType::SinglePdf->value,
                positioning: null, // TODO Future version: Make configurable in admin
            )
        );
    }

    protected function hydrateItems(
        ShipmentDeliveryRequest $payload,
        OrderEntity             $order,
        Context                 $context
    ): void
    {
        $lineItems = $order->getLineItems();

        if (!$lineItems instanceof OrderLineItemCollection || $lineItems->count() === 0) {
            return;
        }

        /** @var OrderAttributeStruct $orderAttributes */
        $orderAttributes = $this->attributeFactory->createFromEntity($order, $context);

        $payload->itemsCount($lineItems->count());

        foreach ($lineItems as $lineItem) {
            $payload->addItem(
                new ShippingItem(
                    barcode: $orderAttributes->getBarCode(),
                    customerReferences: new CustomerReferences(
                        shipmentReference: sprintf('Order %s', $order->getOrderNumber())
                    ),
                    dimensions: new Dimensions(
                        weightGr: intval(round($lineItem->getPayload()[Defaults::LINEITEM_PAYLOAD_WEIGHT_KEY] * 1000))
                    ),
                )
            );
        }
    }
}
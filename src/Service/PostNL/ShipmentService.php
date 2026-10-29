<?php

namespace PostNL\Shopware6\Service\PostNL;

use Firstred\PostNL\Exception\PostNLException;
use Firstred\PostNL\PostNL;
use PostNL\Shopware6\Service\Attribute\Factory\AttributeFactory;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentOptionsDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\LabelDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelType;
use PostNL\Shopware6\Service\PostNL\Factory\ClientFactory;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ContactDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\InternationalShipmentDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentType\PickupPoint;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentType\StandardShipment;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\LabelCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\DeliveryWindow;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\InternationalTrackingType;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\PackageType;
use PostNL\Shopware6\Service\PostNL\Builder\ShipmentBuilder;
use PostNL\Shopware6\Service\PostNL\Delivery\DeliveryType;
use PostNL\Shopware6\Service\PostNL\Delivery\Zone\Zone;
use PostNL\Shopware6\Service\PostNL\Factory\ApiFactory;
use PostNL\Shopware6\Service\PostNL\Label\Extractor\LabelExtractorInterface;
use PostNL\Shopware6\Service\PostNL\Label\Label;
use PostNL\Shopware6\Service\PostNL\Label\LabelDefaults;
use PostNL\Shopware6\Service\PostNL\Label\LabelInterface;
use PostNL\Shopware6\Service\PostNL\Label\MergedLabelResponse;
use PostNL\Shopware6\Service\PostNL\Label\PrinterFileType;
use PostNL\Shopware6\Service\PostNL\Product\ProductService;
use PostNL\Shopware6\Service\Shopware\ConfigService;
use PostNL\Shopware6\Service\Shopware\DataExtractor\OrderDataExtractor;
use PostNL\Shopware6\Service\Shopware\OrderService;
use PostNL\Shopware6\Struct\Attribute\OrderAttributeStruct;
use Shopware\Core\Checkout\Document\DocumentEntity;
use Shopware\Core\Checkout\Document\Renderer\InvoiceRenderer;
use Shopware\Core\Checkout\Order\Aggregate\OrderLineItem\OrderLineItemEntity;
use Shopware\Core\Checkout\Order\OrderCollection;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Plugin\Exception\DecorationPatternException;

class ShipmentService
{
    public function __construct(
        protected ClientFactory  $clientFactory,

        protected ApiFactory              $apiFactory,
        protected OrderDataExtractor      $orderDataExtractor,
        protected OrderService            $orderService,
        protected ConfigService           $configService,
        protected LabelService                      $labelService,
        protected ShipmentBuilder         $shipmentBuilder,
        protected LabelExtractorInterface $labelExtractor,
        protected AttributeFactory        $attributeFactory,
        protected ProductService          $productService
    )
    {
    }

    /**
     * @throws \Firstred\PostNL\Exception\HttpClientException
     * @throws \Psr\Cache\InvalidArgumentException
     * @throws \Firstred\PostNL\Exception\ResponseException
     * @throws \setasign\Fpdi\PdfParser\Type\PdfTypeException
     * @throws PostNLException
     * @throws \setasign\Fpdi\PdfParser\CrossReference\CrossReferenceException
     * @throws \Firstred\PostNL\Exception\NotSupportedException
     * @throws \setasign\Fpdi\PdfReader\PdfReaderException
     * @throws \Firstred\PostNL\Exception\InvalidArgumentException
     * @throws \setasign\Fpdi\PdfParser\PdfParserException
     * @throws \setasign\Fpdi\PdfParser\Filter\FilterException
     */
    public function shipOrders(OrderCollection $orders, bool $confirm, Context $context): LabelInterface
    {
        $labels = [];

        // Yes, this should be getSalesChannelIds.
        foreach (array_unique(array_values($orders->getSalesChannelIs())) as $salesChannelId) {
            $salesChannelOrders = $orders->filterBySalesChannelId($salesChannelId);

            foreach ($salesChannelOrders as $salesChannelOrder) {
                $response = $this->createLabelsForOrderNew(
                    $salesChannelOrder,
                    $confirm,
                    $context
                );

                $customFields = [
                    'barCode' => $response->firstWhere(fn(LabelDTO $label) => $label->getLabelType() === LabelType::Label)?->getBarcode()
                ];

                if ($confirm) {
                    $customFields['confirm'] = true;
                }

                $this->orderService->updateOrderCustomFields($salesChannelOrder->getId(), $customFields, $context);

                foreach ($response as $label) {
                    $labels[] = new Label($label->getContent(), $label->getBarcode() ?? '', 'pdf');
                }
            }
        }

        return $this->mergeLabels($labels, 'pdf', 'A6');
    }

    public function createLabelsForOrderNew(
        OrderEntity $order,
        bool        $confirm,
        Context     $context
    ): LabelCollection
    {
        $client = $this->clientFactory->createClientForSalesChannel($order->getSalesChannelId(), $context);

        $config = $this->configService->getConfiguration($order->getSalesChannelId(), $context);

        /** @var OrderAttributeStruct $orderAttributes */
        $orderAttributes = $this->attributeFactory->createFromEntity($order, $context);
        $product = $this->productService->getProduct($orderAttributes->getProductId(), $context);

        if ($product->getDeliveryType() === DeliveryType::MAILBOX) {
            $confirm = true;
        }

        $senderAddress = DTOBuilder::buildAddressDTOFromSenderAddressConfiguration($config->getSenderAddress());
        $recipientAddress = DTOBuilder::buildAddressDTOFromAddressEntity($order->getPrimaryOrderDelivery()->getShippingOrderAddress());
        $contact = new ContactDTO(
            firstName: $order->getPrimaryOrderDelivery()->getShippingOrderAddress()->getFirstName(),
            lastName: $order->getPrimaryOrderDelivery()->getShippingOrderAddress()->getLastName(),
            email: $order->getOrderCustomer()->getEmail(),
            phone: $order->getPrimaryOrderDelivery()->getShippingOrderAddress()->getPhoneNumber(),
        );
        $labelSettings = DTOBuilder::buildLabelSettingsDTO($config);
        $shipmentDates = DTOBuilder::buildShipmentDateDTO($config);

        $client->hydrateShipmentDates($shipmentDates, $recipientAddress, $senderAddress);

        $shipment = new ShipmentDTO(
            shipmentType: match ($product->getDeliveryType()) {
                DeliveryType::PICKUP => new PickupPoint((string)$orderAttributes->getPickupPointLocationCode()),
                default => new StandardShipment(),
            },
            packageType: match ($product->getDeliveryType()) {
                DeliveryType::MAILBOX => PackageType::LetterBox,
                DeliveryType::PARCEL => PackageType::Packet,
                default => PackageType::Parcel,
            },
            action: ShipmentDTO::CREATE_LABEL | ($confirm ? ShipmentDTO::PREANNOUNCE : 0),
            handoverDate: $shipmentDates->getHandoverDate(),
            deliveryDate: $shipmentDates->getDeliveryDate(),
            reference: sprintf('Order %s', $order->getOrderNumber()),
        );

        $shipmentOptions = DTOBuilder::buildShipmentOptions($product);

        if(isset($orderAttributes->getTimeframe()['deliveryWindow'])) {
            $shipmentOptions->setDeliveryWindow(DeliveryWindow::from($orderAttributes->getTimeframe()['deliveryWindow']));
        }

        if ($product->getInsurance()) {
            $shipmentOptions->setInsuredValue($order->getAmountTotal());
        }

        $shipmentItems = $order->getLineItems()->map(fn(OrderLineItemEntity $item) => DTOBuilder::buildShipmentItemDTO($item, $config));

        $internationalShipment = match ($product->getDestinationZone()) {
            Zone::GLOBAL, Zone::EU => new InternationalShipmentDTO(
                trackingType: match (true) {
                    $product->getInsurancePlus() => InternationalTrackingType::InsuredPlus,
                    $product->getInsurance() => InternationalTrackingType::Insured,
                    default => InternationalTrackingType::TrackTrace,
                    // This is a specific state for mailbox, but becuase the type defaults to track and trace we look at the inverse of the track and trace boolean on the product.
                    $product->getDeliveryType() === 'mailbox' && !$product->getTrackAndTrace() => InternationalTrackingType::Untracked,
                },
                currency: $order->getCurrency()->getIsoCode(),
                documentNumber: $order
                                    ->getDocuments()
                                    ?->filter(fn(DocumentEntity $document) => $document->getDocumentType()->getTechnicalName() === InvoiceRenderer::TYPE)
                                    ->last()
                                    ?->getConfig()['documentNumber']
                ?? $order->getOrderNumber(),
            ),
            default => null,
        };

        return $client->createShipment(
            shipmentDTO: $shipment,
            senderAddressDTO: $senderAddress,
            recipientAddressDTO: $recipientAddress,
            contactDTO: $contact,
            shipmentOptionsDTO: $shipmentOptions,
            shipmentItemDTOs: $shipmentItems,
            labelSettingsDTO: $labelSettings,
            internationalShipmentDTO: $internationalShipment,
        );
    }

    public function createLabelsForSmartReturnsNew(
        OrderEntity $order,
        bool        $confirm,
        Context     $context
    ): LabelCollection
    {
        $client = $this->clientFactory->createClientForSalesChannel($order->getSalesChannelId(), $context);

        $config = $this->configService->getConfiguration($order->getSalesChannelId(), $context);

        /** @var OrderAttributeStruct $orderAttributes */
        $orderAttributes = $this->attributeFactory->createFromEntity($order, $context);
        $product = $this->productService->getProduct($orderAttributes->getProductId(), $context);

        $recipientAddress = DTOBuilder::buildAddressDTOFromSenderAddressConfiguration($config->getReturnAddress());
        $senderAddress = DTOBuilder::buildAddressDTOFromAddressEntity($order->getPrimaryOrderDelivery()->getShippingOrderAddress());
        $contact = new ContactDTO(
            firstName: $order->getPrimaryOrderDelivery()->getShippingOrderAddress()->getFirstName(),
            lastName: $order->getPrimaryOrderDelivery()->getShippingOrderAddress()->getLastName(),
            email: $order->getOrderCustomer()->getEmail(),
            phone: $order->getPrimaryOrderDelivery()->getShippingOrderAddress()->getPhoneNumber(),
        );
        $labelSettings = DTOBuilder::buildLabelSettingsDTO($config);

        $shipment = new ShipmentDTO(
            shipmentType: new StandardShipment(),
            packageType: match ($product->getDeliveryType()) {
                DeliveryType::MAILBOX => PackageType::LetterBox,
                default => PackageType::Parcel,
            },
            action: ShipmentDTO::CREATE_LABEL | ($confirm ? ShipmentDTO::PREANNOUNCE : 0),
            reference: sprintf('Order %s', $order->getOrderNumber()),
        );

        $shipmentOptions = new ShipmentOptionsDTO(
            productCode: match($product->getDestinationZone()) { // Zone of the original receiver
                Zone::NL => match($recipientAddress->getCountryIso()) { // CountryISO of the merchant's return address.
                    'NL' => $config->getReturnAddress()->isUseHomeAddress() ? '3285' : '2285',
                    'BE' => '4785',
                    default => throw new \RuntimeException('Invalid destination zone'),
                },
                Zone::BE => match($recipientAddress->getCountryIso()) {
                    'NL' => '3250',
                    'BE' => '4882',
                    default => throw new \RuntimeException('Invalid destination zone'),
                },
                default => throw new \RuntimeException('Invalid destination zone'),
            }
        );

        $shipmentItems = $order->getLineItems()->map(fn(OrderLineItemEntity $item) => DTOBuilder::buildShipmentItemDTO($item, $config));

        return $client->createSmartReturn(
            shipmentDTO: $shipment,
            senderAddressDTO: $senderAddress,
            recipientAddressDTO: $recipientAddress,
            contactDTO: $contact,
            shipmentOptionsDTO: $shipmentOptions,
            shipmentItemDTOs: $shipmentItems,
            labelSettingsDTO: $labelSettings,
        );
    }

    /**
     * @param LabelInterface[]  $labels
     * @param string $labelFormat
     * @param string $pdfLabelFormat
     * @return LabelInterface
     * @throws \setasign\Fpdi\PdfParser\CrossReference\CrossReferenceException
     * @throws \setasign\Fpdi\PdfParser\Filter\FilterException
     * @throws \setasign\Fpdi\PdfParser\PdfParserException
     * @throws \setasign\Fpdi\PdfParser\Type\PdfTypeException
     * @throws \setasign\Fpdi\PdfReader\PdfReaderException
     */
    protected function mergeLabels(
        array  $labels,
        string $labelFormat,
        string $pdfLabelFormat = LabelDefaults::LABEL_FORMAT_A4
    ): LabelInterface
    {
        switch ($labelFormat) {
            default:
            case PrinterFileType::PDF:
                return new MergedLabelResponse(PrinterFileType::PDF, $this->labelService->mergeLabels($labels, [], $pdfLabelFormat));
            case PrinterFileType::GIF:
            case PrinterFileType::JPG:
                //Merge into one zip
                if (count($labels) == 1) {
                    return new MergedLabelResponse($labelFormat, $labels[0]->getContent());
                }
                $base64ZipString = $this->zipImages($labels, $labelFormat);

                return new MergedLabelResponse('zip', $base64ZipString);
            case PrinterFileType::ZPL:
                //Merge into one string
                $mergedLabel = '';
                foreach ($labels as $label) {
                    $mergedLabel .= " " . base64_decode($label->getContent());
                }
                return new MergedLabelResponse(PrinterFileType::ZPL, base64_encode($mergedLabel));
        }
    }

    /**
     * @param Label[] $labels
     * @param string  $labelFormat
     * @return string
     */
    protected function zipImages(array $labels, string $labelFormat): string
    {
        $zip = new ZipArchive();
        $filePath = 'PostNL_Labels_' . date('YmdHis');
        $zip->open($filePath, ZipArchive::CREATE);

        foreach ($labels as $label) {
            $zip->addFromString(
                sprintf(
                    '%s_%s.%s',
                    $label->getBarcode(),
                    str_replace(' ', '_', $label->getType()),
                    $labelFormat
                ),
                base64_decode($label->getContent())
            );
        }

        $zip->close();
        return base64_encode(file_get_contents($filePath));
    }
}

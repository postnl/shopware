<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\V2\Service;

use Firstred\PostNL\Entity\Address;
use Firstred\PostNL\Entity\Amount;
use Firstred\PostNL\Entity\Contact;
use Firstred\PostNL\Entity\Content;
use Firstred\PostNL\Entity\Customs;
use Firstred\PostNL\Entity\Dimension;
use Firstred\PostNL\Entity\ProductOption;
use Firstred\PostNL\Entity\Request\GetLocation;
use Firstred\PostNL\Entity\Response\GenerateLabelResponse;
use Firstred\PostNL\Entity\Shipment;
use Firstred\PostNL\PostNL;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ContactDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\InternationalShipmentDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\LabelSettingsDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentItemDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentOptionsDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentType\PickupPoint;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\LabelCollection;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\LabelDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\DeliveryWindow;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\InternationalTrackingType;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelOutputType;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelResolution;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelType;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\TransactionCode;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\Zone;
use PostNL\Shopware6\Service\PostNL\Api\V2\Enum\PrinterType;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

class ShipmentService
{
    public function __construct(
        protected PostNL          $client,
        protected LoggerInterface $logger = new NullLogger(),
    ) {}

    /**
     * @param ShipmentItemDTO[] $shipmentItemDTOs
     */
    public function createShipment(
        ShipmentDTO               $shipmentDTO,
        AddressDTO                $senderAddressDTO,
        AddressDTO                $recipientAddressDTO,
        ContactDTO                $contactDTO,
        ShipmentOptionsDTO        $shipmentOptionsDTO,
        array                     $shipmentItemDTOs,
        LabelSettingsDTO          $labelSettingsDTO = new LabelSettingsDTO(),
        ?InternationalShipmentDTO $internationalShipmentDTO = null,
    ): LabelCollection
    {
        if (!$shipmentDTO->isCreateLabel()) {
            throw new \Exception(
                sprintf('This method is for creating labels only. Use "%s" instead for preannouncements only.', self::class . '::createPreAnnouncement')
            );
        }

        $shipment = $this->buildShipment($shipmentDTO, $senderAddressDTO, $recipientAddressDTO, $contactDTO, $shipmentOptionsDTO);
        $this->hydrateItems($shipment, $shipmentItemDTOs);
        $this->hydrateOptions($shipment, $shipmentOptionsDTO);

        if (Zone::isDomestic($recipientAddressDTO->getCountryIso())) {
            $this->hydratePickupPoint($shipment, $shipmentDTO);
            $this->hydrateInsurance($shipment, $shipmentOptionsDTO);
        }
        else if ($internationalShipmentDTO !== null) {
            $this->hydrateInternationalShipment($shipment, $recipientAddressDTO, $internationalShipmentDTO, $shipmentItemDTOs);
        }
        else {
            throw new \RuntimeException('Shipment is international but missing international shipment data');
        }

        $printerType = $this->getPrinterType($labelSettingsDTO);

        $response = $this->client->generateLabel($shipment, $printerType, $shipmentDTO->isPreAnnounce());

        return $this->transformResponse($response);
    }

    public function createSmartReturn(
        ShipmentDTO        $shipmentDTO,
        AddressDTO         $senderAddressDTO,
        AddressDTO         $recipientAddressDTO,
        ContactDTO         $contactDTO,
        ShipmentOptionsDTO $shipmentOptionsDTO,
        array              $shipmentItemDTOs,
        LabelSettingsDTO   $labelSettingsDTO = new LabelSettingsDTO(),
    ): LabelCollection
    {
        $shipment = $this->buildReturnShipment(
            $shipmentDTO,
            $senderAddressDTO,
            $recipientAddressDTO,
            $contactDTO,
            $shipmentOptionsDTO,
        );

        $this->hydrateItems($shipment, $shipmentItemDTOs);
        $this->hydrateReturnOptions($shipment, $shipmentOptionsDTO);

        $printerType = $this->getPrinterType($labelSettingsDTO);
dump($shipment);
        $response = $this->client->generateLabel($shipment, $printerType, $shipmentDTO->isPreAnnounce());

        return $this->transformResponse($response);
    }

    protected function buildShipment(
        ShipmentDTO        $shipmentDTO,
        AddressDTO         $senderAddressDTO,
        AddressDTO         $recipientAddressDTO,
        ContactDTO         $contactDTO,
        ShipmentOptionsDTO $shipmentOptionsDTO,
    ): Shipment
    {
        $senderAddress = new Address();
        $senderAddress->setAddressType('02');
        $senderAddress->setCountrycode($senderAddressDTO->getCountryIso());
        $senderAddress->setZipcode($senderAddressDTO->getPostalCode());
        $senderAddress->setCity($senderAddressDTO->getCity());
        $senderAddress->setStreet($senderAddressDTO->getStreet());
        $senderAddress->setHouseNr($senderAddressDTO->getHouseNumber());
        $senderAddress->setHouseNrExt($senderAddressDTO->getHouseNumberAddition());
        $senderAddress->setCompanyName($senderAddressDTO->getCompanyName());

        $recipientAddress = new Address();
        $recipientAddress->setAddressType('01');
        $recipientAddress->setCountrycode($recipientAddressDTO->getCountryIso());
        $recipientAddress->setZipcode($recipientAddressDTO->getPostalCode());
        $recipientAddress->setCity($recipientAddressDTO->getCity());
        $recipientAddress->setStreetHouseNrExt($recipientAddressDTO->getFullAddress());
        $recipientAddress->setCompanyName($recipientAddressDTO->getCompanyName());
        $recipientAddress->setFirstName($contactDTO->getFirstName());
        $recipientAddress->setName($contactDTO->getLastName());

        $contact = new Contact();
        $contact->setContactType('01');
        $contact->setEmail($contactDTO->getEmail());
        $contact->setTelNr($contactDTO->getPhone());

        $shipment = new Shipment();
        $shipment->setBarcode($shipmentDTO->getBarcode());
        $shipment->setAddresses([$senderAddress, $recipientAddress]);
        $shipment->setContacts([$contact]);
        $shipment->setDeliveryAddress('01');
        $shipment->setDeliveryDate($shipmentDTO->getDeliveryDate());
        $shipment->setProductCodeDelivery($shipmentOptionsDTO->getProductCode());
        $shipment->setReference($shipmentDTO->getReference());

        return $shipment;
    }

    protected function buildReturnShipment(
        ShipmentDTO        $shipmentDTO,
        AddressDTO         $senderAddressDTO,
        AddressDTO         $recipientAddressDTO,
        ContactDTO         $contactDTO,
        ShipmentOptionsDTO $shipmentOptionsDTO,
    ): Shipment
    {
        $recipientAddress = new Address();
        $recipientAddress->setAddressType('01');
        $recipientAddress->setCountrycode($recipientAddressDTO->getCountryIso());
        $recipientAddress->setZipcode($recipientAddressDTO->getPostalCode());
        $recipientAddress->setCity($recipientAddressDTO->getCity());
        $recipientAddress->setStreet($recipientAddressDTO->getStreet());
        $recipientAddress->setHouseNr($recipientAddressDTO->getHouseNumber());
        $recipientAddress->setHouseNrExt($recipientAddressDTO->getHouseNumberAddition());
        $recipientAddress->setCompanyName($recipientAddressDTO->getCompanyName());

        $senderAddress = new Address();
        $senderAddress->setAddressType('02');
        $senderAddress->setCountrycode($senderAddressDTO->getCountryIso());
        $senderAddress->setZipcode($senderAddressDTO->getPostalCode());
        $senderAddress->setCity($senderAddressDTO->getCity());
        $senderAddress->setStreetHouseNrExt($senderAddressDTO->getFullAddress());
        $senderAddress->setCompanyName($senderAddressDTO->getCompanyName());
        $senderAddress->setFirstName($contactDTO->getFirstName());
        $senderAddress->setName($contactDTO->getLastName());

        $contact = new Contact();
        $contact->setContactType('01');
        $contact->setEmail($contactDTO->getEmail());
        $contact->setTelNr($contactDTO->getPhone());

        $shipment = new Shipment();
        $shipment->setBarcode($shipmentDTO->getBarcode());
        $shipment->setAddresses([$recipientAddress, $senderAddress]);
        $shipment->setContacts([$contact]);
        $shipment->setDeliveryAddress('01');
        $shipment->setDeliveryDate($shipmentDTO->getDeliveryDate());
        $shipment->setProductCodeDelivery($shipmentOptionsDTO->getProductCode());
        $shipment->setReference($shipmentDTO->getReference());

        return $shipment;
    }

    /** @param ShipmentItemDTO[] $shipmentItemDTOs */
    protected function hydrateItems(
        Shipment $shipment,
        array    $shipmentItemDTOs,
    ): void
    {
        $totalWeight = 0;
        foreach ($shipmentItemDTOs as $item) {
            $totalWeight += $item->getWeightInGrams();
        }

        $shipment->setDimension(new Dimension((string)$totalWeight));
    }

    protected function hydrateOptions(
        Shipment           $shipment,
        ShipmentOptionsDTO $shipmentOptionsDTO,
    ): void
    {
        $productOptions = [];

        if (
            in_array(
                $shipmentOptionsDTO->getProductCode(),
                [
                    '3085',
                    '3087',
                    '3089',
                    '3090',
                    '3094',
                    '3096',
                    '3189',
                    '3385',
                    '3389',
                    '3390',
                ]
            )
        ) {
            $productOptions[] = match ($shipmentOptionsDTO->getDeliveryWindow()) {
                DeliveryWindow::Evening => new ProductOption('118', '006'),
                DeliveryWindow::Guaranteed_1000 => new ProductOption('118', '007'),
                DeliveryWindow::Guaranteed_1200 => new ProductOption('118', '008'),
                DeliveryWindow::Guaranteed_1700 => new ProductOption('118', '012'),
                default => null,
            };
        }

        $shipment->setProductOptions(array_filter($productOptions));
    }

    protected function hydrateReturnOptions(
        Shipment           $shipment,
        ShipmentOptionsDTO $shipmentOptionsDTO,
    ): void
    {
        if (in_array($shipmentOptionsDTO->getProductCode(), ['2285', '3285', '4785'])) {
            $shipment->setProductOptions(
                [
                    ...$shipment->getProductOptions() ?? [],
                    new ProductOption('152', '025'),
                ]
            );
        }

        if (in_array($shipmentOptionsDTO->getProductCode(), ['3250', '4882'])) {
            $shipment->setProductOptions(
                [
                    ...$shipment->getProductOptions() ?? [],
                    new ProductOption('152', '027'),
                    new ProductOption('191', '001'),
                ]
            );
        }
    }

    protected function hydrateInsurance(
        Shipment           $shipment,
        ShipmentOptionsDTO $shipmentOptionsDTO,
    ): void
    {
        if (is_null($shipmentOptionsDTO->getInsuredValue())) {
            return;
        }

        $amount = new Amount();
        $amount->setAmountType('02');
        $amount->setValue((string)$shipmentOptionsDTO->getInsuredValue());

        $shipment->setAmounts([$amount]);
    }

    protected function hydratePickupPoint(
        Shipment    $shipment,
        ShipmentDTO $shipmentDTO,
    ): void
    {
        $shipmentType = $shipmentDTO->getShipmentType();
        if (!$shipmentType instanceof PickupPoint) {
            return;
        }

        $response = $this->client->getLocation(new GetLocation(LocationCode: $shipmentType->getLocationId()));
        $pickupPoint = $response->getGetLocationsResult()->getResponseLocation()[0];

        $address = $pickupPoint->getAddress();
        $address->setAddressType('09');
        $address->setCompanyName($pickupPoint->getName());

        $shipment->setAddresses(
            [
                ...$shipment->getAddresses(),
                $address,
            ]
        );

        $shipment->setDeliveryAddress('09');
    }

    protected function getPrinterType(LabelSettingsDTO $labelSettingsDTO): string
    {
        $printerType = match ($labelSettingsDTO->getLabelType()) {
            LabelOutputType::GIF => PrinterType::GIF,
            LabelOutputType::JPG => PrinterType::JPG,
            LabelOutputType::ZPL => PrinterType::ZPL,
            default => PrinterType::PDF,
        };

        if (!$printerType->supportsResolution()) {
            return $printerType->value;
        }

        $resolution = match ($labelSettingsDTO->getLabelResolution()) {
            default => '200 dpi',
            LabelResolution::DPI_300 => '300 dpi',
            LabelResolution::DPI_600 => '600 dpi',
        };

        return sprintf('%s %s', $printerType->value, $resolution);
    }

    /**
     * @param ShipmentItemDTO[] $shipmentItemDTOs
     */
    protected function hydrateInternationalShipment(
        Shipment                 $shipment,
        AddressDTO               $recipientAddressDTO,
        InternationalShipmentDTO $internationalShipmentDTO,
        array                    $shipmentItemDTOs
    ): void
    {
        $customs = new Customs();
        $customs->setCurrency($internationalShipmentDTO->getCurrency());
        $customs->setHandleAsNonDeliverable("false");
        $customs->setInvoice("true");
        $customs->setInvoiceNr($internationalShipmentDTO->getDocumentNumber());
        $customs->setShipmentType(
            match ($internationalShipmentDTO->getTransactionCode()) {
                default => 'Commercial Goods',
                TransactionCode::ReturnedGoods => 'Returned Goods',
                TransactionCode::Gift => 'Gift',
                TransactionCode::CommercialSample => 'Commercial Sample',
                TransactionCode::Documents => 'Documents',
            }
        );

        //International Product options
        $shipment->setProductOptions(
            [
                ...$shipment->getProductOptions() ?? [],
                ...match ($internationalShipmentDTO->getTrackingType()) {
                    InternationalTrackingType::Insured => [new ProductOption('004', '015')],
                    InternationalTrackingType::InsuredPlus => [new ProductOption('004', '016')],
                    default => [new ProductOption('005', '026')] // Regular track and trace
                },
                ...match (Zone::isEU($recipientAddressDTO->getCountryIso())) {
                    true => [new ProductOption('101', '012')], // Parcels EU
                    false => [],
                },
            ]
        );

        //No more than 5 shipmentItems
        $reducedShipmentItemDTOs = array_slice($shipmentItemDTOs, 0, 5);

        //Line items
        $contents = [];
        foreach ($reducedShipmentItemDTOs as $shipmentItemDTO) {
            $content = new Content();
            $content->setDescription($shipmentItemDTO->getLabel());
            $content->setQuantity((string)$shipmentItemDTO->getQuantity());
            $content->setWeight((string)($shipmentItemDTO->getWeightInGrams() * $shipmentItemDTO->getQuantity()));
            $content->setValue((string)$shipmentItemDTO->getValue());
            $content->setHSTariffNr($shipmentItemDTO->getHsCode());
            $content->setCountryOfOrigin($shipmentItemDTO->getCountryOfOrigin());

            $contents[] = $content;
        }
        $customs->setContent($contents);

        $shipment->setCustoms($customs);
    }

    protected function transformResponse(
        GenerateLabelResponse $response,
    ): LabelCollection
    {
        $responseShipment = $response->getResponseShipments()[0];
        $barcode = $responseShipment->getBarcode();

        $labels = new LabelCollection();

        foreach ($responseShipment->getLabels() as $responseLabel) {
            $labels->add(
                item: new LabelDTO(
                    barcode: $barcode,
                    content: $responseLabel->getContent(),
                    outputType: match ($responseLabel->getOutputType()) {
                        default => LabelOutputType::PDF,
                        "GIF" => LabelOutputType::GIF,
                        "PNG" => LabelOutputType::PNG,
                        "JPG" => LabelOutputType::JPG,
                        "ZPL" => LabelOutputType::ZPL,
                    },
                    labelType: match ($responseLabel->getLabeltype()) {
                        default => LabelType::Label,
                        "Return Label" => LabelType::ReturnLabel,
                        "PrintcodeLabel" => LabelType::PrintcodeLabel,
                    }
                )
            );
        }

        return $labels;
    }
}

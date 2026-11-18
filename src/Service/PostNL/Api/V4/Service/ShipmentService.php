<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\V4\Service;

use Postnl\Sdk\Client\Client;
use Postnl\Sdk\Enums\Payload\AssociatedDocumentType;
use Postnl\Sdk\Enums\Payload\Bundle;
use Postnl\Sdk\Enums\Payload\Country;
use Postnl\Sdk\Enums\Payload\Currency;
use Postnl\Sdk\Enums\Payload\DeliveryConfirmation;
use Postnl\Sdk\Enums\Payload\DeliveryWindowDuration;
use Postnl\Sdk\Enums\Payload\DeliveryWindowGuaranteed;
use Postnl\Sdk\Enums\Payload\DeliveryWindowService;
use Postnl\Sdk\Enums\Payload\LabelOutputType as PostnlLabelOutputType;
use Postnl\Sdk\Enums\Payload\LabelPageOrientation;
use Postnl\Sdk\Enums\Payload\LabelPrintMethod;
use Postnl\Sdk\Enums\Payload\LabelResolution as PostnlLabelResolution;
use Postnl\Sdk\Enums\Payload\MinimalAgeCheck;
use Postnl\Sdk\Enums\Payload\ReceiverType;
use Postnl\Sdk\Enums\Payload\ShipmentType as PostnlShipmentType;
use Postnl\Sdk\Enums\Payload\TransactionCode as PostnlTransactionCode;
use Postnl\Sdk\RequestData\V4\Address;
use Postnl\Sdk\RequestData\V4\Contact;
use Postnl\Sdk\RequestData\V4\CustomerReferences;
use Postnl\Sdk\RequestData\V4\DeliveryWindow as PostnlDeliveryWindow;
use Postnl\Sdk\RequestData\V4\Dimensions;
use Postnl\Sdk\RequestData\V4\InternationalShipment\AssociatedDocument;
use Postnl\Sdk\RequestData\V4\InternationalShipment\Content;
use Postnl\Sdk\RequestData\V4\InternationalShipment\Customs;
use Postnl\Sdk\RequestData\V4\InternationalShipment\InternationalShipmentData;
use Postnl\Sdk\RequestData\V4\LabelSettings;
use Postnl\Sdk\RequestData\V4\RequestShippingItem;
use Postnl\Sdk\RequestData\V4\Services;
use Postnl\Sdk\RequestData\V4\ShipmentDelivery\DeliveryLocation;
use Postnl\Sdk\RequestData\V4\ShipmentDelivery\ShipmentDeliveryRequest;
use Postnl\Sdk\RequestData\V4\ShipmentParty;
use Postnl\Sdk\Service\Confirming\Response\ConfirmingResponseInterface;
use Postnl\Sdk\Service\Labelling\Response\LabellingResponseInterface;
use Postnl\Sdk\Service\ReturnShipment\Response\ReturnShipmentResponseInterface;
use Postnl\Sdk\Service\ReturnShipment\V4\Request\ReturnCustomerReferences;
use Postnl\Sdk\Service\ReturnShipment\V4\Request\ReturnOptions\DomesticReturnOptions;
use Postnl\Sdk\Service\ReturnShipment\V4\Request\ReturnOptions\RetourReturnOptions;
use Postnl\Sdk\Service\ReturnShipment\V4\Request\ReturnShipmentItem;
use Postnl\Sdk\Service\ReturnShipment\V4\Request\ReturnShipmentRequest;
use Postnl\Sdk\Service\ShipmentDelivery\Response\ShipmentDeliveryResponseInterface;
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
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\AgeCheck;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\ConfirmationType;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\DeliveryWindow;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\InternationalTrackingType;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelOrientation;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelOutputType;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelResolution;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelType;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\MailboxDuration;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\PackageType;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\TransactionCode;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\Zone;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

class ShipmentService
{
    public function __construct(
        protected Client          $client,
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
        $request = $this->buildShipment($shipmentDTO, $senderAddressDTO, $recipientAddressDTO, $contactDTO);
        $this->hydrateItems($request, $shipmentDTO, $shipmentItemDTOs);
        $this->hydrateLabelSettings($request, $senderAddressDTO, $labelSettingsDTO);

        if (Zone::isDomestic($recipientAddressDTO->getCountryIso())) {
            $this->hydratePickupPoint($request, $shipmentDTO);
            $this->hydrateServices($request, $shipmentOptionsDTO);
        }
        else if ($internationalShipmentDTO !== null) {
            $this->hydrateInternationalShipment($request, $internationalShipmentDTO, $shipmentItemDTOs);
        }
        else {
            throw new \RuntimeException('Shipment is international but missing international shipment data');
        }

        $response = match (true) {
            default => $this->client->shipmentDelivery()->labelConfirm($request),
            $shipmentDTO->isCreateLabel() && $shipmentDTO->isPreAnnounce() => $this->client->shipmentDelivery()->labelConfirm($request),
            $shipmentDTO->isCreateLabel() => $this->client->labelling()->requestLabel($request),
            $shipmentDTO->isPreAnnounce() => $this->client->confirming()->preAnnounceShipment($request),
        };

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
        $request = $this->buildReturnShipment(
            $shipmentDTO,
            $senderAddressDTO,
            $recipientAddressDTO,
            $contactDTO,
        );

        $this->hydrateReturnItems($request, $shipmentDTO, $shipmentItemDTOs);
        $this->hydrateLabelSettings($request, $senderAddressDTO, $labelSettingsDTO);
        $this->hydrateReturnOptions($request, $shipmentOptionsDTO);

        $response = $this->client->returns()->generateReturn($request);

        return $this->transformResponse($response);
    }

    protected function buildShipment(
        ShipmentDTO $shipmentDTO,
        AddressDTO  $senderAddressDTO,
        AddressDTO  $recipientAddressDTO,
        ContactDTO  $contactDTO,
    ): ShipmentDeliveryRequest
    {
        return (new ShipmentDeliveryRequest())
            ->shipmentType(
                shipmentType: match ($shipmentDTO->getPackageType()) {
                    PackageType::LetterBox => PostnlShipmentType::LetterBox,
                    PackageType::Packet => PostnlShipmentType::Packet,
                    default => PostnlShipmentType::Parcel,
                }
            )
            ->sender(
                sender: ShipmentParty::asSender(
                    address: new Address(
                        countryIso: Country::fromValue($senderAddressDTO->getCountryIso()),
                        houseNumber: $senderAddressDTO->getHouseNumber(),
                        postalCode: $senderAddressDTO->getPostalCode(),
                        companyName: $senderAddressDTO->getCompanyName(),
                        departmentName: $senderAddressDTO->getDepartmentName(),
                        street: $senderAddressDTO->getStreet(),
                        houseNumberAddition: $senderAddressDTO->getHouseNumberAddition(),
                        city: $senderAddressDTO->getCity(),
                    )
                )
            )
            ->receiver(
                receiver: ShipmentParty::asReceiver(
                    address: new Address(
                        countryIso: Country::fromValue($recipientAddressDTO->getCountryIso()),
                        postalCode: $recipientAddressDTO->getPostalCode(),
                        companyName: $recipientAddressDTO->getCompanyName(),
                        departmentName: $recipientAddressDTO->getDepartmentName(),
                        city: $recipientAddressDTO->getCity(),
                        addressLine: $recipientAddressDTO->getFullAddress(),
                    ),
                    contact: new Contact(
                        email: $contactDTO->getEmail(),
                        firstName: $contactDTO->getFirstName(),
                        lastName: $contactDTO->getLastName(),
                        mobileNumber: $contactDTO->getPhone(),
                    ),
                    receiverType: empty($recipientAddressDTO->getCompanyName()) ? ReceiverType::Consumer : ReceiverType::Business
                )
            )
            ->handoverDate(date: $shipmentDTO->getHandoverDate());
    }

    protected function buildReturnShipment(
        ShipmentDTO $shipmentDTO,
        AddressDTO  $senderAddressDTO,
        AddressDTO  $recipientAddressDTO,
        ContactDTO  $contactDTO,
    ): ReturnShipmentRequest
    {
        return (new ReturnShipmentRequest())
            ->shipmentType(
                shipmentType: match ($shipmentDTO->getPackageType()) {
                    PackageType::LetterBox => PostnlShipmentType::Letter,
                    default => PostnlShipmentType::Parcel,
                }
            )
            ->sender(
                sender: ShipmentParty::asReturnSender(
                    address: new Address(
                        countryIso: Country::fromValue($senderAddressDTO->getCountryIso()),
                        postalCode: $senderAddressDTO->getPostalCode(),
                        companyName: $senderAddressDTO->getCompanyName(),
                        departmentName: $senderAddressDTO->getDepartmentName(),
                        city: $senderAddressDTO->getCity(),
                        addressLine: $senderAddressDTO->getFullAddress(),
                    ),
                    contact: new Contact(
                        email: $contactDTO->getEmail(),
                        firstName: $contactDTO->getFirstName(),
                        lastName: $contactDTO->getLastName(),
                        mobileNumber: $contactDTO->getPhone(),
                    ),
                )
            )
            ->receiver(
                receiver: ShipmentParty::asReturnReceiver(
                    address: new Address(
                        countryIso: Country::fromValue($recipientAddressDTO->getCountryIso()),
                        houseNumber: $recipientAddressDTO->getHouseNumber(),
                        postalCode: $recipientAddressDTO->getPostalCode(),
                        companyName: $recipientAddressDTO->getCompanyName(),
                        departmentName: $recipientAddressDTO->getDepartmentName(),
                        street: $recipientAddressDTO->getStreet(),
                        houseNumberAddition: $recipientAddressDTO->getHouseNumberAddition(),
                        city: $recipientAddressDTO->getCity(),
                        addressLine: $recipientAddressDTO->getFullAddress(),
                    ),
                )
            );
    }

    /** @param ShipmentItemDTO[] $shipmentItemDTOs */
    protected function hydrateItems(
        ShipmentDeliveryRequest $request,
        ShipmentDTO             $shipmentDTO,
        array                   $shipmentItemDTOs,
    ): void
    {
        foreach ($shipmentItemDTOs as $item) {
            $request->addItem(
                new RequestShippingItem(
                    barcode: $shipmentDTO->getBarCode(),
                    dimensions: new Dimensions(
                        weight: $item->getWeightInGrams()
                    ),
                    customerReferences: match (is_string($shipmentDTO->getReference())) {
                        true => new CustomerReferences(
                            shipmentReference: $shipmentDTO->getReference()
                        ),
                        default => null,
                    },
                )
            );
        }
    }

    /** @param ShipmentItemDTO[] $shipmentItemDTOs */
    protected function hydrateReturnItems(
        ReturnShipmentRequest $request,
        ShipmentDTO           $shipmentDTO,
        array                 $shipmentItemDTOs,
    ): void
    {
        foreach ($shipmentItemDTOs as $item) {
            $request->addItem(
                new ReturnShipmentItem(
                    barcode: $shipmentDTO->getBarCode(),
                    dimensions: new Dimensions(
                        weight: $item->getWeightInGrams()
                    ),
                    customerReferences: match (is_string($shipmentDTO->getReference())) {
                        true => new ReturnCustomerReferences(
                            shipmentReference: $shipmentDTO->getReference()
                        ),
                        default => null,
                    },
                )
            );
        }
    }

    protected function hydrateLabelSettings(
        ShipmentDeliveryRequest|ReturnShipmentRequest $request,
        AddressDTO                                    $senderAddressDTO,
        LabelSettingsDTO                              $labelSettingsDTO,
    ): void
    {
        $request->labelSettings(
            new LabelSettings(
                outputType: match ($labelSettingsDTO->getLabelType()) {
                    default => PostnlLabelOutputType::PDF,
                    LabelOutputType::ZPL => PostnlLabelOutputType::ZPL,
                    LabelOutputType::JPG => PostnlLabelOutputType::JPG,
                    LabelOutputType::GIF => PostnlLabelOutputType::GIF,
                    LabelOutputType::PNG => PostnlLabelOutputType::PNG,
                },
                resolution: match ($labelSettingsDTO->getLabelResolution()) {
                    default => null,
                    LabelResolution::DPI_200 => PostnlLabelResolution::DPI_200,
                    LabelResolution::DPI_300 => PostnlLabelResolution::DPI_300,
                    LabelResolution::DPI_600 => PostnlLabelResolution::DPI_600,
                },
                /**
                 * Orientation was not supported in V2, labels were always printed in landscape mode,
                 * which is why the default value for V4 is Landscape.
                 */
                pageOrientation: match ($labelSettingsDTO->getLabelOrientation()) {
                    default => LabelPageOrientation::Landscape,
                    LabelOrientation::Portrait => LabelPageOrientation::Portrait,
                },
                /**
                 * Disabled. We will merge PDFs ourselves.
                 *
                 * Passing null will create a single A6 label in the 'label' field of the response.
                 * Passing LabelMergeType::SinglePdf will create a single A6 label in the 'mergedLabel' field of the response.
                 * Passing LabelMergeType::PdfA6ToA4 will create a combined A4 label in the 'mergedLabel' field of the response.
                 *
                 * mergeType: null,
                 * positioning: match ($labelSettingsDTO->getLabelPosition()) {
                 * default => null,
                 * LabelPosition::TOP_LEFT => LabelPositioning::TopLeft,
                 * LabelPosition::TOP_RIGHT => LabelPositioning::TopRight,
                 * LabelPosition::BOTTOM_LEFT => LabelPositioning::BottomLeft,
                 * LabelPosition::BOTTOM_RIGHT => LabelPositioning::BottomRight,
                 * },
                 *
                 * /**/
                printMethod: match ($request::class) {
                    ReturnShipmentRequest::class => match ($senderAddressDTO->getCountryIso()) {
                        'NL' => LabelPrintMethod::Retail,
                        'BE' => LabelPrintMethod::Consumer,
                        default => null,
                    },
                    default => null,
                }
            )
        );
    }

    protected function hydrateServices(
        ShipmentDeliveryRequest $request,
        ShipmentOptionsDTO      $shipmentOptionsDTO,
    ): void
    {
        $request->services(
            new Services(
                statedAddressOnly: $shipmentOptionsDTO->getStatedAddressOnly(),
                returnWhenNotHome: $shipmentOptionsDTO->getReturnWhenNotHome(),
                adrLq: $shipmentOptionsDTO->getAdrLq(),
                registered: $shipmentOptionsDTO->getRegistered(),
                deliveryWindow: new PostnlDeliveryWindow(
                    service: match ($shipmentOptionsDTO->getDeliveryWindow()) {
                        default => null,
                        DeliveryWindow::Evening => DeliveryWindowService::Evening,
                    },
                    guaranteedBefore: match ($shipmentOptionsDTO->getDeliveryWindow()) {
                        default => null,
                        DeliveryWindow::Guaranteed_1000 => DeliveryWindowGuaranteed::Before_10_00,
                        DeliveryWindow::Guaranteed_1200 => DeliveryWindowGuaranteed::Before_12_00,
                        DeliveryWindow::Guaranteed_1700 => DeliveryWindowGuaranteed::Before_17_00,
                    },
                    duration: match ($shipmentOptionsDTO->getMailboxDuration()) {
                        MailboxDuration::In24Hours => DeliveryWindowDuration::WITHIN_24_HOURS,
                        MailboxDuration::In48Hours => DeliveryWindowDuration::NON_24_HOURS,
                        default => null,
                    }
                ),
                minimalAgeCheck: match ($shipmentOptionsDTO->getAgeCheck()) {
                    default => null,
                    AgeCheck::Age16Plus => MinimalAgeCheck::AGE_16_PLUS,
                    AgeCheck::Age18Plus => MinimalAgeCheck::AGE_18_PLUS,
                },
                deliveryConfirmation: match ($shipmentOptionsDTO->getConfirmation()) {
                    default => null,
                    ConfirmationType::DeliveryCode => DeliveryConfirmation::DELIVERY_CODE,
                    ConfirmationType::Signature => DeliveryConfirmation::SIGNATURE,
                },
                insuredValue: $shipmentOptionsDTO->getInsuredValue(),
            )
        );
    }

    protected function hydratePickupPoint(
        ShipmentDeliveryRequest $request,
        ShipmentDTO             $shipmentDTO,
    ): void
    {
        $shipmentType = $shipmentDTO->getShipmentType();
        if (!$shipmentType instanceof PickupPoint) {
            return;
        }

        $request->deliveryLocation(
            deliveryLocation: new DeliveryLocation(
                pickupLocationId: $shipmentType->getLocationId()
            )
        );
    }

    /**
     * @param ShipmentItemDTO[] $shipmentItemDTOs
     */
    protected function hydrateInternationalShipment(
        ShipmentDeliveryRequest  $request,
        InternationalShipmentDTO $internationalShipmentDTO,
        array                    $shipmentItemDTOs
    ): void
    {
        $content = [];
        foreach ($shipmentItemDTOs as $shipmentItemDTO) {
            $content[] = new Content(
                description: $shipmentItemDTO->getLabel(),
                quantity: $shipmentItemDTO->getQuantity(),
                weight: $shipmentItemDTO->getWeightInGrams() * $shipmentItemDTO->getQuantity(),
                value: $shipmentItemDTO->getValue(),
                countryOfOrigin: Country::fromValue($shipmentItemDTO->getCountryOfOrigin()),
                hsTariffNumber: $shipmentItemDTO->getHsCode()
            );
        }

        $request->internationalShipment(
            new InternationalShipmentData(
                customs: new Customs(
                    content: $content,
                    transactionCode: match ($internationalShipmentDTO->getTransactionCode()) {
                        default => PostnlTransactionCode::SaleOfGoods,
                        TransactionCode::ReturnedGoods => PostnlTransactionCode::ReturnedGoods,
                        TransactionCode::Gift => PostnlTransactionCode::Gift, // Gift not (yet) supported by the API
                        TransactionCode::CommercialSample => PostnlTransactionCode::CommercialSample,
                        TransactionCode::Documents => PostnlTransactionCode::Documents,
                    },
                    currency: Currency::fromValue($internationalShipmentDTO->getCurrency()),
                    associatedDocument: new AssociatedDocument(
                        type: AssociatedDocumentType::Invoice,
                        number: $internationalShipmentDTO->getDocumentNumber()
                    ),
                ),
                bundle: match ($internationalShipmentDTO->getTrackingType()) {
                    InternationalTrackingType::Insured => Bundle::Insured,
                    InternationalTrackingType::InsuredPlus => Bundle::InsuredPlus,
                    InternationalTrackingType::Untracked => Bundle::Untracked,
                    default => Bundle::TrackTrace
                }
            )
        );
    }

    protected function hydrateReturnOptions(
        ReturnShipmentRequest $request,
        ShipmentOptionsDTO    $shipmentOptionsDTO,
    ): void
    {
        $request->returnOptions(
            returnOptions: new RetourReturnOptions(
                domesticReturnOptions: new DomesticReturnOptions(valuableReturn: $shipmentOptionsDTO->getInsuredValue() > 100)
            )
        );
    }

    protected function transformResponse(
        LabellingResponseInterface|ShipmentDeliveryResponseInterface|ConfirmingResponseInterface|ReturnShipmentResponseInterface $response,
    ): LabelCollection
    {
        $labels = new LabelCollection();

        foreach ($response->items() as $item) {
            if ($response instanceof ConfirmingResponseInterface) {
                if ($item->barcode) {
                    $labels->add(
                        new LabelDTO(
                            barcode: $item->barcode,
                            labelType: LabelType::Label,
                        )
                    );
                }

                if ($item->returnBarcode) {
                    $labels->add(
                        new LabelDTO(
                            barcode: $item->returnBarcode,
                            labelType: LabelType::ReturnLabel,
                        )
                    );
                }
            }

            foreach ($item->labels as $responseLabel) {
                $labels->add(
                    new LabelDTO(
                        barcode: match ($responseLabel->labelType) {
                            "Label", "PrintcodeLabel" => $item->barcode,
                            "Return Label" => $item->returnBarcode,
                            default => null,
                        },
                        content: $responseLabel->label,
                        outputType: match ($responseLabel->outputType) {
                            default => LabelOutputType::PDF,
                            PostnlLabelOutputType::GIF => LabelOutputType::GIF,
                            PostnlLabelOutputType::PNG => LabelOutputType::PNG,
                            PostnlLabelOutputType::JPG => LabelOutputType::JPG,
                            PostnlLabelOutputType::ZPL => LabelOutputType::ZPL,
                        },
                        labelType: match ($responseLabel->labelType) {
                            default => LabelType::Label,
                            "Return Label" => LabelType::ReturnLabel,
                            "PrintcodeLabel" => LabelType::PrintcodeLabel,
                        },
                    )
                );
            }
        }

        return $labels;
    }
}
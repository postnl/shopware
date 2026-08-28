<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\V4\Service;

use Postnl\Sdk\Client\Client;
use Postnl\Sdk\Enums\Payload\AssociatedDocumentType;
use Postnl\Sdk\Enums\Payload\Bundle;
use Postnl\Sdk\Enums\Payload\Country;
use Postnl\Sdk\Enums\Payload\Currency;
use Postnl\Sdk\Enums\Payload\DeliveryConfirmation;
use Postnl\Sdk\Enums\Payload\DeliveryWindowGuaranteed;
use Postnl\Sdk\Enums\Payload\DeliveryWindowService;
use Postnl\Sdk\Enums\Payload\LabelOutputType;
use Postnl\Sdk\Enums\Payload\LabelPageOrientation;
use Postnl\Sdk\Enums\Payload\LabelResolution as PostnlLabelResolution;
use Postnl\Sdk\Enums\Payload\LabelType as PostnlLabelType;
use Postnl\Sdk\Enums\Payload\MinimalAgeCheck;
use Postnl\Sdk\Enums\Payload\ReceiverType;
use Postnl\Sdk\Enums\Payload\ReturnPeriod;
use Postnl\Sdk\Enums\Payload\ShipmentType as PostnlShipmentType;
use Postnl\Sdk\Enums\Payload\TransactionCode as PostnlTransactionCode;
use Postnl\Sdk\RequestData\V4\Address;
use Postnl\Sdk\RequestData\V4\Contact;
use Postnl\Sdk\RequestData\V4\CustomerReferences;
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
use Postnl\Sdk\RequestData\V4\ShipmentDelivery\ShipmentReturnOptions;
use Postnl\Sdk\RequestData\V4\ShipmentParty;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\AddressDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ContactDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\InternationalShipmentDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\LabelSettingsDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ReturnOption\LabelInTheBox;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ReturnOptionsDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentItemDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentOptionsDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentType\PickupPoint;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\AgeCheck;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\ConfirmationType;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\DeliveryWindow;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\InternationalTrackingType;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\LabelOrientation;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\LabelResolution;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\LabelType;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\PackageType;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\TransactionCode;

class ShipmentService
{
    public function __construct(
        protected Client $client
    )
    {
    }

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
        ?ReturnOptionsDTO         $returnOptionsDTO = null,
    ): void
    {
        $request = $this->buildShipment($shipmentDTO, $senderAddressDTO, $recipientAddressDTO, $contactDTO);
        $this->hydrateItems($request, $shipmentDTO, $shipmentItemDTOs);
        $this->hydrateLabelSettings($request, $labelSettingsDTO);
        $this->hydratePickupPoint($request, $shipmentDTO);
        $this->hydrateReturnOptions($request, $returnOptionsDTO);

        // Services are only available for domestic shipments
        if($internationalShipmentDTO !== null) {
            $this->hydrateInternationalShipment($request, $internationalShipmentDTO, $shipmentItemDTOs);
        }
        else {
            $this->hydrateServices($request, $shipmentOptionsDTO);
        }

        try {
            $response = match (true) {
                default => $this->client->shipmentDelivery()->labelConfirm($request),
                $shipmentDTO->isCreateLabel() && $shipmentDTO->isPreAnnounce() => $this->client->shipmentDelivery()->labelConfirm($request),
                $shipmentDTO->isCreateLabel() => $this->client->labelling()->requestLabel($request),
                $shipmentDTO->isPreAnnounce() => $this->client->confirming()->preAnnounceShipment($request),
            };

            foreach ($response->items() as $responseItem) {
                dump($responseItem->barcode, $responseItem->labels);
            }
        } catch (\Throwable $e) {
            dd(error:$e,request:$request);
        }
        dd();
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
                    PackageType::Letter => PostnlShipmentType::Letter,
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
//                        language: (match ($contactDTO->getLanguageCode()) {
//                            'NL' => Language::NL,
//                            'FR' => Language::FR,
//                            default => Language::EN,
//                        })->value,
                    ),
                    receiverType: empty($recipientAddressDTO->getCompanyName()) ? ReceiverType::Consumer : ReceiverType::Business
                )
            )
            ->handoverDate(date: $shipmentDTO->getHandoverDate()->format(DATE_ATOM));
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

    protected function hydrateLabelSettings(
        ShipmentDeliveryRequest $request,
        LabelSettingsDTO        $labelSettingsDTO,
    ): void
    {
        $request->labelSettings(
            new LabelSettings(
                outputType: match ($labelSettingsDTO->getLabelType()) {
                    default => LabelOutputType::PDF,
                    LabelType::ZPL => LabelOutputType::ZPL,
                    LabelType::JPG => LabelOutputType::JPG,
                    LabelType::GIF => LabelOutputType::GIF,
                    LabelType::PNG => LabelOutputType::PNG,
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
                deliveryWindow: new \Postnl\Sdk\RequestData\V4\DeliveryWindow(
                    service: match ($shipmentOptionsDTO->getDeliveryWindow()) {
                        default => null,
                        DeliveryWindow::Evening => DeliveryWindowService::Evening,
                    },
                    guaranteedBefore: match ($shipmentOptionsDTO->getDeliveryWindow()) {
                        default => null,
                        DeliveryWindow::Guaranteed_1000 => DeliveryWindowGuaranteed::Before_10_00,
                        DeliveryWindow::Guaranteed_1200 => DeliveryWindowGuaranteed::Before_12_00,
                        DeliveryWindow::Guaranteed_1700 => DeliveryWindowGuaranteed::Before_17_00,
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
        ShipmentDeliveryRequest $request,
        ?InternationalShipmentDTO $shipmentData,
        array $shipmentItemDTOs
    ): void
    {
        if (!$shipmentData) {
            return;
        }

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
                    transactionCode: match($shipmentData->getTransactionCode()) {
                        default => PostnlTransactionCode::SaleOfGoods,
                        TransactionCode::RETURNED_GOODS => PostnlTransactionCode::ReturnedGoods,
//                        TransactionCode::GIFT => PostnlTransactionCode::, // Gift not (yet) supported by the API
                        TransactionCode::COMMERCIAL_SAMPLE => PostnlTransactionCode::CommercialSample,
                        TransactionCode::DOCUMENTS => PostnlTransactionCode::Documents,
                    },
                    currency: Currency::fromValue($shipmentData->getCurrency()),
                    associatedDocument: new AssociatedDocument(
                        type: AssociatedDocumentType::Invoice,
                        number: $shipmentData->getDocumentNumber()
                    ),
                ),
                bundle: match ($shipmentData->getTrackingType()) {
                    InternationalTrackingType::Insured => Bundle::Insured,
                    InternationalTrackingType::InsuredPlus => Bundle::InsuredPlus,
                    default => Bundle::TrackTrace
                }
            )
        );
    }

    protected function hydrateReturnOptions(
        ShipmentDeliveryRequest $request,
        ?ReturnOptionsDTO $returnOptionsDTO = null,
    ): void
    {
        if($returnOptionsDTO === null) {
            return;
        }

        $request->returnOptions(
            returnOptions: new ShipmentReturnOptions(
                returnPeriod: ReturnPeriod::IN_35_DAYS,
                returnAddress: new Address(
                    countryIso: Country::fromValue($returnOptionsDTO->getReturnAddress()->getCountryIso()),
                    houseNumber: $returnOptionsDTO->getReturnAddress()->getHouseNumber(),
                    postalCode: $returnOptionsDTO->getReturnAddress()->getPostalCode(),
                    companyName: $returnOptionsDTO->getReturnAddress()->getCompanyName(),
                    departmentName: $returnOptionsDTO->getReturnAddress()->getDepartmentName(),
                    street: $returnOptionsDTO->getReturnAddress()->getStreet(),
                    houseNumberAddition: $returnOptionsDTO->getReturnAddress()->getHouseNumberAddition(),
                    city: $returnOptionsDTO->getReturnAddress()->getCity(),
                    addressLine: $returnOptionsDTO->getReturnAddress()->getFullAddress(),

                ),
                labelType: match(true) {
                    $returnOptionsDTO->getReturnOption() instanceof LabelInTheBox => PostnlLabelType::LabelInTheBox,
                    default => null,
                },
            )
        );
    }
}
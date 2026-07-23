<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\V4\Service;

use Postnl\Sdk\Client\Client;
use Postnl\Sdk\Enums\Payload\Country;
use Postnl\Sdk\Enums\Payload\DeliveryConfirmation;
use Postnl\Sdk\Enums\Payload\DeliveryWindowGuaranteed;
use Postnl\Sdk\Enums\Payload\DeliveryWindowService;
use Postnl\Sdk\Enums\Payload\LabelOutputType;
use Postnl\Sdk\Enums\Payload\LabelPageOrientation;
use Postnl\Sdk\Enums\Payload\LabelResolution as PostnlLabelResolution;
use Postnl\Sdk\Enums\Payload\Language;
use Postnl\Sdk\Enums\Payload\MinimalAgeCheck;
use Postnl\Sdk\Enums\Payload\ReceiverType;
use Postnl\Sdk\Enums\Payload\ShipmentType as PostnlShipmentType;
use Postnl\Sdk\RequestData\V4\Address;
use Postnl\Sdk\RequestData\V4\Contact;
use Postnl\Sdk\RequestData\V4\CustomerReferences;
use Postnl\Sdk\RequestData\V4\Dimensions;
use Postnl\Sdk\RequestData\V4\LabelSettings;
use Postnl\Sdk\RequestData\V4\RequestShippingItem;
use Postnl\Sdk\RequestData\V4\Services;
use Postnl\Sdk\RequestData\V4\ShipmentDelivery\DeliveryLocation;
use Postnl\Sdk\RequestData\V4\ShipmentDelivery\ShipmentDeliveryRequest;
use Postnl\Sdk\RequestData\V4\ShipmentParty;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\AddressDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ContactDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\LabelSettingsDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentItemDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentOptionsDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentType\PickupShipmentType;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\AgeCheck;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\ConfirmationType;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\DeliveryWindow;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\LabelOrientation;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\LabelResolution;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\LabelType;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\PackageType;

class ShipmentService
{
    public function __construct(
        protected Client $client
    ) {}

    /**
     * @param ShipmentItemDTO[] $shipmentItemDTOs
     */
    public function createShipment(
        ShipmentDTO        $shipmentDTO,
        AddressDTO         $senderAddressDTO,
        AddressDTO         $recipientAddressDTO,
        ContactDTO         $contactDTO,
        ShipmentOptionsDTO $shipmentOptionsDTO,
        array              $shipmentItemDTOs,
        LabelSettingsDTO   $labelSettingsDTO = new LabelSettingsDTO(),
    ): void
    {
        $request = $this->buildShipment($shipmentDTO, $senderAddressDTO, $recipientAddressDTO, $contactDTO);
        $this->hydrateItems($request, $shipmentDTO, $shipmentItemDTOs);
        $this->hydrateLabelSettings($request, $labelSettingsDTO);
        $this->hydrateServices($request, $shipmentOptionsDTO);
        $this->hydratePickupPoint($request, $shipmentDTO);

        try {
            $response = match (true) {
                default => $this->client->shipmentDelivery()->labelConfirm($request),
                $shipmentDTO->isCreateLabel() && $shipmentDTO->isPreAnnounce() => $this->client->shipmentDelivery()->labelConfirm($request),
                $shipmentDTO->isCreateLabel() => $this->client->labelling()->requestLabel($request),
                $shipmentDTO->isPreAnnounce() => $this->client->confirming()->preAnnounceShipment($request),
            };

            foreach ($response->items() as $responseItem) {
                dd($responseItem->barcode, $responseItem->labels->first());
            }
        }
        catch (\Throwable $e) {
            dd($e);
        }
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
                        default => DeliveryWindowService::Daytime,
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
        if (!$shipmentType instanceof PickupShipmentType) {
            return;
        }

        $request->deliveryLocation(
            deliveryLocation: new DeliveryLocation(
                pickupLocationId: $shipmentType->getLocationId()
            )
        );
    }
}
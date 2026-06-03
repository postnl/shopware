<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\V4\Service;

use Postnl\Sdk\Client\Client;
use Postnl\Sdk\Enums\Payload\Country;
use Postnl\Sdk\Enums\Payload\LabelMergeType;
use Postnl\Sdk\Enums\Payload\LabelOutputType;
use Postnl\Sdk\Enums\Payload\LabelPageOrientation;
use Postnl\Sdk\Enums\Payload\LabelPositioning;
use Postnl\Sdk\Enums\Payload\LabelResolution as PostnlLabelResolution;
use Postnl\Sdk\Enums\Payload\Language;
use Postnl\Sdk\Enums\Payload\ReceiverType;
use Postnl\Sdk\Enums\Payload\ShipmentType as PostnlShipmentType;
use Postnl\Sdk\RequestData\V4\Address;
use Postnl\Sdk\RequestData\V4\Contact;
use Postnl\Sdk\RequestData\V4\Dimensions;
use Postnl\Sdk\RequestData\V4\LabelSettings;
use Postnl\Sdk\RequestData\V4\ShipmentDelivery\ShipmentDeliveryRequest;
use Postnl\Sdk\RequestData\V4\ShipmentParty;
use Postnl\Sdk\ResponseData\V4\ShippingItem;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\AddressDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ContactDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\LabelSettingsDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentItemDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\LabelOrientation;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\LabelPosition;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\LabelResolution;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\LabelType;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\PackageType;

class ShipmentService
{
    public function __construct(
        protected Client $client
    ) {}

    /**
     * @param ShipmentItemDTO[] $shipmentItems
     */
    public function createShipment(
        ShipmentDTO      $shipment,
        AddressDTO       $senderAddress,
        AddressDTO       $recipientAddress,
        ContactDTO       $contact,
        array            $shipmentItems,
        LabelSettingsDTO $labelSettings = new LabelSettingsDTO(),
    ): void
    {
        $request = $this->buildShipment($shipment, $senderAddress, $recipientAddress, $contact);
        $this->hydrateItems($request, $shipmentItems);
        $this->hydrateLabelSettings($request, $labelSettings);

        try {
            $response = $this->client->shipmentDelivery()->labelConfirm($request);
            foreach ($response->items() as $responseItem) {
                dd($responseItem->barcode, $responseItem->labels->first());
            }
        }
        catch (\Throwable $e) {
            dd($e);
        }
    }

    protected function buildShipment(
        ShipmentDTO $shipment,
        AddressDTO  $senderAddress,
        AddressDTO  $recipientAddress,
        ContactDTO  $contact,
    ): ShipmentDeliveryRequest
    {
        return (new ShipmentDeliveryRequest())
            ->shipmentType(
                shipmentType: match ($shipment->getPackageType()) {
                    PackageType::LETTER => PostnlShipmentType::Letter,
                    default => PostnlShipmentType::Parcel,
                }
            )
            ->sender(
                sender: ShipmentParty::asSender(
                    address: new Address(
                        countryIso: Country::fromValue($senderAddress->getCountryIso()),
                        houseNumber: $senderAddress->getHouseNumber(),
                        postalCode: $senderAddress->getPostalCode(),
                        companyName: $senderAddress->getCompanyName(),
                        departmentName: $senderAddress->getDepartmentName(),
                        street: $senderAddress->getStreet(),
                        houseNumberAddition: $senderAddress->getHouseNumberAddition(),
                        city: $senderAddress->getCity(),
                    )
                )
            )
            ->receiver(
                receiver: ShipmentParty::asReceiver(
                    address: new Address(
                        countryIso: Country::fromValue($recipientAddress->getCountryIso()),
                        postalCode: $recipientAddress->getPostalCode(),
                        companyName: $recipientAddress->getCompanyName(),
                        departmentName: $recipientAddress->getDepartmentName(),
                        city: $recipientAddress->getCity(),
                        addressLine: $recipientAddress->getStreet(),
                    ),
                    contact: new Contact(
                        email: $contact->getEmail(),
                        firstName: $contact->getFirstName(),
                        lastName: $contact->getLastName(),
                        language: match ($contact->getLanguageCode()) {
                            'NL' => Language::NL,
                            'FR' => Language::FR,
                            default => Language::EN,
                        }
                    ),
                    receiverType: empty($recipientAddress->getCompanyName()) ? ReceiverType::Consumer : ReceiverType::Business
                )
            );
    }

    /** @param ShipmentItemDTO[] $shipmentItems */
    protected function hydrateItems(
        ShipmentDeliveryRequest $payload,
        array                   $shipmentItems,
    ): void
    {
        foreach ($shipmentItems as $item) {
            $payload->addItem(
                new ShippingItem(
                    dimensions: new Dimensions(
                        weightGr: $item->getWeightInGrams()
                    ),
                )
            );
        }
    }

    protected function hydrateLabelSettings(
        ShipmentDeliveryRequest $payload,
        LabelSettingsDTO        $labelSettings,
    ): void
    {
        $payload->labelSettings(
            new LabelSettings(
                outputType: match ($labelSettings->getLabelType()) {
                    default => LabelOutputType::PDF,
                    LabelType::ZPL => LabelOutputType::ZPL,
                    LabelType::JPG => LabelOutputType::JPG,
                    LabelType::GIF => LabelOutputType::GIF,
                    LabelType::PNG => LabelOutputType::PNG,
                },
                resolution: match ($labelSettings->getLabelResolution()) {
                    default => null,
                    LabelResolution::DPI_200 => PostnlLabelResolution::DPI_200,
                    LabelResolution::DPI_300 => PostnlLabelResolution::DPI_300,
                    LabelResolution::DPI_600 => PostnlLabelResolution::DPI_600,
                },
                pageOrientation: match ($labelSettings->getLabelOrientation()) {
                    default => LabelPageOrientation::Landscape,
                    LabelOrientation::PORTRAIT => LabelPageOrientation::Portrait,
                },
                /**
                 * Passing null will create a single A6 label in the 'label' field of the response.
                 * Passing LabelMergeType::SinglePdf will create a single A6 label in the 'mergedLabel' field of the response.
                 * Passing LabelMergeType::PdfA6ToA4 will create a combined A4 label in the 'mergedLabel' field of the response.
                 */
                mergeType: null,
                positioning: match ($labelSettings->getLabelPosition()) {
                    default => null,
                    LabelPosition::TOP_LEFT => LabelPositioning::TopLeft,
                    LabelPosition::TOP_RIGHT => LabelPositioning::TopRight,
                    LabelPosition::BOTTOM_LEFT => LabelPositioning::BottomLeft,
                    LabelPosition::BOTTOM_RIGHT => LabelPositioning::BottomRight,
                },
            )
        );
    }
}
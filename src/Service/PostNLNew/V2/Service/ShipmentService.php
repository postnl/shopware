<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\V2\Service;

use Firstred\PostNL\Entity\Address;
use Firstred\PostNL\Entity\Contact;
use Firstred\PostNL\Entity\Dimension;
use Firstred\PostNL\Entity\Shipment;
use Firstred\PostNL\PostNL;
use PostNL\Shopware6\Service\PostNL\Label\PrinterFileType;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\AddressDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ContactDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\LabelSettingsDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentItemDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\LabelResolution;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\LabelType;

class ShipmentService
{
    public function __construct(
        protected PostNL $client
    ) {}

    /**
     * @param ShipmentItemDTO[] $shipmentItems
     */
    public function createShipment(
        ShipmentDTO      $shipmentDTO,
        AddressDTO       $senderAddressDTO,
        AddressDTO       $recipientAddressDTO,
        ContactDTO       $contactDTO,
        array            $shipmentItemDTOs,
        LabelSettingsDTO $labelSettingsDTO = new LabelSettingsDTO(),
    ): void
    {
        if(!$shipmentDTO->isCreateLabel()) {
            throw new \Exception(sprintf('This method is for creating labels only. Use "%s" instead for preannouncements only.', self::class . '::createPreAnnouncement'));
        }

        $shipment = $this->buildShipment($shipmentDTO, $senderAddressDTO, $recipientAddressDTO, $contactDTO);
        $this->hydrateItems($shipment, $shipmentItemDTOs);

        $printerType = $this->getPrinterType($labelSettingsDTO);

        try {
            $response = $this->client->generateLabel($shipment, $printerType, $shipmentDTO->isPreAnnounce());

            foreach ($response->getResponseShipments() as $responseItem) {
                dd($responseItem->getBarcode(), $responseItem->getLabels()[0]);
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
        $shipment->setProductCodeDelivery($shipmentDTO->getProductCode());
        $shipment->setDeliveryAddress('01');

        return $shipment;
    }

    /** @param ShipmentItemDTO[] $shipmentItemDTOs */
    protected function hydrateItems(
        Shipment $payload,
        array    $shipmentItemDTOs,
    ): void
    {
        $totalWeight = 0;
        foreach ($shipmentItemDTOs as $item) {
            $totalWeight += $item->getWeightInGrams();
        }

        $payload->setDimension(new Dimension((string)$totalWeight));
    }

    protected function getPrinterType(LabelSettingsDTO $labelSettingsDTO): string
    {
        $prefix = match ($labelSettingsDTO->getLabelType()) {
            LabelType::GIF => PrinterFileType::GIFPrefix,
            LabelType::JPG => PrinterFileType::JPGPrefix,
            LabelType::ZPL => PrinterFileType::ZPLPrefix,
            default => PrinterFileType::PDFPrefix,
        };

        if ($labelSettingsDTO->getLabelType() !== LabelType::PDF && $labelSettingsDTO->getLabelResolution()) {
            $resolution = match ($labelSettingsDTO->getLabelResolution()) {
                LabelResolution::DPI_200 => '200',
                LabelResolution::DPI_300 => '300',
                LabelResolution::DPI_600 => '600',
            };
            $prefix .= ' ' . $resolution;
        }

        return $prefix;
    }
}

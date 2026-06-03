<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\V4\Service;

use Postnl\Sdk\Client\Client;
use Postnl\Sdk\Enums\Payload\Country;
use Postnl\Sdk\Enums\Payload\Language;
use Postnl\Sdk\Enums\Payload\ReceiverType;
use Postnl\Sdk\RequestData\V4\Address;
use Postnl\Sdk\RequestData\V4\Contact;
use Postnl\Sdk\RequestData\V4\Dimensions;
use Postnl\Sdk\RequestData\V4\ShipmentDelivery\ShipmentDeliveryRequest;
use Postnl\Sdk\RequestData\V4\ShipmentParty;
use Postnl\Sdk\ResponseData\V4\ShippingItem;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\AddressDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ContactDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentDTO;
use PostNL\Shopware6\Service\PostNLNew\Common\DTO\ShipmentItemDTO;

class ShipmentService
{
    public function __construct(
        protected Client $client
    ) {}

    /** @param ShipmentItemDTO[] $shipmentItems */
    public function createShipment(
        ShipmentDTO $shipment,
        AddressDTO  $senderAddress,
        AddressDTO  $recipientAddress,
        ContactDTO  $contact,
        array       $shipmentItems,
    ): void
    {
        $request = $this->buildShipment($shipment, $senderAddress, $recipientAddress, $contact);
        $this->hydrateItems($request, $shipmentItems);

        $this->client->shipmentDelivery()->labelConfirm($request);
    }

    protected function buildShipment(
        ShipmentDTO $shipment,
        AddressDTO  $senderAddress,
        AddressDTO  $recipientAddress,
        ContactDTO  $contact,
    ): ShipmentDeliveryRequest
    {
        return (new ShipmentDeliveryRequest())
            ->shipmentType()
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
}
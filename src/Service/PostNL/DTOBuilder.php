<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL;

use PostNL\Shopware6\Defaults;
use PostNL\Shopware6\Entity\Product\ProductEntity;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\LabelSettingsDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ReturnOption\LabelInTheBox;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ReturnOptionsDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentDateDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentItemDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentOptionsDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\AgeCheck;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\ConfirmationType;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\DeliveryWindow;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelOrientation;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelOutputType;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelResolution;
use PostNL\Shopware6\Struct\Config\ConfigStruct;
use PostNL\Shopware6\Struct\Config\ReturnAddressStruct;
use PostNL\Shopware6\Struct\Config\SenderAddressStruct;
use Shopware\Core\Checkout\Customer\Aggregate\CustomerAddress\CustomerAddressEntity;
use Shopware\Core\Checkout\Order\Aggregate\OrderAddress\OrderAddressEntity;
use Shopware\Core\Checkout\Order\Aggregate\OrderLineItem\OrderLineItemEntity;

class DTOBuilder
{
    public static function buildShipmentDateDTO(ConfigStruct $config): ShipmentDateDTO
    {
        return new ShipmentDateDTO(
            cutoffTime: $config->getCutOffTime(),
            handoverDays: array_map(
                fn(string $day) => (int)$day,
                $config->getDropoffDays()
            ),
            handoverDelayInDays: $config->getShippingDuration(),
            deliveryWindows: array_map(
                fn(string $option) => match ($option) {
                    default => DeliveryWindow::DayTime,
                    'Evening' => DeliveryWindow::Evening,
                },
                $config->getDeliveryOptions()
            ),
        );
    }

    public static function buildLabelSettingsDTO(ConfigStruct $config): LabelSettingsDTO
    {
        // TODO Actually get these from config at some point when introducing types other than pdf.
        return new LabelSettingsDTO(
            labelOrientation: LabelOrientation::Landscape,
            labelType: LabelOutputType::PDF,
            labelResolution: LabelResolution::DPI_300,
        );
    }

    public static function buildAddressDTOFromAddressEntity(CustomerAddressEntity|OrderAddressEntity $address): AddressDTO
    {
        return new AddressDTO(
            countryIso: $address->getCountry()?->getIso() ?? throw new \InvalidArgumentException(),
            postalCode: $address->getZipcode(),
            fullAddress: $address->getStreet(),
            city: $address->getCity(),
            companyName: $address->getCompany(),
            departmentName: $address->getDepartment(),
        );
    }

    public static function buildAddressDTOFromSenderAddressConfiguration(SenderAddressStruct $address)
    {
        return new AddressDTO(
            countryIso: $address->getCountrycode(),
            postalCode: $address->getZipcode(),
            street: $address->getStreet(),
            houseNumber: $address->getHouseNr(),
            houseNumberAddition: $address->getHouseNrExt(),
            city: $address->getCity(),
            companyName: $address->getCompanyName(),
        );
    }

    public static function buildShipmentOptions(ProductEntity $product): ShipmentOptionsDTO
    {
        return new ShipmentOptionsDTO(
            productCode: $product->getProductCodeDelivery(),
            statedAddressOnly: $product->getHomeAlone() ?: null,
            returnWhenNotHome: $product->getReturnIfNotHome() ?: null,
            adrLq: null,
            registered: true,
            ageCheck: $product->getAgeCheck() ? AgeCheck::Age18Plus : null,
            confirmation: $product->getSignature() ? ConfirmationType::Signature : null,
        );
    }

    public static function buildShipmentItemDTO(OrderLineItemEntity $item, ConfigStruct $config): ShipmentItemDTO
    {
        return new ShipmentItemDTO(
            label: $item->getLabel(),
            quantity: $item->getQuantity(),
            weightInGrams: (int)round((($item->getPayloadValue(Defaults::LINEITEM_PAYLOAD_WEIGHT_KEY) ?? 0) * $item->getQuantity()) * 1000),
            hsCode: $item->getPayloadValue(Defaults::LINEITEM_PAYLOAD_TARIFF_KEY) ?? $config->getFallbackHSCode() ?? '0000000000',
            countryOfOrigin: $item->getPayloadValue(Defaults::LINEITEM_PAYLOAD_ORIGIN_KEY) ?? $config->getSenderAddress()->getCountrycode(),
            value: $item->getPrice()->getTotalPrice(),
        );
    }

    public static function buildReturnOptionsDTO(ConfigStruct $config)
    {
        $returnAddress = $config->getReturnAddress();
        $address = new AddressDTO(
            countryIso: $returnAddress->getCountrycode(),
            postalCode: $returnAddress->getZipcode(),
            city: $returnAddress->getCity(),
            companyName: $returnAddress->getCompanyName(),
        );

        if($returnAddress->getCountrycode() === 'NL' && !$returnAddress->isUseHomeAddress()) {
            $address->setFullAddress($returnAddress->getStreet());
        } else {
            $address->setStreet($returnAddress->getStreet());
            $address->setHouseNumber($returnAddress->getHouseNr());
            $address->setHouseNumberAddition($returnAddress->getHouseNrExt());
        }

        return new ReturnOptionsDTO(
            address: $address,
            option: new LabelInTheBox(), // There's only one. Don't build this if don't need return label
        );
    }
}
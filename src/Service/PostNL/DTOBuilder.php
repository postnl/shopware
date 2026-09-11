<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL;

use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\AddressDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ShipmentDateDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\DeliveryWindow;
use PostNL\Shopware6\Struct\Config\ConfigStruct;
use PostNL\Shopware6\Struct\Config\ReturnAddressStruct;
use PostNL\Shopware6\Struct\Config\SenderAddressStruct;
use Shopware\Core\Checkout\Customer\Aggregate\CustomerAddress\CustomerAddressEntity;
use Shopware\Core\Checkout\Order\Aggregate\OrderAddress\OrderAddressEntity;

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
    
    public static function buildAddressDTOFromConfigAddress(SenderAddressStruct|ReturnAddressStruct $address) {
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
}
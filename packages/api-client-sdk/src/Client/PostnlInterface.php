<?php

declare(strict_types=1);

namespace Postnl\Sdk\Client;

use Postnl\Sdk\Enums\Version;
use Postnl\Sdk\Service\Checkout\CheckoutInterface;
use Postnl\Sdk\Service\ReturnShipment\ReturnShipmentInterface;
use Postnl\Sdk\Service\ShipmentDelivery\ShipmentDeliveryInterface;

interface PostnlInterface
{
    public function checkout(Version $version): CheckoutInterface;

    public function returnShipment(Version $version): ReturnShipmentInterface;

    public function shipmentDelivery(Version $version): ShipmentDeliveryInterface;
}

<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\Common\DTO;

use PostNL\Shopware6\Service\PostNLNew\Common\Enum\PackageType;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\ShipmentType;
use Shopware\Core\Framework\Struct\Struct;

class ShipmentDTO extends Struct
{
    public function __construct(
        protected ShipmentType $shipmentType,
        protected PackageType $packageType,
        protected ?string $productCode = null,
        protected ?string $pickupLocationId = null,
    ) {}
}
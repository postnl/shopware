<?php

declare(strict_types=1);

namespace Postnl\Sdk\Service\ReturnShipment\V4\Response;

use Postnl\Sdk\Client\AbstractApiResponse;
use Postnl\Sdk\ResponseData\V4\ShippingItemsCollection;

final class GenerateReturnResponse extends AbstractApiResponse
{
    /**
     * Create from decoded JSON data
     * @throws \JsonException
     */
    public function collection(): ShippingItemsCollection
    {
        return ShippingItemsCollection::fromArray($this->toArray()['items'] ?? []);
    }
}

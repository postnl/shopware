<?php

namespace Postnl\Sdk\Service\Labelling\V4\Response;

use Postnl\Sdk\Client\AbstractApiResponse;
use Postnl\Sdk\ResponseData\V4\ShippingItemsCollection;

class LabellingResponse extends AbstractApiResponse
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

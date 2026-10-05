<?php

namespace PostNL\Shopware6\Service\PostNL;

use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\PostalCodeDTO;
use PostNL\Shopware6\Service\PostNL\Factory\ClientFactory;
use PostNL\Shopware6\Struct\PostalCodeCollection;
use Shopware\Core\System\SalesChannel\SalesChannelContext;

class PostalCodeService
{
    public function __construct(
        protected ClientFactory $clientFactory
    ) {}

    public function checkPostalCode(
        SalesChannelContext $context,
        string              $postalCode,
        int                 $houseNumber,
        string              $houseNumberAddition = null
    ): PostalCodeCollection
    {
        $client = $this->clientFactory->createClientForSalesChannel($context->getSalesChannelId(), $context->getContext());

        $postalCodeDTO = new PostalCodeDTO($postalCode, $houseNumber, $houseNumberAddition);

        $response = $client->checkPostcode($postalCodeDTO);

        return PostalCodeCollection::createFromPostalCodeResponse($response);
    }
}

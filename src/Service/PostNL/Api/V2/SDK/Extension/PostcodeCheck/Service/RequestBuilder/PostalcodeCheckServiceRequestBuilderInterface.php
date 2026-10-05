<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\V2\SDK\Extension\PostcodeCheck\Service\RequestBuilder;

use Firstred\PostNL\Exception\InvalidArgumentException;
use Firstred\PostNL\Exception\InvalidConfigurationException;
use PostNL\Shopware6\Service\PostNL\Api\V2\SDK\Extension\PostcodeCheck\Entity\Request\PostalCode;
use Psr\Http\Message\RequestInterface;

/**
 * @since 2.0.0
 *
 * @internal
 */
interface PostalcodeCheckServiceRequestBuilderInterface
{
    /**
     * Build the 'generate barcode' HTTP request.
     *
     * @param PostalCode $postalCode
     *
     * @return RequestInterface
     *
     * @throws InvalidArgumentException
     * @throws InvalidConfigurationException
     *
     * @since 2.0.0
     */
    public function buildPostalcodeCheckRequest(PostalCode $postalCode): RequestInterface;
}

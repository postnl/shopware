<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\V2\SDK\Extension\ActivateReturn\Service;

use Firstred\PostNL\Exception\CifDownException;
use Firstred\PostNL\Exception\CifException;
use Firstred\PostNL\Exception\HttpClientException;
use Firstred\PostNL\Exception\InvalidArgumentException;
use Firstred\PostNL\Exception\InvalidConfigurationException;
use Firstred\PostNL\Exception\ResponseException;
use Firstred\PostNL\Service\ServiceInterface;
use PostNL\Shopware6\Service\PostNL\Api\V2\SDK\Extension\ActivateReturn\Entity\Request\ActivateReturn;
use PostNL\Shopware6\Service\PostNL\Api\V2\SDK\Extension\ActivateReturn\Entity\Response\ActivateReturnResponse;

interface ActivateReturnServiceInterface extends ServiceInterface
{
    /**
     * @param ActivateReturn $activateReturn
     * @return ActivateReturnResponse
     * @throws CifDownException
     * @throws CifException
     * @throws HttpClientException
     * @throws ResponseException
     * @throws InvalidConfigurationException
     * @throws InvalidArgumentException
     */
    public function activateReturn(ActivateReturn $activateReturn): ActivateReturnResponse;
}

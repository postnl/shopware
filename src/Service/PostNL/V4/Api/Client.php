<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\V4\Api;

use PostNL\Shopware6\Service\PostNL\Common\Api\ClientInterface;
use PostNL\Shopware6\Service\PostNL\Common\DTO\RequestInterface;
use PostNL\Shopware6\Service\PostNL\Common\DTO\ResponseInterface;

class Client implements ClientInterface
{
    public function __construct(
        protected \Postnl\Sdk\Client\Client $client
    ) {}

    public function getPostalCode(RequestInterface $request): ResponseInterface
    {
        throw new \RuntimeException('Not implemented');
    }

    public function generateBarcode(RequestInterface $request): ResponseInterface
    {
        throw new \RuntimeException('Not implemented');
    }

    public function generateBarcodesByCountryCodes(RequestInterface $request): ResponseInterface
    {
        throw new \RuntimeException('Not implemented');
    }

    public function activateReturn(RequestInterface $request): ResponseInterface
    {
        throw new \RuntimeException('Not implemented');
    }

    public function sendShipments(RequestInterface $request): ResponseInterface
    {
        throw new \RuntimeException('Not implemented');
    }

    public function getLocation(RequestInterface $request): ResponseInterface
    {
        throw new \RuntimeException('Not implemented');
    }

    public function getNearestLocations(RequestInterface $request): ResponseInterface
    {
        throw new \RuntimeException('Not implemented');
    }

    public function getDeliveryData(RequestInterface $request): ResponseInterface
    {
        throw new \RuntimeException('Not implemented');
    }

    public function getSentDate(RequestInterface $request): ResponseInterface
    {
        throw new \RuntimeException('Not implemented');
    }

    public function getTimeFrames(RequestInterface $request): ResponseInterface
    {
        throw new \RuntimeException('Not implemented');
    }
}
<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\V2\Api;

use PostNL\Shopware6\Service\PostNL\Common\Api\ClientInterface;
use PostNL\Shopware6\Service\PostNL\Common\DTO\Barcode\GenerateBarcodeRequest;
use PostNL\Shopware6\Service\PostNL\Common\DTO\Barcode\GenerateBarcodeResponse;
use PostNL\Shopware6\Service\PostNL\Common\DTO\RequestInterface;
use PostNL\Shopware6\Service\PostNL\Common\DTO\ResponseInterface;
use Firstred\PostNL\PostNL;

class Client implements ClientInterface
{
    public function __construct(
        protected PostNL $client
    ) {}

    public function getPostalCode(RequestInterface $request): ResponseInterface
    {
        throw new \RuntimeException('Not implemented');
    }

    public function generateBarcode(RequestInterface $request): ResponseInterface
    {
        if (!$request instanceof GenerateBarcodeRequest) {
            throw new \InvalidArgumentException('Invalid request type');
        }

        $response = $this->client->generateBarcode($request->getType());

        return new GenerateBarcodeResponse($response->getBarcode());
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
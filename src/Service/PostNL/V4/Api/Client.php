<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\V4\Api;

use PostNL\Shopware6\Service\PostNL\Common\Api\ClientInterface;
use PostNL\Shopware6\Service\PostNL\Common\DTO\Barcode\GenerateBarcodeRequest;
use PostNL\Shopware6\Service\PostNL\Common\DTO\Barcode\GenerateBarcodeResponse;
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
        if (!$request instanceof GenerateBarcodeRequest) {
            throw new \InvalidArgumentException('Invalid request type');
        }

        $barcodesService = $this->client->barcodes();

        $sdkRequest = new \Postnl\Sdk\Service\Barcode\V4\Request\BarcodeRequest(
            customerNumber: $request->getCustomerNumber(),
            customerCode: $request->getCustomerCode(),
            serieStart: $request->getSerieStart(),
            serieEnd: $request->getSerieEnd(),
            numberOfBarcodes: $request->getNumberOfBarcodes()
        );

        $sdkResponse = $barcodesService->generateBarcode($sdkRequest);

        $barcodeStrings = [];
        foreach ($sdkResponse->barcodes() as $barcode) {
            $barcodeStrings[] = $barcode->get();
        }

        return new GenerateBarcodeResponse($barcodeStrings);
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
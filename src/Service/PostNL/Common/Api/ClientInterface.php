<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Common\Api;

use PostNL\Shopware6\Service\PostNL\Common\DTO\RequestInterface;
use PostNL\Shopware6\Service\PostNL\Common\DTO\ResponseInterface;

interface ClientInterface
{
    public function getPostalCode(RequestInterface $request): ResponseInterface;
    public function generateBarcode(RequestInterface $request): ResponseInterface;
    public function generateBarcodesByCountryCodes(RequestInterface $request): ResponseInterface;
    public function activateReturn(RequestInterface $request): ResponseInterface;
    public function sendShipments(RequestInterface $request): ResponseInterface;
    public function getLocation(RequestInterface $request): ResponseInterface;
    public function getNearestLocations(RequestInterface $request): ResponseInterface;
    public function getDeliveryData(RequestInterface $request): ResponseInterface;
    public function getSentDate(RequestInterface $request): ResponseInterface;
    public function getTimeFrames(RequestInterface $request): ResponseInterface;
}
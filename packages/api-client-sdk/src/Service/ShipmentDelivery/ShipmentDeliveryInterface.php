<?php

declare(strict_types=1);

namespace Postnl\Sdk\Service\ShipmentDelivery;

use Postnl\Sdk\Exception\HttpException;
use Postnl\Sdk\RequestData\Interfaces\RequestPayloadInterface;
use Postnl\Sdk\Service\ShipmentDelivery\V4\Response\LabelConfirmResponse;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\RequestExceptionInterface;

interface ShipmentDeliveryInterface
{
    /**
     * @param RequestPayloadInterface $payload
     * @return LabelConfirmResponse
     * @throws ClientExceptionInterface
     * @throws RequestExceptionInterface
     * @throws HttpException
     */
    public function labelConfirm(RequestPayloadInterface $payload): LabelConfirmResponse;
}

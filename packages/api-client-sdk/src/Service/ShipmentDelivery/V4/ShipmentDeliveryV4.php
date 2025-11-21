<?php

declare(strict_types=1);

namespace Postnl\Sdk\Service\ShipmentDelivery\V4;

use GuzzleHttp\RequestOptions;
use Postnl\Sdk\Enums\HttpMethod;
use Postnl\Sdk\RequestData\Interfaces\RequestPayloadInterface;
use Postnl\Sdk\Service\ShipmentDelivery\ShipmentDeliveryInterface;
use Postnl\Sdk\Service\ShipmentDelivery\V4\Response\LabelConfirmResponse;
use Postnl\Sdk\Transport\HttpTransport;

final readonly class ShipmentDeliveryV4 implements ShipmentDeliveryInterface
{
    public function __construct(private HttpTransport $httpTransport)
    {
    }

    /**
     * @inheritDoc
     */
    public function labelConfirm(RequestPayloadInterface $payload): LabelConfirmResponse
    {
        return new LabelConfirmResponse(
            $this->httpTransport->request(
                HttpMethod::POST,
                '/shipment/delivery/v4/labelconfirm',
                [RequestOptions::JSON => $payload->toArray()]
            )
        );
    }
}

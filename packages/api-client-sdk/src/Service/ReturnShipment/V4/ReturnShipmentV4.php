<?php

declare(strict_types=1);

namespace Postnl\Sdk\Service\ReturnShipment\V4;

use GuzzleHttp\RequestOptions;
use Postnl\Sdk\Enums\HttpMethod;
use Postnl\Sdk\RequestData\Interfaces\RequestPayloadInterface;
use Postnl\Sdk\Service\ReturnShipment\ReturnShipmentInterface;
use Postnl\Sdk\Service\ReturnShipment\V4\Response\GenerateReturnResponse;
use Postnl\Sdk\Transport\HttpTransport;

final readonly class ReturnShipmentV4 implements ReturnShipmentInterface
{
    public function __construct(private HttpTransport $httpTransport)
    {
    }

    /**
     * @inheritDoc
     */
    public function generateReturn(RequestPayloadInterface $payload): GenerateReturnResponse
    {
        return new GenerateReturnResponse(
            $this->httpTransport->request(
                HttpMethod::POST,
                '/shipment/delivery/v4/return/generate',
                [RequestOptions::JSON => $payload->toArray()]
            )
        );
    }
}

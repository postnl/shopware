<?php

namespace Postnl\Sdk\Service\Labelling\V4;

use GuzzleHttp\RequestOptions;
use Postnl\Sdk\Enums\HttpMethod;
use Postnl\Sdk\RequestData\Interfaces\RequestPayloadInterface;
use Postnl\Sdk\Service\Labelling\LabellingInterface;
use Postnl\Sdk\Service\Labelling\V4\Response\LabellingResponse;
use Postnl\Sdk\Transport\HttpTransport;

final readonly class LabellingV4 implements LabellingInterface
{
    public function __construct(private HttpTransport $httpTransport)
    {
    }

    /**
     * @inheritDoc
     */
    public function requestLabel(RequestPayloadInterface $payload): LabellingResponse
    {
        return new LabellingResponse(
            $this->httpTransport->request(
                HttpMethod::POST,
                '/shipment/delivery/v4/label',
                [RequestOptions::JSON => $payload->toArray()]
            )
        );
    }
}

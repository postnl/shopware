<?php

namespace Postnl\Sdk\Service\Labelling;

use Postnl\Sdk\RequestData\Interfaces\RequestPayloadInterface;
use Postnl\Sdk\Service\Labelling\V4\Response\LabellingResponse;
use Postnl\Sdk\Service\ReturnShipment\V4\Request\ReturnShipmentRequest;

interface LabellingInterface
{
    /**
     * @param ReturnShipmentRequest $payload
     * @return LabellingResponse
     */
    public function requestLabel(RequestPayloadInterface $payload): LabellingResponse;
}

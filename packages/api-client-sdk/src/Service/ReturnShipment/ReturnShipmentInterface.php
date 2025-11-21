<?php

declare(strict_types=1);

namespace Postnl\Sdk\Service\ReturnShipment;

use Postnl\Sdk\Service\ReturnShipment\V4\Request\ReturnShipmentRequest;
use Postnl\Sdk\Service\ReturnShipment\V4\Response\GenerateReturnResponse;

interface ReturnShipmentInterface
{
    /**
     * @param ReturnShipmentRequest $payload
     * @return GenerateReturnResponse
     */
    public function generateReturn(ReturnShipmentRequest $payload): GenerateReturnResponse;
}

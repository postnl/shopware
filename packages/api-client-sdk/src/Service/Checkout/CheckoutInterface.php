<?php

declare(strict_types=1);

namespace Postnl\Sdk\Service\Checkout;

use Postnl\Sdk\Client\ApiResponses\V1\CheckoutResponse;

interface CheckoutInterface
{
    /**
     * @param list<array<string, mixed>> $payload
     * @return CheckoutResponse
     */
    public function checkoutDetails(array $payload): CheckoutResponse;
}

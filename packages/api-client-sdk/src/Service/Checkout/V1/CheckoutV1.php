<?php

declare(strict_types=1);

namespace Postnl\Sdk\Service\Checkout\V1;

use GuzzleHttp\RequestOptions;
use Postnl\Sdk\Client\ApiResponses\V1\CheckoutResponse;
use Postnl\Sdk\Enums\HttpMethod;
use Postnl\Sdk\Service\Checkout\CheckoutInterface;
use Postnl\Sdk\Transport\HttpTransport;

final readonly class CheckoutV1 implements CheckoutInterface
{
    public function __construct(private HttpTransport $client)
    {
    }

    /**
     * @deprecated
     * @inheritDoc
     */
    public function checkoutDetails(array $payload): CheckoutResponse
    {
        return new CheckoutResponse(
            $this->client->request(
                HttpMethod::POST,
                '/shipment/v1/checkout', // TODO: old V1 endpoint
                [RequestOptions::JSON => $payload]
            )
        );
    }
}

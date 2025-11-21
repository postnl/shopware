<?php

declare(strict_types=1);

namespace Postnl\Sdk\Client;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\ClientInterface as GuzzleClientInterface;
use GuzzleHttp\RequestOptions;
use Postnl\Sdk\Config\ClientConfig;
use Postnl\Sdk\Enums\Version;
use Postnl\Sdk\Logger\Redactors\LogRedactor;
use Postnl\Sdk\Logger\Redactors\RedactorInterface;
use Postnl\Sdk\Middlewares\MiddlewareStackBuilder;
use Postnl\Sdk\Service\Checkout\CheckoutFactory;
use Postnl\Sdk\Service\Checkout\CheckoutInterface;
use Postnl\Sdk\Service\Labelling\LabellingFactory;
use Postnl\Sdk\Service\Labelling\LabellingInterface;
use Postnl\Sdk\Service\ReturnShipment\ReturnShipmentFactory;
use Postnl\Sdk\Service\ReturnShipment\ReturnShipmentInterface;
use Postnl\Sdk\Service\ShipmentDelivery\ShipmentDeliveryFactory;
use Postnl\Sdk\Service\ShipmentDelivery\ShipmentDeliveryInterface;
use Postnl\Sdk\Transport\HttpTransport;
use Psr\Http\Client\ClientInterface as Psr18ClientInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Entry point (Facade) to call domain services as fluent interface
 */
final class Postnl implements PostnlInterface
{
    private ?HttpTransport $transport = null;

    /**
     * @param ClientConfig $config
     * @param GuzzleClientInterface|Psr18ClientInterface|null $httpClient
     * @param RedactorInterface|null $redactor
     * @param LoggerInterface|null $logger
     */
    public function __construct(
        ClientConfig $config,
        private GuzzleClientInterface|Psr18ClientInterface|null $httpClient = null,
        ?RedactorInterface $redactor = null,
        ?LoggerInterface $logger = null
    ) {
        $this->httpClient = $httpClient ?? new GuzzleClient([
            'base_uri'                      => $config->baseUri,
            RequestOptions::TIMEOUT         => $config->timeout,
            RequestOptions::CONNECT_TIMEOUT => $config->connectTimeout,
            RequestOptions::VERIFY          => $config->verifySsl,
            RequestOptions::DEBUG           => $config->debug,
            'handler' => (new MiddlewareStackBuilder())
                ->withDefaults(config: $config, logger: $logger, redactor: $redactor)
                ->build(),
        ]);
    }

    /**
     * Build the internal executor, lazily memoized transport (not exposed to user code).
     */
    private function makeTransport(): HttpTransport
    {
        return $this->transport ??= new HttpTransport($this->httpClient);
    }

    /**
     * @param Version $version
     * @return CheckoutInterface
     */
    public function checkout(Version $version): CheckoutInterface
    {
        return CheckoutFactory::create($version, $this->makeTransport());
    }

    /**
     * @param Version $version
     * @return ReturnShipmentInterface
     */
    public function returnShipment(Version $version): ReturnShipmentInterface
    {
        return ReturnShipmentFactory::create($version, $this->makeTransport());
    }

    /**
     * @param Version $version
     * @return LabellingInterface
     */
    public function labelling(Version $version): LabellingInterface
    {
        return LabellingFactory::create($version, $this->makeTransport());
    }

    /**
     * @param Version $version
     * @return ShipmentDeliveryInterface
     */
    public function shipmentDelivery(Version $version): ShipmentDeliveryInterface
    {
        return ShipmentDeliveryFactory::create($version, $this->makeTransport());
    }
}

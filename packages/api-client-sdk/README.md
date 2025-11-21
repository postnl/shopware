# PostNL PHP SDK

This SDK provides basic wrappers around the PostNL v4 APIs.

## Installation

```bash
composer require postnl/sdk
```

## Quick start

```php
<?php
use Postnl\Sdk\Client\PostNLClient;
use Postnl\Sdk\Service\ShipmentService;

$client = new PostNLClient('your-api-key', 'https://api.sandbox.postnl.nl/');
$shipmentService = new ShipmentService($client);

$response = $shipmentService->createShipment([
    // shipment payload
]);
```

## Extensibility

Services are organised per API version. Additional services can be added to the
`src/Service` directory.

## Testing

Run PHPUnit, PHPStan and PHPCS:

```bash
composer test
```

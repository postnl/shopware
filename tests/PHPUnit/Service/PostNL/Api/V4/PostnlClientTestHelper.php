<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\V4;

use Postnl\Sdk\Client\Client as PostnlClient;
use Postnl\Sdk\Enums\Version;

trait PostnlClientTestHelper
{
    private function createPostnlClient(array $services = [], ?object $extensions = null): PostnlClient
    {
        $reflection = new \ReflectionClass(PostnlClient::class);
        $client = $reflection->newInstanceWithoutConstructor();

        $apiVersionProp = $reflection->getProperty('apiVersion');
        $apiVersionProp->setAccessible(true);
        $apiVersionProp->setValue($client, Version::V4);

        $servicesProp = $reflection->getProperty('services');
        $servicesProp->setAccessible(true);

        $formattedServices = [];
        foreach ($services as $interface => $service) {
            $formattedServices[$interface . ':4'] = $service;
        }
        $servicesProp->setValue($client, $formattedServices);

        if ($extensions !== null) {
            $extensionsProp = $reflection->getProperty('extensions');
            $extensionsProp->setAccessible(true);
            $extensionsProp->setValue($client, $extensions);
        }

        return $client;
    }

    private function createSdkCollection(string $className, array $items): object
    {
        $reflection = new \ReflectionClass($className);
        $instance = $reflection->newInstanceWithoutConstructor();
        $prop = $reflection->getProperty('items');
        $prop->setAccessible(true);
        $prop->setValue($instance, $items);

        return $instance;
    }
}

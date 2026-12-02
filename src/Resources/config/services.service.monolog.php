<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Monolog\Handler\RotatingFileHandler;
use Monolog\Level;
use Monolog\Logger;
use Monolog\Processor\IntrospectionProcessor;
use Monolog\Processor\UidProcessor;
use PostNL\Shopware6\Service\Monolog\Factory\LoggerFactory;
use PostNL\Shopware6\Service\Monolog\Processor\AnonymizeIPProcessor;
use PostNL\Shopware6\Service\Monolog\Processor\SessionProcessor;
use Shopware\Core\Framework\Log\Monolog\DoctrineSQLHandler;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Bridge\Monolog\Processor\ConsoleCommandProcessor;
use Symfony\Bridge\Monolog\Processor\RouteProcessor;
use Symfony\Bridge\Monolog\Processor\WebProcessor;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->defaults()
             ->public();

    $services->set('postnl.logger', Logger::class)
             ->arg('$name', 'PostNL')
             ->arg(
                 '$handlers',
                 [
                     service('postnl.logger.handler.file'),
                     service('postnl.logger.handler.sql'),
                 ]
             )
             ->arg(
                 '$processors',
                 [
                     service('postnl.logger.processor.uid'),
                     service('postnl.logger.processor.introspection'),
                     service('postnl.logger.processor.web'),
                     service('postnl.logger.processor.console'),
                     service('postnl.logger.processor.route'),
                     service('postnl.logger.processor.ip_anonymize'),
                     service('postnl.logger.processor.session'),
                 ]
             );

    // Handler Factory
    $services->set(LoggerFactory::class)
             ->arg('$systemConfigService', service(SystemConfigService::class));

    // Handlers
    $services->set('postnl.logger.handler.file', RotatingFileHandler::class)
             ->factory([service(LoggerFactory::class), 'createFileHandler'])
             ->arg('$filename', '%kernel.logs_dir%/memo_postcode_%kernel.environment%.log')
             ->arg('$retentionDays', 14);

    $services->set('postnl.logger.handler.sql', DoctrineSQLHandler::class)
             ->parent(DoctrineSQLHandler::class)
             ->arg('$level', Level::Info);

    // Processors
    $services->set('postnl.logger.processor.introspection', IntrospectionProcessor::class);
    $services->set('postnl.logger.processor.route', RouteProcessor::class);
    $services->set('postnl.logger.processor.uid', UidProcessor::class);
    $services->set('postnl.logger.processor.web', WebProcessor::class);
    $services->set('postnl.logger.processor.console', ConsoleCommandProcessor::class)
             ->arg('$includeOptions', true);

    // Custom Processors
    $services->set('postnl.logger.processor.ip_anonymize', AnonymizeIPProcessor::class);
    $services->set('postnl.logger.processor.session', SessionProcessor::class)
             ->arg('$requestStack', service('request_stack'));
};

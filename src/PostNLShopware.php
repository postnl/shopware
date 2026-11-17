<?php

declare(strict_types=1);

namespace PostNL\Shopware6;

use Doctrine\DBAL\Connection;
use PostNL\Shopware6\Service\Shopware\CustomField\CustomFieldInstaller;
use PostNL\Shopware6\Service\Shopware\IconService;
use PostNL\Shopware6\Service\Shopware\RuleService;
use PostNL\Shopware6\Service\Shopware\ShippingMethodService;
use PostNL\Shopware6\Service\Shopware\ShippingRulePriceService;
use Shopware\Core\Framework\Plugin;
use Shopware\Core\Framework\Plugin\Context\ActivateContext;
use Shopware\Core\Framework\Plugin\Context\InstallContext;
use Shopware\Core\Framework\Plugin\Context\UninstallContext;
use Shopware\Core\Framework\Plugin\Context\UpdateContext;

if (file_exists(dirname(__DIR__) . '/vendor/autoload.php')) {
    $loader = require_once dirname(__DIR__) . '/vendor/autoload.php';
    if ($loader !== true) {
        spl_autoload_unregister([$loader, 'loadClass']);
        $loader->register(false);
    }
}

class PostNLShopware extends Plugin
{
    public function install(InstallContext $installContext): void
    {
        CustomFieldInstaller::createFactory($this->container)->install($installContext->getContext());
    }

    public function update(UpdateContext $updateContext): void
    {
        $iconService = IconService::instance($this->container, $this->getPath());
        $iconService->updateIconIfChanged($updateContext->getContext());

        CustomFieldInstaller::createFactory($this->container)->install($updateContext->getContext());
    }

    public function activate(ActivateContext $activateContext): void
    {
        parent::activate($activateContext);

        $iconService = IconService::instance($this->container, $this->getPath());
        $iconId = $iconService->getIcon($activateContext->getContext())?->getId() ?? $iconService->saveIcon($activateContext->getContext());

        $shippingMethodService = ShippingMethodService::instance($this->container);
        $shippingMethodIds = $shippingMethodService->createShippingMethods($iconId, $activateContext->getContext());

        $ruleService = RuleService::instance($this->container);
        $ruleIds = $ruleService->addPostNLShippingRules($activateContext->getContext());

        $shippingRulePriceService = ShippingRulePriceService::instance($this->container);
        $shippingRulePriceService->createPricingMatrices($shippingMethodIds, $ruleIds, $activateContext->getContext());
    }

    public function uninstall(UninstallContext $uninstallContext): void
    {
        parent::uninstall($uninstallContext);

        if ($uninstallContext->keepUserData()) {
            return;
        }

        try {
            CustomFieldInstaller::createFactory($this->container)->uninstall($uninstallContext->getContext());
        }
        catch(\Throwable $e) {}

        /** @var Connection $connection */
        $connection = $this->container->get(Connection::class);

        $connection->executeStatement("DROP TABLE `postnl_option_requirement_mapping`");
        $connection->executeStatement("DROP TABLE `postnl_product_option_optional_mapping`");
        $connection->executeStatement("DROP TABLE `postnl_product_option_required_mapping`");
        $connection->executeStatement("DROP TABLE `postnl_option_translation`");
        $connection->executeStatement("DROP TABLE `postnl_product_translation`");
        $connection->executeStatement("DROP TABLE `postnl_option`");
        $connection->executeStatement("DROP TABLE `postnl_product`");
    }
}


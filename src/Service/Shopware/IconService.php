<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\Shopware;

use Shopware\Core\Checkout\Shipping\ShippingMethodDefinition;
use Shopware\Core\Content\Media\MediaEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\Util\Hasher;
use Symfony\Component\DependencyInjection\ContainerInterface;

class IconService
{
    protected const ICON_NAME = 'postnl-icon';

    public static function instance(ContainerInterface $container, string $pluginDir): self
    {
        return new self(
            $container->get('media.repository'),
            MediaService::getInstance($container),
            $pluginDir,
        );
    }

    public function __construct(
        protected EntityRepository $mediaRepository,
        protected MediaService $mediaService,
        protected string $pluginDir,
    ) { }

    public function getIcon(Context $context): ?MediaEntity
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('fileName', self::ICON_NAME));

        $icon = $this->mediaRepository->search($criteria, $context)->getEntities()->first();

        if ($icon instanceof MediaEntity && $icon->hasFile()) {
            return $icon;
        }

        return null;
    }

    public function iconRequiresChange(Context $context): bool
    {
        $icon = $this->getIcon($context);

        if(!$icon instanceof MediaEntity || !$icon->hasFile() || !$icon->getFileHash()) {
            return true;
        }

        $localHash = Hasher::hashFile($this->getIconPath(), 'md5');

        return $localHash !== $icon->getFileHash();
    }

    public function updateIconIfChanged(Context $context): void
    {
        if($this->iconRequiresChange($context)) {
            $this->saveIcon($context, $this->getIcon($context)?->getId());
        }
    }

    /**
     * @param string|null $mediaId Saves the icon with this media ID, useful when updating the icon
     * @return string The media ID of the newly saved icon.
     */
    public function saveIcon(Context $context, ?string $mediaId = null): string
    {
        return $this->mediaService->saveFile(
            blob: file_get_contents($this->getIconPath()),
            extension: 'png',
            contentType: 'image/png',
            filename: self::ICON_NAME,
            context: $context,
            folder: ShippingMethodDefinition::ENTITY_NAME,
            mediaId: $mediaId,
            private: false
        );
    }

    protected function getIconPath(): string
    {
        return realpath(
            implode(
                DIRECTORY_SEPARATOR,
                [
                    $this->pluginDir,
                    'Resources',
                    'config',
                    'plugin.png',
                ]
            )
        );
    }
}

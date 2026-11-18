<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\Shopware;

use Shopware\Core\Content\Media\File\FileSaver;
use Shopware\Core\Content\Media\File\MediaFile;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\Util\Hasher;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Custom MediaService mimicking Shopware's core MediaService and FileFetcher.
 *
 * Shopware's core MediaService (\Shopware\Core\Content\Media\MediaService) and FileFetcher
 * (\Shopware\Core\Content\Media\File\FileFetcher) are registered as private services in the
 * dependency injection container and marked internal. Consequently, they cannot be resolved
 * from the container via `$container->get(...)` during plugin lifecycle events (e.g., install/update)
 * when standard constructor dependency injection is unavailable.
 *
 * This class provides a self-contained implementation that only depends on public services:
 * - FileSaver (\Shopware\Core\Content\Media\File\FileSaver)
 * - media.repository
 * - media_folder.repository
 *
 * Methods originally delegated to FileFetcher (such as fetchBlob and cleanUpTempFile) are inlined directly into this class.
 */
class MediaService
{
    /**
     * Factory method to instantiate MediaService using only public services from the container.
     */
    public static function getInstance(ContainerInterface $container): MediaService
    {
        return new self(
            $container->get(FileSaver::class),
            $container->get('media.repository'),
            $container->get('media_folder.repository')
        );
    }

    public function __construct(
        protected FileSaver $fileSaver,
        protected EntityRepository $mediaRepository,
        protected EntityRepository $mediaFolderRepository
    ) {}

    /**
     * Saves a binary blob as a media file in the repository.
     *
     * Based on \Shopware\Core\Content\Media\MediaService::saveFile.
     *
     * @see \Shopware\Core\Content\Media\MediaService::saveFile
     */
    public function saveFile(
        string $blob,
        string $extension,
        string $contentType,
        string $filename,
        Context $context,
        ?string $folder = null,
        ?string $mediaId = null,
        bool $private = true
    ): string {
        $mediaFile = $this->fetchBlob($blob, $extension, $contentType);

        if (!$mediaId) {
            $mediaId = $this->createMediaInFolder($folder ?? '', $context, $private);
        }

        $this->fileSaver->persistFileToMedia($mediaFile, $filename, $mediaId, $context);
        $this->cleanUpTempFile($mediaFile);

        return $mediaId;
    }

    /**
     * Writes raw binary data to a temporary file and returns a MediaFile representation.
     *
     * Inlined from \Shopware\Core\Content\Media\File\FileFetcher::fetchBlob to avoid dependency on private FileFetcher service.
     *
     * @see \Shopware\Core\Content\Media\File\FileFetcher::fetchBlob
     */
    public function fetchBlob(string $blob, string $extension, string $contentType): MediaFile
    {
        $tempFile = (string) tempnam(sys_get_temp_dir(), '');
        $fh = @fopen($tempFile, 'w');
        \assert($fh !== false);

        $blobSize = (int) @fwrite($fh, $blob);
        $fileHash = $tempFile ? Hasher::hashFile($tempFile, 'md5') : null;

        return new MediaFile(
            $tempFile,
            $contentType,
            $extension,
            $blobSize,
            $fileHash
        );
    }

    /**
     * Removes temporary files created during blob fetching.
     *
     * Inlined from \Shopware\Core\Content\Media\File\FileFetcher::cleanUpTempFile to avoid dependency on private FileFetcher service.
     *
     * @see \Shopware\Core\Content\Media\File\FileFetcher::cleanUpTempFile
     */
    public function cleanUpTempFile(MediaFile $mediaFile): void
    {
        if ($mediaFile->getFileName() !== '') {
            unlink($mediaFile->getFileName());
        }
    }

    /**
     * Creates a new media entity in the specified default folder.
     *
     * Based on \Shopware\Core\Content\Media\MediaService::createMediaInFolder.
     *
     * @see \Shopware\Core\Content\Media\MediaService::createMediaInFolder
     */
    public function createMediaInFolder(string $folder, Context $context, bool $private = true): string
    {
        $mediaId = Uuid::randomHex();
        $this->mediaRepository->create(
            [
                [
                    'id' => $mediaId,
                    'private' => $private,
                    'mediaFolderId' => $this->getMediaDefaultFolderId($folder, $context),
                ],
            ],
            $context
        );

        return $mediaId;
    }

    /**
     * Retrieves the default folder ID for the given entity folder name.
     *
     * Based on \Shopware\Core\Content\Media\MediaService::getMediaDefaultFolderId.
     *
     * @see \Shopware\Core\Content\Media\MediaService::getMediaDefaultFolderId
     */
    private function getMediaDefaultFolderId(string $folder, Context $context): ?string
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('media_folder.defaultFolder.entity', $folder));
        $criteria->addAssociation('defaultFolder');
        $criteria->setLimit(1);

        return $this->mediaFolderRepository->searchIds($criteria, $context)->firstId();
    }
}
<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Management;

use c975L\ConfigBundle\Management\ArchiveFileRegistrar;
use c975L\ConfigBundle\Management\ExportProviderInterface;
use c975L\SiteBundle\Entity\CollectionItem;
use c975L\SiteBundle\Repository\CollectionItemRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

// Serializes CollectionItems with their files for "export sync all", leaving out the user whose ids differ between dev and prod
class CollectionItemExportProvider implements ExportProviderInterface
{
    public function __construct(
        private readonly CollectionItemRepository $collectionItemRepository,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
    ) {
    }

    public function getKind(): string
    {
        return CollectionItemImportProvider::KIND;
    }

    public function exportAll(): array
    {
        return $this->serialize($this->collectionItemRepository->findBy([], ['collectionGroup' => 'ASC', 'position' => 'ASC']));
    }

    // @param iterable<CollectionItem> $collectionItems
    public function serialize(iterable $collectionItems): array
    {
        $files = [];
        $items = [];
        foreach ($collectionItems as $collectionItem) {
            $items[] = $this->exportItemData($collectionItem, $files);
        }

        return ['items' => $items, 'files' => $files];
    }

    // Registers the item's file for the zip, not fatal when missing as the image is optional
    private function exportItemData(CollectionItem $collectionItem, array &$files): array
    {
        $data = [
            'collectionGroup' => $collectionItem->getCollectionGroup()?->getName(),
            'title' => $collectionItem->getTitle(),
            'slug' => $collectionItem->getSlug(),
            'description' => $collectionItem->getDescription(),
            'url' => $collectionItem->getUrl(),
            'position' => $collectionItem->getPosition(),
        ];

        $filename = $collectionItem->getFilename();
        if (null === $filename) {
            return $data;
        }

        $registered = ArchiveFileRegistrar::register($this->projectDir, $filename, $files);
        if (null === $registered) {
            return $data;
        }

        $data['originalFilename'] = $registered['originalFilename'];
        $data['file'] = $registered['archivePath'];

        return $data;
    }
}

<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Management;

use c975L\ConfigBundle\Management\ImportProviderInterface;
use c975L\SiteBundle\Entity\CollectionGroup;
use c975L\SiteBundle\Entity\CollectionItem;
use c975L\SiteBundle\Repository\CollectionItemRepository;
use c975L\SiteBundle\Service\CollectionItemImageFile;
use Doctrine\ORM\EntityManagerInterface;

// Imports "site_collection_item" exports matched by collection+slug, overwriting a valid file and creating missing collections
class CollectionItemImportProvider implements ImportProviderInterface
{
    public const KIND = 'site_collection_item';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly CollectionItemRepository $collectionItemRepository,
        private readonly CollectionGroupResolver $collectionGroupResolver,
        private readonly CollectionItemUrlWriter $urlWriter,
    ) {
    }

    public function supportsImport(string $kind): bool
    {
        return self::KIND === $kind;
    }

    public function import(array $items, ?string $filesDir = null): array
    {
        $created = 0;
        $updated = 0;
        // Collections keyed by name, so items of a missing collection do not create the unflushed group twice
        $collectionGroups = [];
        // Slugs of unflushed groups in this batch, invisible to findOneBySlug(), so identical slugifications do not collide
        $usedSlugs = [];

        foreach ($items as $item) {
            $collectionGroup = $collectionGroups[$item['collectionGroup']] ??= $this->resolveCollectionGroup($item['collectionGroup'], $usedSlugs);
            $this->importItem($item, $collectionGroup, $filesDir) ? $created++ : $updated++;
        }

        $this->em->flush();

        return ['created' => $created, 'updated' => $updated];
    }

    // Writes one item over its (collection, slug) pair, returning whether created; an invalid url is dropped
    private function importItem(array $item, CollectionGroup $collectionGroup, ?string $filesDir): bool
    {
        $collectionItem = $this->collectionItemRepository->findOneByCollectionGroupAndSlug($collectionGroup, $item['slug']);
        $isNew = null === $collectionItem;
        $collectionItem ??= new CollectionItem();

        $collectionItem
            ->setCollectionGroup($collectionGroup)
            ->setTitle($item['title'])
            ->setSlug($item['slug'])
            ->setDescription($item['description'] ?? null)
            ->setPosition($item['position'] ?? 0);
        $this->urlWriter->write($collectionItem, $item['url'] ?? null);

        // The manifest is untrusted: a path leaving the extracted folder or a name with no upload's extension is ignored, and the archive's copy left where it is
        $file = null !== $filesDir ? CollectionItemImageFile::resolve($filesDir, $item['file'] ?? null) : null;
        if (null !== $file) {
            $collectionItem->setFile($file);
        }

        $this->em->persist($collectionItem);

        return $isNew;
    }

    private function resolveCollectionGroup(string $name, array &$usedSlugs): CollectionGroup
    {
        [$collectionGroup, $isNew] = $this->collectionGroupResolver->resolve($name, $usedSlugs);
        if ($isNew) {
            // Flushed right away - it needs a real id before findOneByCollectionGroupAndSlug() can bind it as a query parameter (Doctrine rejects binding an unflushed entity, which has none yet)
            $this->em->persist($collectionGroup);
            $this->em->flush();
        }

        return $collectionGroup;
    }
}

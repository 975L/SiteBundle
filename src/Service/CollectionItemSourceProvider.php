<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Service;

use c975L\SiteBundle\Entity\CollectionGroup;
use c975L\SiteBundle\Entity\CollectionItem;
use c975L\SiteBundle\Repository\CollectionGroupRepository;
use c975L\SiteBundle\Repository\CollectionItemRepository;
use c975L\UiBundle\Contract\CollectionSourceProviderInterface;
use c975L\UiBundle\Model\CollectionItem as CollectionItemModel;
use Vich\UploaderBundle\Templating\Helper\UploaderHelperInterface;

// Exposes each CollectionGroup as source "site.collection.{slug}", so new collections are pickable without code
class CollectionItemSourceProvider implements CollectionSourceProviderInterface
{
    // Keyed by id, since renaming changes the slug and would leave cached entries unreachable
    public const string CACHE_TAG_PREFIX = 'site_collection_';

    // Memoized per collection id so several blocks on a page run one query each
    private array $counts = [];
    private array $items = [];

    public function __construct(
        private readonly CollectionGroupRepository $collectionGroupRepository,
        private readonly CollectionItemRepository $collectionItemRepository,
        private readonly UploaderHelperInterface $uploaderHelper,
        private readonly CollectionItemTranslator $collectionItemTranslator,
    ) {
    }

    public function getSources(): array
    {
        $sources = [];
        foreach ($this->collectionGroupRepository->findBy([], ['name' => 'ASC']) as $collectionGroup) {
            $sources['site.collection.' . $collectionGroup->getSlug()] = [
                'label' => (string) $collectionGroup->getName(),
                'count' => fn (): int => $this->countByCollectionGroup($collectionGroup),
                'items' => fn (?int $limit): array => $this->itemsByCollectionGroup($collectionGroup, $limit),
                'detail' => fn (string $slug): ?array => $this->detail($collectionGroup, $slug),
                'cacheTags' => [self::CACHE_TAG_PREFIX . $collectionGroup->getId()],
            ];
        }

        return $sources;
    }

    private function countByCollectionGroup(CollectionGroup $collectionGroup): int
    {
        return $this->counts[$collectionGroup->getId()] ??= $this->collectionItemRepository->countByCollectionGroup($collectionGroup);
    }

    // Caches the unlimited list per collection and slices it in-memory for any smaller $limit, so two blocks referencing the same collection (e.g. a teaser and a full listing) share a single query
    private function itemsByCollectionGroup(CollectionGroup $collectionGroup, ?int $limit): array
    {
        if (!isset($this->items[$collectionGroup->getId()])) {
            $items = $this->collectionItemRepository->findByCollectionGroup($collectionGroup);

            // What the whole collection says in the language being rendered, read in one query rather than one per card
            $this->collectionItemTranslator->preload($items);

            $this->items[$collectionGroup->getId()] = array_map($this->toCollectionItemModel(...), $items);
        }

        return null !== $limit
            ? array_slice($this->items[$collectionGroup->getId()], 0, $limit)
            : $this->items[$collectionGroup->getId()];
    }

    private function toCollectionItemModel(CollectionItem $item): CollectionItemModel
    {
        // The title and the description in the language being rendered, each falling back on the words it was written in (see CollectionItemTranslator)
        $translated = $this->collectionItemTranslator->translate($item);

        return new CollectionItemModel(
            title: (string) ($translated['title'] ?? $item->getTitle()),
            description: $translated['description'] ?? $item->getDescription(),
            imageUrl: $this->uploaderHelper->asset($item, 'file'),
            url: $item->getUrl(),
            slug: $item->getSlug(),
        );
    }

    // Backs the source's "detail" capability, resolving an item by slug within this collection
    private function detail(CollectionGroup $collectionGroup, string $slug): ?array
    {
        $item = $this->collectionItemRepository->findOneByCollectionGroupAndSlug($collectionGroup, $slug);
        if (null === $item) {
            return null;
        }

        $model = $this->toCollectionItemModel($item);

        return [
            'title' => $model->title,
            'description' => $model->description,
            'imageUrl' => $model->imageUrl,
            'url' => $model->url,
        ];
    }
}

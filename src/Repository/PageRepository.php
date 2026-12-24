<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Repository;

use c975L\SiteBundle\Entity\Page;
use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Repository\BlockRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Page>
 */
class PageRepository extends ServiceEntityRepository
{
    public function __construct(
        ManagerRegistry $registry,
        private readonly BlockRepository $blockRepository,
    ) {
        parent::__construct($registry, Page::class);
    }

    // Find all pages ordered by position
    /** @return list<Page> */
    public function findAllOrdered(): array
    {
        return $this->createQueryBuilder('p')
            ->select('p, b, m')
            ->leftJoin('p.blocks', 'b')
            ->leftJoin('b.medias', 'm')
            ->andWhere('p.isPublished = :published')
            ->andWhere('p.isDeleted = :deleted')
            ->setParameter('deleted', false)
            ->setParameter('published', true)
            ->orderBy('p.slug', \SortDirection::Ascending)
            ->getQuery()
            ->getResult()
        ;
    }

    // The published pages a social post could announce, oldest first: referenced, not a legal notice, not already held by a post - without their blocks and medias, only the oldest few being turned into a post
    /**
     * @param list<string> $excludedIds
     *
     * @return list<Page>
     */
    public function findSocialCandidates(array $excludedIds): array
    {
        $queryBuilder = $this->createQueryBuilder('p')
            // Any legal block keeps the page out, whatever other blocks it holds - a join filtered on the kind would let it in through those
            ->andWhere('NOT EXISTS (SELECT legal.id FROM ' . Block::class . ' legal WHERE legal MEMBER OF p.blocks AND legal.kind = :legal)')
            ->andWhere('p.isPublished = :published')
            ->andWhere('p.isDeleted = :deleted')
            ->andWhere('p.isIndexable = :indexable')
            ->andWhere('p.isMembersOnly = :membersOnly')
            ->setParameter('legal', 'legal_model')
            ->setParameter('published', true)
            ->setParameter('deleted', false)
            ->setParameter('indexable', true)
            ->setParameter('membersOnly', false)
            ->orderBy('p.creation', \SortDirection::Ascending)
            ->addOrderBy('p.id', \SortDirection::Ascending)
        ;

        if ([] !== $excludedIds) {
            $queryBuilder
                ->andWhere('p.id NOT IN (:excluded)')
                ->setParameter('excluded', array_map(intval(...), $excludedIds))
            ;
        }

        return $queryBuilder->getQuery()->getResult();
    }

    // Find one page by id, with its blocks and their medias eager-loaded (used by the articles_slider block)
    public function findOneByIdWithBlocks(int $id): ?Page
    {
        return $this->withSlots($this->createQueryBuilder('p')
            ->select('p, b, m')
            ->leftJoin('p.blocks', 'b')
            ->leftJoin('b.medias', 'm')
            ->andWhere('p.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult())
        ;
    }

    // The pages of the given ids, each with its blocks and their slots read up front - the pages a menu links to through an anchor, whose sections label the link (see MenuExtension::findSectionLabel())
    /** @return list<Page> */
    public function findByIdsWithBlocks(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }

        $pages = $this->createQueryBuilder('p')
            ->select('p, b')
            ->leftJoin('p.blocks', 'b')
            ->andWhere('p.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult()
        ;

        $this->preloadSlots($pages);

        return $pages;
    }

    // Every page out of the trash with its blocks and their slots, whatever their depth, read in one query per level for all the pages together - what the link targets walk for their anchors (see LinkTargetChoices)
    /** @return list<Page> */
    public function findAllWithBlocks(): array
    {
        $pages = $this->createQueryBuilder('p')
            ->select('p, b')
            ->leftJoin('p.blocks', 'b')
            ->andWhere('p.isDeleted = :deleted')
            ->setParameter('deleted', false)
            ->getQuery()
            ->getResult()
        ;

        $this->preloadSlots($pages);

        return $pages;
    }

    // Find one page by slug (published only)
    public function findOneBySlug(string $slug): ?Page
    {
        return $this->withSlots($this->createQueryBuilder('p')
            ->select('p, b, m')
            ->leftJoin('p.blocks', 'b')
            ->leftJoin('b.medias', 'm')
            ->andWhere('p.slug = :slug')
            ->andWhere('p.isPublished = :published')
            ->andWhere('p.isDeleted = :deleted')
            ->setParameter('published', true)
            ->setParameter('deleted', false)
            ->setParameter('slug', $slug)
            ->getQuery()
            ->getOneOrNullResult())
        ;
    }

    // Find one page by slug regardless of status (for display: handles redirects and 410) - the row alone: its blocks are rendered through one cache entry (see page.html.twig), and only a miss reads them, with their medias and slots, through BlockRepository::preloadTree()
    public function findOneBySlugForDisplay(string $slug): ?Page
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.slug = :slug')
            ->setParameter('slug', $slug)
            ->getQuery()
            ->getOneOrNullResult();
    }

    // The same with its blocks, their medias and their slots read up front - for the renders no cache entry stands in for: an editor's preview, a collection's detail page drawn for one item
    public function findOneBySlugWithBlocks(string $slug): ?Page
    {
        return $this->withSlots($this->createQueryBuilder('p')
            ->select('p, b, m')
            ->leftJoin('p.blocks', 'b')
            ->leftJoin('b.medias', 'm')
            ->andWhere('p.slug = :slug')
            ->setParameter('slug', $slug)
            ->getQuery()
            ->getOneOrNullResult())
        ;
    }

    // The nested blocks of the page's containers, read level by level rather than left lazy - a page built of flex_columns or cards would otherwise cost a query per container and per slot, and one more per leaf, on every render (see BlockRepository::preloadSlots)
    private function withSlots(?Page $page): ?Page
    {
        if (null !== $page) {
            $this->preloadSlots([$page]);
        }

        return $page;
    }

    // The same for several pages at once, their blocks sharing each level's query
    /** @param list<Page> $pages */
    private function preloadSlots(array $pages): void
    {
        $this->blockRepository->preloadSlots(array_merge([], ...array_map(static fn (Page $page): array => array_values($page->getBlocks()->toArray()), $pages)));
    }

    // Find the first published page carrying a "form" Block pointing at the given Form name (e.g. "register"/"reset_password_request", picked by name in the admin same as "contact") - used to link a generic/bare route's own cross-references (login form's "forgot password"/"create account") to the real, translated-slug Page instead
    public function findOneByFormBlockName(string $formName): ?Page
    {
        return $this->findOneByBlockData('form', 'name', $formName);
    }

    // Find the first published page carrying a "collection" Block drawing the given source (e.g. "site.collection.tutorials") - what a route knowing only an item links it with, the page being the site's own choice
    public function findOneByCollectionSource(string $source): ?Page
    {
        return $this->findOneByBlockData('collection', 'source', $source);
    }

    // Find the first published page carrying a Block of the given kind (e.g. "purchasecredits_packs") - what a bundle links its own block with, the page being the site's choice
    public function findOneByBlockKind(string $kind): ?Page
    {
        return $this->publishedWithBlockKind($kind)[0] ?? null;
    }

    // Block::$data is JSON, so matching on one of its keys is done in PHP after narrowing to that kind's blocks (few per site)
    private function findOneByBlockData(string $kind, string $key, string $value): ?Page
    {
        foreach ($this->publishedWithBlockKind($kind) as $page) {
            foreach ($page->getBlocks() as $block) {
                if ($kind === $block->getKind() && $value === ($block->getData()[$key] ?? null)) {
                    return $page;
                }
            }
        }

        return null;
    }

    // The published pages carrying a block of that kind
    /** @return list<Page> */
    private function publishedWithBlockKind(string $kind): array
    {
        return $this->withBlockMatching('k.kind = :kind')
            ->andWhere('p.isPublished = :published')
            ->andWhere('p.isDeleted = :deleted')
            ->setParameter('kind', $kind)
            ->setParameter('published', true)
            ->setParameter('deleted', false)
            ->getQuery()
            ->getResult()
        ;
    }

    // Find pages owning any of the given blocks (used by SiteMediaUsageProvider to resolve a Block's owning Page)
    public function findByBlockIds(array $blockIds): array
    {
        if ([] === $blockIds) {
            return [];
        }

        return $this->withBlockMatching('k.id IN (:blockIds)')
            ->setParameter('blockIds', $blockIds)
            ->getQuery()
            ->getResult()
        ;
    }

    // Find published pages having a legal_model block matching one of the given model identifiers (e.g. 'france/cookies'), preserving the given order
    public function findByLegalModels(array $models): array
    {
        return $this->findByLegalModelsWithStatus($models, true);
    }

    // Same, whatever the page's status - what tells "no page carries this model at all" from "the page exists but was unpublished or trashed", the two calling for a different alert
    public function findByLegalModelsAnyStatus(array $models): array
    {
        return $this->findByLegalModelsWithStatus($models, false);
    }

    // Only the three scalars the dashboard alert reads: hydrating the whole home page with its blocks and medias to look at two booleans is the cost of a full render
    public function findHomePublicationStatus(string $slug): ?array
    {
        return $this->createQueryBuilder('p')
            ->select('p.id, p.isPublished, p.isDeleted')
            ->andWhere('p.slug = :slug')
            ->setParameter('slug', $slug)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    private function findByLegalModelsWithStatus(array $models, bool $publishedOnly): array
    {
        $queryBuilder = $this->withBlockMatching('k.kind = :kind')
            ->setParameter('kind', 'legal_model')
        ;

        if ($publishedOnly) {
            $queryBuilder
                ->andWhere('p.isPublished = :published')
                ->andWhere('p.isDeleted = :deleted')
                ->setParameter('published', true)
                ->setParameter('deleted', false)
            ;
        }

        $pages = $queryBuilder->getQuery()->getResult();

        $byModel = [];
        foreach ($pages as $page) {
            foreach ($page->getBlocks() as $block) {
                if ('legal_model' === $block->getKind()) {
                    $byModel[$block->getData()['model'] ?? ''] = $page;
                }
            }
        }

        $result = [];
        foreach ($models as $model) {
            if (isset($byModel[$model])) {
                $result[] = $byModel[$model];
            }
        }

        return $result;
    }

    // The pages owning a block that matches $condition, every one of their blocks read in the same query: the match goes through EXISTS, never a filtered fetch-join that would leave a page in memory holding the matched blocks alone, and the unfiltered join spares the callers walking each page's blocks one query per page
    private function withBlockMatching(string $condition): QueryBuilder
    {
        return $this->createQueryBuilder('p')
            ->addSelect('b')
            ->leftJoin('p.blocks', 'b')
            ->andWhere('EXISTS (SELECT k.id FROM ' . Block::class . ' k WHERE k MEMBER OF p.blocks AND ' . $condition . ')')
        ;
    }
}

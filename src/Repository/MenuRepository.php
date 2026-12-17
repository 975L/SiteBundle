<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Repository;

use c975L\SiteBundle\Entity\Menu;
use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Repository\BlockRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Menu>
 */
class MenuRepository extends ServiceEntityRepository
{
    public function __construct(
        ManagerRegistry $registry,
        private readonly BlockRepository $blockRepository,
    ) {
        parent::__construct($registry, Menu::class);
    }

    // Eager-joins blocks so MenuExtension::getMenuBlocks() doesn't trigger a second query for the lazy-loaded ManyToMany collection (see PageRepository's own findOneBySlugForDisplay(), same pattern) - ordering comes from Menu::$blocks' own #[ORM\OrderBy], applied automatically to the joined collection
    // The whole tree of slots is then preloaded rather than joined here, for a second reason on top of that one: MenuExtension caches these very entities across requests, and a lazy collection left uninitialized comes back from that cache detached and empty - a container block (a "menu_group" holding a footer's links) would render nothing at all, and any kind carrying a media (a menu is not restricted to "menu_link", see MenuCrudController's own context) would lose its image on the render following its edit. A join only ever answered for the first level of it, see BlockRepository::preloadSlots()
    public function findOneByLocation(string $location): ?Menu
    {
        $menu = $this->createQueryBuilder('m')
            ->select('m, b, bm')
            ->leftJoin('m.blocks', 'b')
            ->leftJoin('b.medias', 'bm')
            ->andWhere('m.location = :location')
            ->setParameter('location', $location)
            ->getQuery()
            ->getOneOrNullResult()
        ;

        if (null !== $menu) {
            $this->blockRepository->preloadSlots($menu->getBlocks());
        }

        return $menu;
    }

    // One menu with its whole tree of blocks, slots and medias, read in one query per level - for a screen walking every block of it (see TranslationController)
    public function findWithBlockTree(int $id): ?Menu
    {
        $menu = $this->find($id);
        if (null !== $menu) {
            $this->blockRepository->preloadTree($menu->getBlocks());
        }

        return $menu;
    }

    // The menus owning any of the given Block rows - what MenuBlockEditUrlProvider points the front-end "Edit" hover button at, PageRepository::findByBlockIds() being its Page counterpart. Filtered through EXISTS, never a fetch-join on the ids, which would leave a menu read later in the request holding those blocks alone and MenuExtension caching it so, every block of each menu then joined unfiltered for the caller walking them
    public function findByBlockIds(array $blockIds): array
    {
        if ([] === $blockIds) {
            return [];
        }

        return $this->createQueryBuilder('m')
            ->addSelect('b')
            ->leftJoin('m.blocks', 'b')
            ->andWhere('EXISTS (SELECT k.id FROM ' . Block::class . ' k WHERE k MEMBER OF m.blocks AND k.id IN (:blockIds))')
            ->setParameter('blockIds', $blockIds)
            ->getQuery()
            ->getResult()
        ;
    }
}

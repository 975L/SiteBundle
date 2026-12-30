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

    // Eager-joins blocks, then preloads slot trees, since cached lazy collections come back detached and empty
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

    // Menus owning the given blocks, via EXISTS to avoid a filtered collection that MenuExtension would cache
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

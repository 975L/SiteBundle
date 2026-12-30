<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Listener;

use c975L\SiteBundle\Entity\CollectionItem;
use c975L\SiteBundle\Entity\Page;
use c975L\SiteBundle\Service\CollectionItemTranslator;
use c975L\SiteBundle\Service\PageTranslator;
use c975L\UiBundle\Repository\TranslationRepository;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PostRemoveEventArgs;
use Doctrine\ORM\Event\PreRemoveEventArgs;
use Doctrine\ORM\Events;

// Purges translations with their page or item, since no foreign key does and a reused id (kept by export/import) would inherit them
#[AsDoctrineListener(event: Events::preRemove)]
#[AsDoctrineListener(event: Events::postRemove)]
class PageTranslationPurgeListener
{
    // The rows being removed and what their translations are filed under, noted while each still has its id
    /** @var \WeakMap<object, array{string, int}> */
    private \WeakMap $pending;

    public function __construct(private readonly TranslationRepository $repository)
    {
        $this->pending = new \WeakMap();
    }

    // Doctrine hands a removed row's id back to null before postRemove is dispatched, so the id is read here while it still exists
    public function preRemove(PreRemoveEventArgs $args): void
    {
        $entity = $args->getObject();

        $owner = match (true) {
            $entity instanceof Page => PageTranslator::OWNER,
            $entity instanceof CollectionItem => CollectionItemTranslator::OWNER,
            default => null,
        };

        if (null === $owner || null === $entity->getId()) {
            return;
        }

        $this->pending[$entity] = [$owner, $entity->getId()];
    }

    // Purged once the row is gone and inside the flush's own transaction, so a removal the database refuses keeps its translations
    public function postRemove(PostRemoveEventArgs $args): void
    {
        $entity = $args->getObject();
        if (!isset($this->pending[$entity])) {
            return;
        }

        [$owner, $id] = $this->pending[$entity];
        unset($this->pending[$entity]);

        // A DQL delete rather than a remove(): a flush is already running, and nothing here needs hydrating
        $this->repository->deleteByOwner($owner, $id);
    }
}

<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Listener;

use c975L\SiteBundle\Entity\Menu;
use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Listener\AbstractBlockCacheInvalidationListener;
use c975L\UiBundle\Listener\PostFlushTagInvalidationTrait;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Events;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

// Listens on Block since changing a menu's blocks never touches the Menu row, to clear MenuExtension::loadMenuBlocks()'s cache
#[AsDoctrineListener(event: Events::postPersist)]
#[AsDoctrineListener(event: Events::postUpdate)]
#[AsDoctrineListener(event: Events::preRemove)]
#[AsDoctrineListener(event: Events::postFlush)]
class MenuCacheInvalidationListener extends AbstractBlockCacheInvalidationListener
{
    // The tags are gathered on each event and emptied after the commit, or a concurrent request would cache the old state again
    use PostFlushTagInvalidationTrait;

    public function __construct(
        private readonly TagAwareCacheInterface $cache,
    ) {
    }

    // The pool the tags are emptied from
    private function tagCache(): TagAwareCacheInterface
    {
        return $this->cache;
    }

    // Watches the Menu style and every Block kind, as footers take any kind and a Block doesn't know its owner
    protected function invalidate(object $entity): void
    {
        if ($entity instanceof Menu || $entity instanceof Block) {
            $this->queueTags(['menus_all']);
        }
    }
}

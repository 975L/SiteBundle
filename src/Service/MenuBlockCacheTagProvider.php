<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Service;

use c975L\SiteBundle\Twig\MenuExtension;
use c975L\UiBundle\Contract\BlockCacheTagProviderInterface;
use c975L\UiBundle\Entity\Block;

// Lets "menu_link" be cached, active state set in browser (menu-active.js), MenuExtension deciding tags
class MenuBlockCacheTagProvider implements BlockCacheTagProviderInterface
{
    public function __construct(private readonly MenuExtension $menuExtension)
    {
    }

    public function getCacheTagResolvers(): array
    {
        return ['menu_link' => $this->resolve(...)];
    }

    /** @return string[]|null */
    private function resolve(Block $block): ?array
    {
        $data = $block->getData();

        return $this->menuExtension->getMenuLinkCacheTags($data['target'] ?? null, $data['label'] ?? null);
    }
}

<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Management;

use c975L\SiteBundle\Entity\Menu;
use c975L\SiteBundle\Repository\MenuRepository;
use c975L\SiteBundle\Repository\PageRepository;
use c975L\SiteBundle\Service\MenuLocations;
use c975L\UiBundle\Contract\BlockOwnerResolverInterface;
use c975L\UiBundle\Contract\BlockOwnerScreenInterface;
use c975L\UiBundle\Contract\HasBlocksInterface;
use c975L\UiBundle\Registry\BlockRegistry;

// Lets BlockMoveController relocate a Page's or a Menu's Block without depending on either class, and tells the MCP block tools the role and the picker context their screens use
class SiteBlockOwnerResolver implements BlockOwnerResolverInterface, BlockOwnerScreenInterface
{
    // Shared with PageCrudController/MenuCrudController's own blockMoveRowAttr() calls, so the owner-type strings only ever exist in one place
    public const TYPE_PAGE = 'page';
    public const TYPE_MENU = 'menu';

    private const array TYPES = [self::TYPE_PAGE, self::TYPE_MENU];

    public function __construct(
        private readonly PageRepository $pageRepository,
        private readonly MenuRepository $menuRepository,
    ) {
    }

    public function supports(string $ownerType): bool
    {
        return in_array($ownerType, self::TYPES, true);
    }

    public function find(string $ownerType, int $ownerId): ?HasBlocksInterface
    {
        return match ($ownerType) {
            self::TYPE_PAGE => $this->pageRepository->find($ownerId),
            self::TYPE_MENU => $this->menuRepository->find($ownerId),
            default => null,
        };
    }

    // The pages and the menus are the editor's, as on their screens
    public function getBlockRoleKey(string $ownerType): string
    {
        return 'site-role-editor';
    }

    // A page's picker is built with "page", a navbar's (a variant's one included) with its exclusive context, any other menu's with the menu context (see PageCrudController and MenuCrudController)
    public function getBlockContext(string $ownerType, HasBlocksInterface $owner): ?string
    {
        if (!$owner instanceof Menu) {
            return 'page';
        }

        return Menu::LOCATION_NAVBAR === MenuLocations::base((string) $owner->getLocation()) ? BlockRegistry::MENU_NAVBAR_CONTEXT : BlockRegistry::MENU_CONTEXT;
    }
}

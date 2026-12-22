<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Management;

use c975L\ConfigBundle\Management\EssentialActionProviderInterface;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\SiteBundle\Controller\Management\MenuCrudController;
use c975L\SiteBundle\Controller\Management\PageCrudController;
use c975L\SiteBundle\Entity\Menu;
use c975L\SiteBundle\Repository\MenuRepository;
use c975L\SiteBundle\Repository\PageRepository;
use c975L\UiBundle\Controller\Management\FontCrudController;
use c975L\UiBundle\Repository\FontRepository;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;

// This bundle's essential actions, continuing ConfigBundle's order sequence and picking up at 50
class SiteEssentialActionProvider implements EssentialActionProviderInterface
{
    public function __construct(
        private readonly PageRepository $pageRepository,
        private readonly MenuRepository $menuRepository,
        private readonly FontRepository $fontRepository,
        private readonly AdminUrlGeneratorInterface $adminUrlGenerator,
        private readonly ConfigServiceInterface $configService,
    ) {
    }

    public function getEssentialActions(): array
    {
        // The row alone: findOneBySlug() would read every block of the home page, level by level, on each dashboard display
        $homePage = $this->pageRepository->findOneBy(['slug' => 'home', 'isPublished' => true, 'isDeleted' => false]);
        $homePageId = $homePage?->getId();
        // Pages, menus and fonts are the editor's screens, which an admin not holding that role would only reach to be refused
        $role = $this->configService->get('site-role-editor');

        return [
            [
                'slug' => 'pages',
                'label' => 'label.essential_action_pages',
                'description' => 'description.essential_action_pages',
                'translation_domain' => 'site',
                // Straight to the home page's own edit screen when it already exists, otherwise the index has nothing more specific to send the admin to
                'url' => null !== $homePageId ? $this->editUrl(PageCrudController::class, $homePageId) : $this->indexUrl(PageCrudController::class),
                // The homepage ("home" slug) is the one page every site needs to function at all - not "at least one page exists", which a freshly installed site already has from its own fixtures
                'isDone' => null !== $homePage,
                'order' => 50,
                'role' => $role,
            ],
            [
                'slug' => 'menus',
                'label' => 'label.essential_action_menus',
                'description' => 'description.essential_action_menus',
                'translation_domain' => 'site',
                'url' => $this->indexUrl(MenuCrudController::class),
                'isDone' => null !== $this->menuRepository->findOneByLocation(Menu::LOCATION_NAVBAR)
                    && null !== $this->menuRepository->findOneByLocation(Menu::LOCATION_FOOTER),
                'order' => 60,
                'role' => $role,
            ],
            [
                'slug' => 'fonts',
                'label' => 'label.essential_action_fonts',
                'description' => 'description.essential_action_fonts',
                'translation_domain' => 'site',
                'url' => $this->indexUrl(FontCrudController::class),
                'isDone' => [] !== $this->fontRepository->findAllOrdered(),
                'order' => 70,
                'role' => $role,
            ],
        ];
    }

    private function indexUrl(string $controllerFqcn): string
    {
        return $this->adminUrlGenerator
            ->unsetAll()
            ->setController($controllerFqcn)
            ->setAction(Action::INDEX)
            ->generateUrl();
    }

    private function editUrl(string $controllerFqcn, int $entityId): string
    {
        return $this->adminUrlGenerator
            ->unsetAll()
            ->setController($controllerFqcn)
            ->setAction(Action::EDIT)
            ->setEntityId($entityId)
            ->generateUrl();
    }
}

<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Service;

use c975L\ConfigBundle\Service\SiteLocales;
use c975L\SiteBundle\Controller\Management\PageCrudController;
use c975L\SiteBundle\Entity\Page;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;

// Builds a Page's EasyAdmin edit URL, shared by every health check listing pages, and the new page one a content zone offers
class PageEditUrlResolver
{
    public function __construct(
        private readonly AdminUrlGeneratorInterface $adminUrlGenerator,
        private readonly SiteLocales $siteLocales,
    ) {
    }

    // unsetAll() first, or the generator leaks the previous entityId; $locale opens that language's screen
    public function resolve(Page $page, ?string $locale = null): string
    {
        $urlGenerator = $this->adminUrlGenerator->unsetAll()
            ->setController(PageCrudController::class)
            ->setAction(Action::EDIT)
            ->setEntityId($page->getId());

        if (null !== $locale && $locale !== $this->siteLocales->getDefaultLocale()) {
            $urlGenerator->set(PageCrudController::CONTENT_LOCALE_PARAM, $locale);
        }

        return $urlGenerator->generateUrl();
    }

    // The new page screen, its slug prefilled (see PageCrudController::createEntity) - what a content zone missing its page offers an editor (see components/Page/Blocks.html.twig)
    public function resolveNew(string $slug): string
    {
        return $this->adminUrlGenerator->unsetAll()
            ->setController(PageCrudController::class)
            ->setAction(Action::NEW)
            ->set('slug', $slug)
            ->generateUrl();
    }
}

<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Twig;

use c975L\SiteBundle\Entity\Page;
use c975L\SiteBundle\Repository\PageRepository;
use c975L\SiteBundle\Service\DefaultPagesImporter;
use c975L\SiteBundle\Service\PageEditUrlResolver;
use c975L\SiteBundle\Service\PageTranslator;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Twig\Attribute\AsTwigFunction;

class PageExtension
{
    public function __construct(
        private readonly PageRepository $pageRepository,
        private readonly PageEditUrlResolver $pageEditUrlResolver,
        private readonly DefaultPagesImporter $defaultPagesImporter,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly PageTranslator $pageTranslator,
    ) {
    }

    // Page whose blocks an app screen shows, published or not, trashed ones returned so no new page is offered on a held slug
    #[AsTwigFunction('site_content_page')]
    public function getContentPage(string $slug): ?Page
    {
        return $this->pageRepository->findOneBySlugForDisplay($slug);
    }

    // The back-office screen creating the Page a content zone reads, its slug prefilled
    #[AsTwigFunction('site_page_new_url')]
    public function getPageNewUrl(string $slug): string
    {
        return $this->pageEditUrlResolver->resolveNew($slug);
    }

    // Page referenced by another block, public only as the render is cached for every visitor
    #[AsTwigFunction('site_page')]
    public function getPage(?int $id): ?Page
    {
        $page = null !== $id ? $this->pageRepository->findOneByIdWithBlocks($id) : null;

        return null !== $page && $page->isPublished() && !$page->isDeleted() && !$page->isMembersOnly() ? $page : null;
    }

    // Published Page with a "form" Block for the Form name, linking generic routes to it
    #[AsTwigFunction('site_page_for_form_block')]
    public function getPageForFormBlock(string $formName): ?Page
    {
        return $this->pageRepository->findOneByFormBlockName($formName);
    }

    // Published pages for legal_model ids (none means all); members pages hidden from guests, and always when models are named
    #[AsTwigFunction('site_legal_pages')]
    public function getLegalPages(?array $models = null): array
    {
        $pages = $this->pageRepository->findByLegalModels($models ?? array_keys($this->defaultPagesImporter->getLegalPageSlugsByModel()));
        if (null !== $models || !$this->authorizationChecker->isGranted('IS_AUTHENTICATED')) {
            $pages = array_values(array_filter($pages, static fn (Page $page): bool => !$page->isMembersOnly()));
        }

        // Each page is drawn as a link reading its translated title, one query per page otherwise
        $this->pageTranslator->defer($pages);

        return $pages;
    }
}

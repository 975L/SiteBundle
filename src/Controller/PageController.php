<?php

/*
 * (c) 2025: 975L <contact@975l.com>
 * (c) 2025: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Controller;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\LocalizedRouteNegotiator;
use c975L\SiteBundle\Entity\Page;
use c975L\SiteBundle\Service\PageServiceInterface;
use c975L\SiteBundle\Service\PageTranslator;
use c975L\SiteBundle\Twig\CollectionItemContext;
use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Registry\CollectionSourceRegistry;
use c975L\UiBundle\Service\BlockRenderContext;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\GoneHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

use function Symfony\Component\Clock\now;

// Public pages of the site
/**
 * @author Laurent Marquet <laurent.marquet@laposte.net>
 * @copyright 2026 975L <contact@975l.com>
 */
class PageController extends AbstractController
{
    public function __construct(
        private readonly PageServiceInterface $pageService,
        private readonly ConfigServiceInterface $configService,
        private readonly CollectionSourceRegistry $collectionSourceRegistry,
        private readonly Environment $twig,
        private readonly CollectionItemContext $collectionItemContext,
        private readonly BlockRenderContext $blockRenderContext,
        private readonly RequestStack $requestStack,
        private readonly LocalizedRouteNegotiator $negotiator,
        private readonly PageTranslator $pageTranslator,
    ) {
    }

    // Localised urls answer only for pages actually translated, else 404, since nothing links to untranslated ones and a redirect wastes a hop
    private function requireTranslated(Request $request, Page $page): void
    {
        if (!$this->negotiator->isTranslated($request, $this->pageTranslator->translatedLocales($page))) {
            throw $this->createNotFoundException();
        }
    }

    // Same route in the request's language, else redirects would drop visitors back into the writing language
    /**
     * @param array<string, string> $parameters
     *
     * @return array{0: string, 1: array<string, string>}
     */
    private function sameLanguage(string $route, array $parameters = []): array
    {
        $locale = $this->requestStack->getCurrentRequest()?->attributes->get('_locale');

        return \is_string($locale) && '' !== $locale
            ? [$route . '_localized', $parameters + ['_locale' => $locale]]
            : [$route, $parameters];
    }

    // Redirects writing-language urls to the visitor's translated language; null if single language, localised url or untranslated page
    /** @param array<string, string> $parameters */
    private function writingLanguage(Request $request, Page $page, string $route, array $parameters = []): ?Response
    {
        return $this->negotiator->redirectToAskedLanguage($request, $this->pageTranslator->translatedLocales($page), $route, $parameters);
    }

    // Non-prefixed urls vary by browser language, which shared caches must be told, redirects included, else one visitor's answer spreads
    private function varyOnLanguage(Request $request, Response $response): Response
    {
        return $this->negotiator->vary($request, $response);
    }

    // REDIRECT HOME
    #[Route(
        path: '/pages',
        name: 'redirect_home_pages'
    )]
    public function redirectPages()
    {
        return $this->redirectToRoute('page_home');
    }

    // REDIRECT HOME POST, PUT, PATCH REQUESTS
    #[Route(
        path: '/',
        name: 'redirect_home_wrong_methods',
        methods: ['POST', 'PUT', 'PATCH']
    )]
    public function redirectIndexWrongMethods()
    {
        // 303 tells the client to replay the request as GET, unlike 301/302 which are meant to preserve the method
        return $this->redirectToRoute('page_home', [], 303);
    }

    // Home per language: "/" for the writing one, "/{_locale}/" for others, matching nothing on single-language sites
    #[Route(
        path: '/{_locale}/',
        name: 'page_home_localized',
        requirements: ['_locale' => '%c975l_config.locales_pattern%'],
        methods: ['GET']
    )]
    #[Route(
        path: '/',
        name: 'page_home',
        methods: ['GET']
    )]
    public function home(Request $request)
    {
        // The row alone, the blocks being rendered through one cache entry - the same lookup as any other page, the status checked here rather than in the query
        $homePage = $this->pageService->findForDisplay('home');
        if (null !== $homePage && $homePage->isPublished() && !$homePage->isDeleted()) {
            // "/" has no "page" route parameter, so set it manually for "collection" blocks on home to build detail links
            $request->attributes->set('page', 'home');

            // A home page kept for members sends an anonymous visitor to the login form, as any other page does: on a private site, the first thing a visitor meets
            if ($homePage->isMembersOnly() && !$this->isGranted('IS_AUTHENTICATED')) {
                throw $this->createAccessDeniedException();
            }

            $this->requireTranslated($request, $homePage);

            $otherLanguage = $this->writingLanguage($request, $homePage, 'page_home');
            if (null !== $otherLanguage) {
                return $this->varyOnLanguage($request, $otherLanguage);
            }

            return $this->varyOnLanguage($request, $this->render(
                '@c975LSite/pages/page.html.twig',
                ['page' => $homePage]
            ));
        }

        throw $this->createNotFoundException();
    }

    // REDIRECT PAGES POST, PUT, PATCH REQUESTS
    #[Route(
        path: '/pages/{page}',
        name: 'redirect_pages_wrong_methods',
        requirements: [
            'page' => '[a-zA-Z0-9\-\/]+',
        ],
        methods: ['POST', 'PUT', 'PATCH']
    )]
    public function redirectPagesWrongMethods()
    {
        // 303 tells the client to replay the request as GET, unlike 301/302 which are meant to preserve the method
        return $this->redirectToRoute('page_home', [], 303);
    }

    // DISPLAY
    #[Route(
        path: '/{_locale}/pages/{page}',
        name: 'page_display_localized',
        requirements: [
            '_locale' => '%c975l_config.locales_pattern%',
            'page' => '[a-zA-Z0-9\-\/]+',
        ],
        methods: ['GET']
    )]
    #[Route(
        path: '/pages/{page}',
        name: 'page_display',
        requirements: [
            'page' => '[a-zA-Z0-9\-\/]+',
        ],
        methods: ['GET']
    )]
    public function display($page, Request $request)
    {
        $slug = rtrim($page, '/');

        // The home page only has one canonical URL: the site root - the one of the language being read
        if ('home' === $slug) {
            [$route, $parameters] = $this->sameLanguage('page_home');

            return $this->redirectToRoute($route, $parameters, 301);
        }

        // 301 from "/pages/slug/" to the slashless form, avoiding duplicate urls; after the 'home' case so "/pages/home/" reaches root in one hop
        if ($page !== $slug) {
            [$route, $parameters] = $this->sameLanguage('page_display', ['page' => $slug]);

            return $this->redirectToRoute($route, $parameters, 301);
        }

        $pageObject = $this->pageService->findForDisplay($slug);

        // 301 to the stored slug since collation ignores case, avoiding duplicates and access bypass, without revealing drafts or private slugs
        if (null !== $pageObject && $pageObject->isPublished() && $pageObject->getSlug() !== $slug && (!$pageObject->isMembersOnly() || $this->isGranted('IS_AUTHENTICATED'))) {
            [$route, $parameters] = $this->sameLanguage('page_display', ['page' => (string) $pageObject->getSlug()]);

            return $this->redirectToRoute($route, $parameters, 301);
        }

        $detailHtml = null;
        $detailTitle = null;

        // No exact Page for this slug: the last segment may be a "collection" block's item slug, carried by the Page one level up (see resolveCollectionDetail())
        if (null === $pageObject && str_contains($slug, '/')) {
            $parentPage = $this->parentPageOf($slug);

            // The gate confirms response language and rejects deleted or unpublished pages before the detail's blocks and links are rendered
            if (null !== $parentPage) {
                $answered = $this->gate($request, $parentPage, $slug);
                if (null !== $answered) {
                    return $answered;
                }

                [$pageObject, $detailHtml, $detailTitle] = $this->resolveCollectionDetail($parentPage, $slug);
            }
        }

        if (null === $pageObject) {
            throw $this->createNotFoundException();
        }

        return $this->renderPage($request, $pageObject, $slug, $detailHtml, $detailTitle);
    }

    // Gate before rendering: deleted gone, unpublished 404, members login, other language redirect; null serves here, called twice on details
    private function gate(Request $request, Page $page, string $slug): ?Response
    {
        if ($page->isDeleted()) {
            throw new GoneHttpException();
        }
        if (!$page->isPublished()) {
            throw $this->createNotFoundException();
        }
        if ($page->isMembersOnly() && !$this->isGranted('IS_AUTHENTICATED')) {
            throw $this->createAccessDeniedException();
        }

        $this->requireTranslated($request, $page);

        $otherLanguage = $this->writingLanguage($request, $page, 'page_display', ['page' => $slug]);

        return null !== $otherLanguage ? $this->varyOnLanguage($request, $otherLanguage) : null;
    }

    // The page a slug resolved to, once it is one a visitor may read
    private function renderPage(Request $request, Page $pageObject, string $slug, ?string $detailHtml, ?string $detailTitle): Response
    {
        $answered = $this->gate($request, $pageObject, $slug);
        if (null !== $answered) {
            return $answered;
        }

        return $this->varyOnLanguage($request, $this->render(
            '@c975LSite/pages/page.html.twig',
            [
                'page' => $pageObject,
                'detailHtml' => $detailHtml,
                'detailTitle' => $detailTitle,
            ]
        ));
    }

    // The Page one level up from an item detail's slug, the one carrying the "collection" block that resolves its last segment
    private function parentPageOf(string $slug): ?Page
    {
        return $this->pageService->findForDisplay(substr($slug, 0, (int) strrpos($slug, '/')));
    }

    // Tries the slug's last segment as a "collection" item on a gated parent, rendering its detailPage; @return array{0: ?Page, 1: ?string, 2: ?string}
    private function resolveCollectionDetail(Page $parentPage, string $slug, bool $isPreview = false): array
    {
        $itemSlug = substr($slug, (int) strrpos($slug, '/') + 1);

        foreach ($parentPage->getBlocks() as $block) {
            $detail = $this->renderCollectionDetail($block, $itemSlug, $isPreview);
            if (null !== $detail) {
                return [$parentPage, $detail[0], $detail[1]];
            }
        }

        return [null, null, null];
    }

    // One block's attempt at the item slug, null if anything fails to line up; @return array{0: string, 1: ?string}|null, rendered page and title
    private function renderCollectionDetail(Block $block, string $itemSlug, bool $isPreview): ?array
    {
        if ('collection' !== $block->getKind()) {
            return null;
        }

        // A block hidden, or out of its dates, publishes no item page either, an editor's preview alone reading it
        if (!$isPreview && !$block->isShownAt(now())) {
            return null;
        }

        $data = $block->getData();
        $source = $data['source'] ?? null;
        $detailPageSlug = $data['detailPage'] ?? null;
        if (null === $source || null === $detailPageSlug) {
            return null;
        }

        $itemData = $this->collectionSourceRegistry->detail($source, $itemSlug);
        if (null === $itemData) {
            return null;
        }

        $detailPage = $this->findDetailPage($detailPageSlug, $isPreview);
        if (null === $detailPage) {
            return null;
        }

        $this->collectionItemContext->set($itemData);

        return [
            $this->twig->render('@c975LSite/pages/_blocks.html.twig', ['blocks' => $detailPage->getBlocks()]),
            $itemData['title'] ?? null,
        ];
    }

    // The item's detail page, gated like itself: none if deleted or unpublished (editor preview excepted), members kept as gate() does
    private function findDetailPage(string $slug, bool $isPreview): ?Page
    {
        $detailPage = $this->pageService->findWithBlocks($slug);
        if (null === $detailPage || $detailPage->isDeleted() || (!$isPreview && !$detailPage->isPublished())) {
            return null;
        }

        if ($detailPage->isMembersOnly() && !$this->isGranted('IS_AUTHENTICATED')) {
            throw $this->createAccessDeniedException();
        }

        return $detailPage;
    }

    // PREVIEW
    #[Route(
        path: '/pages/{page}/preview',
        name: 'page_preview',
        requirements: [
            'page' => '[a-zA-Z0-9\-\/]+',
        ],
        methods: ['GET'],
        priority: 1
    )]
    public function preview($page, Request $request)
    {
        $this->denyAccessUnlessGranted($this->configService->get('site-role-editor'));

        // Set before rendering: previews must show fresh saves, with collection links built against the preview route (BlockRenderContext)
        $this->blockRenderContext->disableCache();

        $slug = rtrim($page, '/');
        $pageObject = $this->pageService->findWithBlocks($slug);
        $detailHtml = null;
        $detailTitle = null;

        // Same fallback as display(), minus its gate: a preview is exactly the screen for a page the public gates turn away, and none of its html is cached (see disableCache above)
        if (null === $pageObject && str_contains($slug, '/')) {
            $parentPage = $this->parentPageOf($slug);

            if (null !== $parentPage) {
                [$pageObject, $detailHtml, $detailTitle] = $this->resolveCollectionDetail($parentPage, $slug, true);
            }
        }

        if (null === $pageObject || $pageObject->isDeleted()) {
            throw $this->createNotFoundException();
        }

        return $this->render(
            '@c975LSite/pages/page.html.twig',
            [
                'page' => $pageObject,
                'isPreview' => true,
                'detailHtml' => $detailHtml,
                'detailTitle' => $detailTitle,
            ]
        )->setPrivate();
    }
}

<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 */

namespace c975L\SiteBundle\Tests\Controller;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\LocalizedRouteNegotiator;
use c975L\SiteBundle\Controller\PageController;
use c975L\SiteBundle\Entity\Page;
use c975L\SiteBundle\Service\PageServiceInterface;
use c975L\SiteBundle\Tests\PagePublicUrlGeneratorTestTrait;
use c975L\SiteBundle\Twig\CollectionItemContext;
use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Registry\CollectionSourceRegistry;
use c975L\UiBundle\Service\BlockRenderContext;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\GoneHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Translation\LocaleSwitcher;
use Twig\Environment;

class PageControllerTest extends TestCase
{
    use PagePublicUrlGeneratorTestTrait;

    // The real resolver against the real routes, so what the controller hands the template is the group a visitor would be given
    private function createPageService(?Page $bySlug = null, array $forDisplayBySlug = []): PageServiceInterface
    {
        $service = $this->createStub(PageServiceInterface::class);
        // The home page is looked up like any other, its status checked by the controller
        if (null !== $bySlug) {
            $forDisplayBySlug += ['home' => $bySlug];
        }
        $find = static fn (string $slug): ?Page => $forDisplayBySlug[$slug] ?? null;
        $service->method('findForDisplay')->willReturnCallback($find);
        $service->method('findWithBlocks')->willReturnCallback($find);

        return $service;
    }

    private function createConfigService(): ConfigServiceInterface
    {
        $service = $this->createStub(ConfigServiceInterface::class);
        $service->method('get')->willReturn('ROLE_EDITOR');

        return $service;
    }

    // Wires a minimal container providing only the services AbstractController touches in this class: 'twig' (render), 'router' (redirectToRoute/generateUrl) and 'security.authorization_checker' (preview) - the same Environment stub is also passed as the constructor's own $twig (used by resolveCollectionDetail()), matching real DI where both resolve to the same "twig" service
    private function createController(
        PageServiceInterface $pageService,
        ConfigServiceInterface $configService,
        bool $isGranted = true,
        ?CollectionSourceRegistry $collectionSourceRegistry = null,
        ?Environment $twig = null,
        ?BlockRenderContext $blockRenderContext = null,
        array $enabledLocales = [],
        string $defaultLocale = 'fr',
        // The languages the page itself was written in, the declared ones by default - a localised url only ever answers for one of them (see PageTranslator::translatedLocales())
        ?array $translatedLocales = null,
        // One router for both the container and the negotiator, the redirect across languages being built by the second (see ConfigBundle's LocalizedRouteNegotiator)
        ?UrlGeneratorInterface $router = null,
    ): PageController {
        // What the test hands over wins, the rest falls back to the defaults beside it - an array union rather than a chain of "??", each of which counts as branching where none of this branches
        $collaborators = array_filter([
            'collectionSourceRegistry' => $collectionSourceRegistry,
            'twig' => $twig,
            'blockRenderContext' => $blockRenderContext,
            'translatedLocales' => $translatedLocales,
        ]) + [
            'collectionSourceRegistry' => $this->createStub(CollectionSourceRegistry::class),
            'twig' => $this->createRenderingTwig(),
            'blockRenderContext' => new BlockRenderContext(),
            'translatedLocales' => array_values(array_unique([$defaultLocale, ...$enabledLocales])),
        ];

        // The "page" parameter is appended when there is one, so a redirect to page_display can be asserted on the slug it targets and not only on its status code
        if (null === $router) {
            $router = $this->createStub(UrlGeneratorInterface::class);
            $router->method('generate')->willReturnCallback(
                static fn (string $name, array $parameters = []): string => '/' . $name . (isset($parameters['page']) ? '/' . $parameters['page'] : '')
            );
        }

        $siteLocales = $this->createSiteLocales($enabledLocales, $defaultLocale);

        $controller = new PageController(
            $pageService,
            $configService,
            $collaborators['collectionSourceRegistry'],
            $collaborators['twig'],
            new CollectionItemContext(),
            $collaborators['blockRenderContext'],
            new RequestStack(),
            // The real negotiator rather than a double: the three rules it holds are what half the assertions below are about (see ConfigBundle's LocalizedRouteNegotiator)
            new LocalizedRouteNegotiator($siteLocales, new LocaleSwitcher($defaultLocale, []), $router),
            $this->createPageTranslator($collaborators['translatedLocales']),
        );

        $authorizationChecker = $this->createStub(AuthorizationCheckerInterface::class);
        $authorizationChecker->method('isGranted')->willReturn($isGranted);

        $container = new Container();
        $container->set('twig', $collaborators['twig']);
        $container->set('router', $router);
        $container->set('security.authorization_checker', $authorizationChecker);
        $controller->setContainer($container);

        return $controller;
    }

    // The render stub a test saying nothing about Twig gets: the view name and the page's own title, which is what most assertions read
    private function createRenderingTwig(): Environment
    {
        $twig = $this->createStub(Environment::class);
        $twig->method('render')->willReturnCallback(
            static fn (string $view, array $parameters = []): string => $view . ':' . ($parameters['page']->getTitle() ?? '')
        );

        return $twig;
    }

    // A slug starting with "pdf" ("pdf-a-telecharger") is a page like any other: no route of the bundle lives under /pages/pdf any more
    public function testEveryPageRouteAcceptsASlugStartingWithPdf(): void
    {
        $checked = 0;
        foreach (new \ReflectionClass(PageController::class)->getMethods() as $method) {
            foreach ($method->getAttributes(Route::class) as $attribute) {
                $requirement = $attribute->newInstance()->requirements['page'] ?? null;
                if (null !== $requirement) {
                    $this->assertMatchesRegularExpression('#^(' . $requirement . ')$#', 'pdf-a-telecharger', $method->getName());
                    ++$checked;
                }
            }
        }

        $this->assertSame(4, $checked);
    }

    public function testRedirectPagesRedirectsToHome(): void
    {
        $controller = $this->createController($this->createPageService(), $this->createConfigService());

        $response = $controller->redirectPages();

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame('/page_home', $response->getTargetUrl());
    }

    public function testRedirectIndexWrongMethodsRedirectsToHome(): void
    {
        $controller = $this->createController($this->createPageService(), $this->createConfigService());

        $this->assertSame('/page_home', $controller->redirectIndexWrongMethods()->getTargetUrl());
    }

    public function testRedirectPagesWrongMethodsRedirectsToHome(): void
    {
        $controller = $this->createController($this->createPageService(), $this->createConfigService());

        $this->assertSame('/page_home', $controller->redirectPagesWrongMethods()->getTargetUrl());
    }

    // The home page is rendered when the 'home' slug resolves to a Page
    public function testHomeRendersPageWhenFound(): void
    {
        $page = new Page()->setTitle('Home')->setSlug('home')->setIsPublished(true);
        $controller = $this->createController($this->createPageService(bySlug: $page), $this->createConfigService());

        $response = $controller->home(new Request());

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('@c975LSite/pages/page.html.twig:Home', $response->getContent());
    }

    // A home page kept for members sends an anonymous visitor to the login form, through the firewall's answer to the denial
    public function testHomeDeniesAMembersOnlyHomePageToAnAnonymousVisitor(): void
    {
        $page = new Page()->setTitle('Home')->setSlug('home')->setIsPublished(true)->setIsMembersOnly(true);
        $controller = $this->createController($this->createPageService(bySlug: $page), $this->createConfigService(), isGranted: false);

        $this->expectException(AccessDeniedException::class);
        $controller->home(new Request());
    }

    // No 'home' page exists yet (fresh install): a 404 is thrown rather than an error
    public function testHomeThrows404WhenPageNotFound(): void
    {
        $controller = $this->createController($this->createPageService(bySlug: null), $this->createConfigService());

        $this->expectException(NotFoundHttpException::class);
        $controller->home(new Request());
    }

    // A "collection" block rendered on the home page (route "/", no "{page}" route parameter unlike page_display's "/pages/{page}") must still be able to resolve its own items' detail links
    public function testHomeSetsPageRequestAttributeToHomeForCollectionBlockDetailLinks(): void
    {
        $page = new Page()->setTitle('Home')->setSlug('home')->setIsPublished(true);
        $controller = $this->createController($this->createPageService(bySlug: $page), $this->createConfigService());

        $request = new Request();
        $controller->home($request);

        $this->assertSame('home', $request->attributes->get('page'));
    }

    // The 'home' slug has one canonical URL: the site root, not /pages/home
    public function testDisplayRedirectsHomeSlugToSiteRoot(): void
    {
        $controller = $this->createController($this->createPageService(), $this->createConfigService());

        $response = $controller->display('home', new Request());

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(301, $response->getStatusCode());
        $this->assertSame('/page_home', $response->getTargetUrl());
    }

    // A trailing slash on the slug is trimmed before lookup/comparison
    public function testDisplayTrimsTrailingSlashBeforeRedirectingHomeSlug(): void
    {
        $controller = $this->createController($this->createPageService(), $this->createConfigService());

        $this->assertSame(301, $controller->display('home/', new Request())->getStatusCode());
    }

    // Both forms used to answer 200 with the same content, leaving the crawler two urls for one page
    public function testDisplayRedirectsATrailingSlashToTheSlashlessUrl(): void
    {
        $page = new Page()->setTitle('Blocks')->setSlug('blocks')->setIsPublished(true);
        $controller = $this->createController(
            $this->createPageService(forDisplayBySlug: ['blocks' => $page]),
            $this->createConfigService(),
        );

        $response = $controller->display('blocks/', new Request());

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(301, $response->getStatusCode());
        $this->assertSame('/page_display/blocks', $response->getTargetUrl());
    }

    // The database finds a page whatever the case of its slug: the same page would otherwise answer on as many urls, and an access rule written on the stored slug be walked around
    public function testDisplayRedirectsASlugInAnotherCaseToTheStoredOne(): void
    {
        $page = new Page()->setTitle('About')->setSlug('about')->setIsPublished(true);
        $controller = $this->createController(
            $this->createPageService(forDisplayBySlug: ['About' => $page]),
            $this->createConfigService(),
        );

        $response = $controller->display('About', new Request());

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(301, $response->getStatusCode());
        $this->assertSame('/page_display/about', $response->getTargetUrl());
    }

    // A draft asked in another case gets the same 404 as a slug nobody wrote: a redirect would tell the draft exists
    public function testDisplayThrowsNotFoundForADraftSlugInAnotherCase(): void
    {
        $page = new Page()->setTitle('Draft')->setSlug('draft')->setIsPublished(false);
        $controller = $this->createController(
            $this->createPageService(forDisplayBySlug: ['Draft' => $page]),
            $this->createConfigService(),
        );

        $this->expectException(NotFoundHttpException::class);
        $controller->display('Draft', new Request());
    }

    // A deleted page yields a 410 Gone, not a plain 404 - lets clients/search engines know it's permanent
    public function testDisplayThrowsGoneWhenPageIsDeleted(): void
    {
        $page = new Page()->setTitle('Gone')->setSlug('gone')->setIsPublished(true)->setIsDeleted(true);
        $controller = $this->createController(
            $this->createPageService(forDisplayBySlug: ['gone' => $page]),
            $this->createConfigService(),
        );

        $this->expectException(GoneHttpException::class);
        $controller->display('gone', new Request());
    }

    // An unpublished (draft) page is not publicly visible: 404, same as if it didn't exist
    public function testDisplayThrowsNotFoundWhenPageIsUnpublished(): void
    {
        $page = new Page()->setTitle('Draft')->setSlug('draft')->setIsPublished(false);
        $controller = $this->createController(
            $this->createPageService(forDisplayBySlug: ['draft' => $page]),
            $this->createConfigService(),
        );

        $this->expectException(NotFoundHttpException::class);
        $controller->display('draft', new Request());
    }

    // A page kept for members sends an anonymous visitor to the login form, the firewall's entry point answering the AccessDeniedException
    public function testDisplayDeniesAMembersOnlyPageToAnAnonymousVisitor(): void
    {
        $page = new Page()->setTitle('Members')->setSlug('members')->setIsPublished(true)->setIsMembersOnly(true);
        $controller = $this->createController(
            $this->createPageService(forDisplayBySlug: ['members' => $page]),
            $this->createConfigService(),
            isGranted: false,
        );

        $this->expectException(AccessDeniedException::class);
        $controller->display('members', new Request());
    }

    // Asked for in another case, a page kept for members still denies an anonymous visitor rather than redirecting to its stored slug - the 301 would tell the slug exists
    public function testDisplayDeniesAMembersOnlyPageInAnotherCaseBeforeRedirecting(): void
    {
        $page = new Page()->setTitle('Members')->setSlug('members')->setIsPublished(true)->setIsMembersOnly(true);
        $controller = $this->createController(
            $this->createPageService(forDisplayBySlug: ['Members' => $page]),
            $this->createConfigService(),
            isGranted: false,
        );

        $this->expectException(AccessDeniedException::class);
        $controller->display('Members', new Request());
    }

    // A public page whose collection block points at a detail page kept for members sends an anonymous visitor to the login form, as that page itself would
    public function testDisplayDeniesACollectionDetailFromAMembersOnlyDetailPageToAnAnonymousVisitor(): void
    {
        $parent = new Page()->setTitle('Catalog')->setSlug('catalog')->setIsPublished(true);
        $parent->addBlock(new Block()->setKind('collection')->setData([
            'source' => 'app.collection.demo',
            'detailPage' => 'catalog-detail',
        ]));
        $detailPage = new Page()->setTitle('Detail template')->setSlug('catalog-detail')->setIsPublished(true)->setIsMembersOnly(true);

        $collectionSourceRegistry = $this->createStub(CollectionSourceRegistry::class);
        $collectionSourceRegistry->method('detail')->willReturn(['title' => 'Item One']);

        $controller = $this->createController(
            $this->createPageService(forDisplayBySlug: [
                'catalog' => $parent,
                'catalog-detail' => $detailPage,
            ]),
            $this->createConfigService(),
            isGranted: false,
            collectionSourceRegistry: $collectionSourceRegistry,
        );

        $this->expectException(AccessDeniedException::class);
        $controller->display('catalog/item-1', new Request());
    }

    // A detail page unpublished or in the trash is no page at all: the item answers as if it had none, its template unread
    public function testDisplayFindsNoCollectionDetailThroughADetailPageOffline(): void
    {
        foreach ([new Page()->setIsPublished(false), new Page()->setIsPublished(true)->setIsDeleted(true)] as $detailPage) {
            try {
                $this->detailController($detailPage)->display('catalog/item-1', new Request());
                $this->fail('The item of an offline detail page was served.');
            } catch (NotFoundHttpException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    // A preview is the one screen for a draft, and the trash stays closed to it too
    public function testAPreviewDrawsADraftDetailPageButNotOneInTheTrash(): void
    {
        $response = $this->detailController(new Page()->setIsPublished(false))->preview('catalog/item-1', new Request());
        $this->assertSame(200, $response->getStatusCode());

        $this->expectException(NotFoundHttpException::class);
        $this->detailController(new Page()->setIsDeleted(true))->preview('catalog/item-1', new Request());
    }

    // A published page whose collection block renders its items through the given detail page
    private function detailController(Page $detailPage): PageController
    {
        $parent = new Page()->setTitle('Catalog')->setSlug('catalog')->setIsPublished(true);
        $parent->addBlock(new Block()->setKind('collection')->setData(['source' => 'app.collection.demo', 'detailPage' => 'catalog-detail']));

        $collectionSourceRegistry = $this->createStub(CollectionSourceRegistry::class);
        $collectionSourceRegistry->method('detail')->willReturn(['title' => 'Item One']);

        $twig = $this->createStub(Environment::class);
        $twig->method('render')->willReturn('<detail>');

        return $this->createController(
            $this->createPageService(forDisplayBySlug: ['catalog' => $parent, 'catalog-detail' => $detailPage->setTitle('Detail')->setSlug('catalog-detail')]),
            $this->createConfigService(),
            collectionSourceRegistry: $collectionSourceRegistry,
            twig: $twig,
        );
    }

    public function testDisplayThrowsNotFoundWhenPageDoesNotExist(): void
    {
        $controller = $this->createController($this->createPageService(), $this->createConfigService());

        $this->expectException(NotFoundHttpException::class);
        $controller->display('unknown', new Request());
    }

    public function testDisplayRendersPublishedNonDeletedPage(): void
    {
        $page = new Page()->setTitle('About')->setSlug('about')->setIsPublished(true);
        $controller = $this->createController(
            $this->createPageService(forDisplayBySlug: ['about' => $page]),
            $this->createConfigService(),
        );

        $response = $controller->display('about', new Request());

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('@c975LSite/pages/page.html.twig:About', $response->getContent());
    }

    // No exact Page for "catalog/item-1", but "catalog" exists with a "collection" block (source + detailPage) - the item slug resolves against the source's own "detail" callable, then the SEPARATE detail Page's own blocks render normally, with no dedicated Page/Block per item
    public function testDisplayResolvesCollectionDetailFromASeparateDetailPage(): void
    {
        $parent = new Page()->setTitle('Catalog')->setSlug('catalog')->setIsPublished(true);
        $parent->addBlock(new Block()->setKind('collection')->setData([
            'source' => 'app.collection.demo',
            'detailPage' => 'catalog-detail',
        ]));

        $detailPage = new Page()->setTitle('Detail template')->setSlug('catalog-detail')->setIsPublished(true);
        $detailPage->addBlock(new Block()->setKind('twig_content')->setData(['templatePath' => 'demo/detail.html.twig']));

        $collectionSourceRegistry = $this->createStub(CollectionSourceRegistry::class);
        $collectionSourceRegistry->method('detail')->willReturnCallback(
            static fn (string $source, string $slug): ?array => 'app.collection.demo' === $source && 'item-1' === $slug
                ? ['title' => 'Item One']
                : null
        );

        $capturedPageParameters = null;
        $twig = $this->createStub(Environment::class);
        $twig->method('render')->willReturnCallback(
            function (string $view, array $parameters = []) use (&$capturedPageParameters): string {
                if ('@c975LSite/pages/page.html.twig' === $view) {
                    $capturedPageParameters = $parameters;

                    return 'page-shell';
                }

                // resolveCollectionDetail() rendering the detail Page's own blocks
                return $view . ':' . count($parameters['blocks']);
            }
        );

        $controller = $this->createController(
            $this->createPageService(forDisplayBySlug: [
                'catalog' => $parent,
                'catalog-detail' => $detailPage,
            ]),
            $this->createConfigService(),
            collectionSourceRegistry: $collectionSourceRegistry,
            twig: $twig,
        );

        $response = $controller->display('catalog/item-1', new Request());

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('@c975LSite/pages/_blocks.html.twig:1', $capturedPageParameters['detailHtml']);
    }

    // A block writes its internal links in the language being read, then caches the html under that language (see PageLinkLocalizer). Rendering the detail before the language is settled cached the writing language's links under the reading language's key, and the redirect that follows served that very entry, for good
    public function testAnItemDetailAskedInAnotherLanguageIsRedirectedBeforeAnythingIsRendered(): void
    {
        $parent = new Page()->setTitle('Catalog')->setSlug('catalog')->setIsPublished(true);
        $parent->addBlock(new Block()->setKind('collection')->setData([
            'source' => 'app.collection.demo',
            'detailPage' => 'catalog-detail',
        ]));

        $detailPage = new Page()->setTitle('Detail template')->setSlug('catalog-detail')->setIsPublished(true);
        $detailPage->addBlock(new Block()->setKind('twig_content')->setData(['templatePath' => 'demo/detail.html.twig']));

        $collectionSourceRegistry = $this->createStub(CollectionSourceRegistry::class);
        $collectionSourceRegistry->method('detail')->willReturn(['title' => 'Item One']);

        $rendered = [];
        $twig = $this->createStub(Environment::class);
        $twig->method('render')->willReturnCallback(
            function (string $view, array $parameters = []) use (&$rendered): string {
                $rendered[] = $view;

                return 'rendered';
            }
        );

        $controller = $this->createController(
            $this->createPageService(forDisplayBySlug: [
                'catalog' => $parent,
                'catalog-detail' => $detailPage,
            ]),
            $this->createConfigService(),
            enabledLocales: ['fr', 'en'],
            collectionSourceRegistry: $collectionSourceRegistry,
            twig: $twig,
        );

        $request = Request::create('/pages/catalog/item-1');
        $request->headers->set('Accept-Language', 'en');
        $request->setLocale('en');

        $response = $controller->display('catalog/item-1', $request);

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame('/page_display_localized/catalog/item-1', $response->getTargetUrl());
        $this->assertSame([], $rendered, 'The detail was rendered before the language was settled, caching the writing language\'s links under the reading language\'s key');
    }

    // A page can carry more than one "collection" block, each with its own source/detailPage - only the one whose source actually resolves the item slug must win, not just the last one on the page (the matching block is deliberately NOT last here, so a "last one wins" regression would 404)
    public function testDisplayResolvesTheCollectionBlockWhoseSourceMatchesWhenThePageHasSeveral(): void
    {
        $parent = new Page()->setTitle('Catalog')->setSlug('catalog')->setIsPublished(true);
        $parent->addBlock(new Block()->setKind('collection')->setData([
            'source' => 'app.collection.team',
            'detailPage' => 'team-detail',
        ]));
        $parent->addBlock(new Block()->setKind('collection')->setData([
            'source' => 'app.collection.projects',
            'detailPage' => 'project-detail',
        ]));

        $projectDetailPage = new Page()->setTitle('Project detail')->setSlug('project-detail')->setIsPublished(true);
        $teamDetailPage = new Page()->setTitle('Team detail')->setSlug('team-detail')->setIsPublished(true);

        $collectionSourceRegistry = $this->createStub(CollectionSourceRegistry::class);
        $collectionSourceRegistry->method('detail')->willReturnCallback(
            static fn (string $source, string $slug): ?array => 'app.collection.team' === $source && 'member-1' === $slug
                ? ['title' => 'Member One']
                : null
        );

        $capturedPageParameters = null;
        $twig = $this->createStub(Environment::class);
        $twig->method('render')->willReturnCallback(
            function (string $view, array $parameters = []) use (&$capturedPageParameters): string {
                if ('@c975LSite/pages/page.html.twig' === $view) {
                    $capturedPageParameters = $parameters;

                    return 'page-shell';
                }

                return $view . ':' . count($parameters['blocks']);
            }
        );

        $controller = $this->createController(
            $this->createPageService(forDisplayBySlug: [
                'catalog' => $parent,
                'project-detail' => $projectDetailPage,
                'team-detail' => $teamDetailPage,
            ]),
            $this->createConfigService(),
            collectionSourceRegistry: $collectionSourceRegistry,
            twig: $twig,
        );

        $response = $controller->display('catalog/member-1', new Request());

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('Member One', $capturedPageParameters['detailTitle']);
    }

    // The item's data is exposed to the detail Page's own blocks via the "collectionItem" Twig global (CollectionItemContext), not passed as this render's own $context
    public function testDisplaySetsTheCollectionItemContextBeforeRenderingTheDetailPage(): void
    {
        $parent = new Page()->setTitle('Catalog')->setSlug('catalog')->setIsPublished(true);
        $parent->addBlock(new Block()->setKind('collection')->setData([
            'source' => 'app.collection.demo',
            'detailPage' => 'catalog-detail',
        ]));

        $detailPage = new Page()->setTitle('Detail template')->setSlug('catalog-detail')->setIsPublished(true);

        $collectionSourceRegistry = $this->createStub(CollectionSourceRegistry::class);
        $collectionSourceRegistry->method('detail')->willReturn(['title' => 'Item One']);

        $collectionItemContext = new CollectionItemContext();
        $capturedItem = null;
        $twig = $this->createStub(Environment::class);
        $twig->method('render')->willReturnCallback(
            function (string $view) use (&$capturedItem, $collectionItemContext): string {
                if ('@c975LSite/pages/_blocks.html.twig' === $view) {
                    $capturedItem = $collectionItemContext->get();
                }

                return $view;
            }
        );

        $controller = new PageController(
            $this->createPageService(forDisplayBySlug: [
                'catalog' => $parent,
                'catalog-detail' => $detailPage,
            ]),
            $this->createConfigService(),
            $collectionSourceRegistry,
            $twig,
            $collectionItemContext,
            new BlockRenderContext(),
            new RequestStack(),
            new LocalizedRouteNegotiator($this->createSiteLocales(), new LocaleSwitcher('fr', []), $this->createStub(UrlGeneratorInterface::class)),
            $this->createPageTranslator(),
        );
        $router = $this->createStub(UrlGeneratorInterface::class);
        $container = new Container();
        $container->set('twig', $twig);
        $container->set('router', $router);
        $controller->setContainer($container);

        $controller->display('catalog/item-1', new Request());

        $this->assertSame(['title' => 'Item One'], $capturedItem);
    }

    // The item slug's title (from the source's own "detail" data) is forwarded as "detailTitle", so that URL's <title> reflects the item, not the parent Page's own generic one
    public function testDisplayForwardsTheItemsOwnTitleAsDetailTitle(): void
    {
        $parent = new Page()->setTitle('Catalog')->setSlug('catalog')->setIsPublished(true);
        $parent->addBlock(new Block()->setKind('collection')->setData([
            'source' => 'app.collection.demo',
            'detailPage' => 'catalog-detail',
        ]));
        $detailPage = new Page()->setTitle('Detail template')->setSlug('catalog-detail')->setIsPublished(true);

        $collectionSourceRegistry = $this->createStub(CollectionSourceRegistry::class);
        $collectionSourceRegistry->method('detail')->willReturn(['title' => 'Item One']);

        $capturedPageParameters = null;
        $twig = $this->createStub(Environment::class);
        $twig->method('render')->willReturnCallback(
            function (string $view, array $parameters = []) use (&$capturedPageParameters): string {
                if ('@c975LSite/pages/page.html.twig' === $view) {
                    $capturedPageParameters = $parameters;
                }

                return $view;
            }
        );

        $controller = $this->createController(
            $this->createPageService(forDisplayBySlug: [
                'catalog' => $parent,
                'catalog-detail' => $detailPage,
            ]),
            $this->createConfigService(),
            collectionSourceRegistry: $collectionSourceRegistry,
            twig: $twig,
        );

        $controller->display('catalog/item-1', new Request());

        $this->assertSame('Item One', $capturedPageParameters['detailTitle']);
    }

    // No "detailPage" set on the "collection" block: nothing tells resolveCollectionDetail() which Page renders the detail view, so this falls through to a plain 404 - same as an unknown parent slug
    public function testDisplayThrowsNotFoundWhenTheCollectionBlockHasNoDetailPage(): void
    {
        $parent = new Page()->setTitle('Catalog')->setSlug('catalog')->setIsPublished(true);
        $parent->addBlock(new Block()->setKind('collection')->setData(['source' => 'app.collection.demo']));

        $collectionSourceRegistry = $this->createStub(CollectionSourceRegistry::class);
        $collectionSourceRegistry->method('detail')->willReturn(['title' => 'Item One']);

        $controller = $this->createController(
            $this->createPageService(forDisplayBySlug: ['catalog' => $parent]),
            $this->createConfigService(),
            collectionSourceRegistry: $collectionSourceRegistry,
        );

        $this->expectException(NotFoundHttpException::class);
        $controller->display('catalog/item-1', new Request());
    }

    // "detailPage" is set but no Page exists with that slug (e.g. a typo, or it was deleted): falls through to a 404 rather than an error
    public function testDisplayThrowsNotFoundWhenTheDetailPageDoesNotExist(): void
    {
        $parent = new Page()->setTitle('Catalog')->setSlug('catalog')->setIsPublished(true);
        $parent->addBlock(new Block()->setKind('collection')->setData([
            'source' => 'app.collection.demo',
            'detailPage' => 'does-not-exist',
        ]));

        $collectionSourceRegistry = $this->createStub(CollectionSourceRegistry::class);
        $collectionSourceRegistry->method('detail')->willReturn(['title' => 'Item One']);

        $controller = $this->createController(
            $this->createPageService(forDisplayBySlug: ['catalog' => $parent]),
            $this->createConfigService(),
            collectionSourceRegistry: $collectionSourceRegistry,
        );

        $this->expectException(NotFoundHttpException::class);
        $controller->display('catalog/item-1', new Request());
    }

    // The source resolves no item for this slug: falls through to a 404
    public function testDisplayThrowsNotFoundWhenTheSourceResolvesNoItem(): void
    {
        $parent = new Page()->setTitle('Catalog')->setSlug('catalog')->setIsPublished(true);
        $parent->addBlock(new Block()->setKind('collection')->setData([
            'source' => 'app.collection.demo',
            'detailPage' => 'catalog-detail',
        ]));
        $detailPage = new Page()->setTitle('Detail template')->setSlug('catalog-detail')->setIsPublished(true);

        $collectionSourceRegistry = $this->createStub(CollectionSourceRegistry::class);
        $collectionSourceRegistry->method('detail')->willReturn(null);

        $controller = $this->createController(
            $this->createPageService(forDisplayBySlug: [
                'catalog' => $parent,
                'catalog-detail' => $detailPage,
            ]),
            $this->createConfigService(),
            collectionSourceRegistry: $collectionSourceRegistry,
        );

        $this->expectException(NotFoundHttpException::class);
        $controller->display('catalog/unknown', new Request());
    }

    // Preview is gated behind the configurable "site-role-editor" role - a visitor without it is denied
    public function testPreviewDeniesAccessWhenRoleNotGranted(): void
    {
        $controller = $this->createController($this->createPageService(), $this->createConfigService(), isGranted: false);

        $this->expectException(AccessDeniedException::class);
        $controller->preview('draft', new Request());
    }

    // An editor can preview a draft (unpublished) page - display() would 404 it, preview() must not
    public function testPreviewRendersUnpublishedPageAsPrivateResponse(): void
    {
        $page = new Page()->setTitle('Draft')->setSlug('draft')->setIsPublished(false);
        $controller = $this->createController(
            $this->createPageService(forDisplayBySlug: ['draft' => $page]),
            $this->createConfigService(),
        );

        $response = $controller->preview('draft', new Request());

        $this->assertSame(200, $response->getStatusCode());
        $this->assertTrue($response->headers->hasCacheControlDirective('private'));
    }

    // A deleted page still can't be previewed, even by an editor
    public function testPreviewThrowsNotFoundWhenPageIsDeleted(): void
    {
        $page = new Page()->setTitle('Gone')->setSlug('gone')->setIsPublished(true)->setIsDeleted(true);
        $controller = $this->createController(
            $this->createPageService(forDisplayBySlug: ['gone' => $page]),
            $this->createConfigService(),
        );

        $this->expectException(NotFoundHttpException::class);
        $controller->preview('gone', new Request());
    }

    // Nothing of a preview may be read from or written into UiBundle's block cache: it has to show what was just saved, and its "collection" blocks build their items' links against the preview route
    public function testPreviewDisablesTheBlockRenderCache(): void
    {
        $page = new Page()->setTitle('Draft')->setSlug('draft')->setIsPublished(false);
        $blockRenderContext = new BlockRenderContext();
        $controller = $this->createController(
            $this->createPageService(forDisplayBySlug: ['draft' => $page]),
            $this->createConfigService(),
            blockRenderContext: $blockRenderContext,
        );

        $controller->preview('draft', new Request());

        $this->assertTrue($blockRenderContext->isCacheDisabled());
    }

    // The public route is the one the cache exists for - only preview() opts out of it
    public function testDisplayLeavesTheBlockRenderCacheEnabled(): void
    {
        $page = new Page()->setTitle('Live')->setSlug('live')->setIsPublished(true);
        $blockRenderContext = new BlockRenderContext();
        $controller = $this->createController(
            $this->createPageService(forDisplayBySlug: ['live' => $page]),
            $this->createConfigService(),
            blockRenderContext: $blockRenderContext,
        );

        $controller->display('live', new Request());

        $this->assertFalse($blockRenderContext->isCacheDisabled());
    }

    public function testPreviewThrowsNotFoundWhenPageDoesNotExist(): void
    {
        $controller = $this->createController($this->createPageService(), $this->createConfigService());

        $this->expectException(NotFoundHttpException::class);
        $controller->preview('unknown', new Request());
    }

    // An editor can preview an unpublished parent Page's own collection detail views too, before publishing anything - same resolveCollectionDetail() fallback as display()
    public function testPreviewResolvesCollectionDetailForAnUnpublishedParentPage(): void
    {
        $parent = new Page()->setTitle('Catalog')->setSlug('catalog')->setIsPublished(false);
        $parent->addBlock(new Block()->setKind('collection')->setData([
            'source' => 'app.collection.demo',
            'detailPage' => 'catalog-detail',
        ]));
        $detailPage = new Page()->setTitle('Detail template')->setSlug('catalog-detail')->setIsPublished(true);

        $collectionSourceRegistry = $this->createStub(CollectionSourceRegistry::class);
        $collectionSourceRegistry->method('detail')->willReturn(['title' => 'Item One']);

        $capturedPageParameters = null;
        $twig = $this->createStub(Environment::class);
        $twig->method('render')->willReturnCallback(
            function (string $view, array $parameters = []) use (&$capturedPageParameters): string {
                if ('@c975LSite/pages/page.html.twig' === $view) {
                    $capturedPageParameters = $parameters;

                    return 'page-shell';
                }

                return $view . ':' . count($parameters['blocks']);
            }
        );

        $controller = $this->createController(
            $this->createPageService(forDisplayBySlug: [
                'catalog' => $parent,
                'catalog-detail' => $detailPage,
            ]),
            $this->createConfigService(),
            collectionSourceRegistry: $collectionSourceRegistry,
            twig: $twig,
        );

        $response = $controller->preview('catalog/item-1', new Request());

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('@c975LSite/pages/_blocks.html.twig:0', $capturedPageParameters['detailHtml']);
    }

    // Regression guard on the removed theme preset catalog: ?preset is an ordinary, unknown query param now, neither read by the controller nor handed to the template - a site has one theme of its own (assets/styles/themes/theme.css), there is nothing left to preview against
    public function testPreviewPassesNoThemePresetToTheTemplate(): void
    {
        $page = new Page()->setTitle('Draft')->setSlug('draft')->setIsPublished(false);
        $controller = $this->createController(
            $this->createPageService(forDisplayBySlug: ['draft' => $page]),
            $this->createConfigService(),
        );

        $twig = $this->createStub(Environment::class);
        $capturedParameters = null;
        $twig->method('render')->willReturnCallback(
            function (string $view, array $parameters = []) use (&$capturedParameters): string {
                $capturedParameters = $parameters;

                return $view;
            }
        );
        $authorizationChecker = $this->createStub(AuthorizationCheckerInterface::class);
        $authorizationChecker->method('isGranted')->willReturn(true);
        $container = new Container();
        $container->set('twig', $twig);
        $container->set('router', $this->createStub(UrlGeneratorInterface::class));
        $container->set('security.authorization_checker', $authorizationChecker);
        $controller->setContainer($container);

        $controller->preview('draft', new Request(['preset' => 'anything']));

        $this->assertArrayNotHasKey('previewPreset', $capturedParameters);
    }

    // The bare urls are what the sitemap and the hreflang groups declare as the writing language's versions: a visitor asking for a language the site was translated into is sent to that language's url rather than served another language here
    public function testAVisitorAskingForATranslatedLanguageIsSentToItsOwnUrl(): void
    {
        $controller = $this->createController(
            $this->createPageService(new Page()->setSlug('home')->setTitle('Accueil')->setIsPublished(true)),
            $this->createConfigService(),
            enabledLocales: ['fr', 'en'],
        );

        $request = Request::create('/');
        $request->headers->set('Accept-Language', 'en');
        $request->setLocale('en');

        $response = $controller->home($request);

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame('/page_home_localized', $response->getTargetUrl());
        // The redirect varies by language just as the page does: a cached 302 would send everyone into one visitor's language
        $this->assertSame(['Accept-Language'], $response->getVary());
    }

    // The same visitor, on a page nobody translated: sending them to "/en/" would only hand them the French page under lang="en", which is what the site did before the gate
    public function testAVisitorAskingForALanguageThePageWasNeverWrittenInStaysOnIt(): void
    {
        $controller = $this->createController(
            $this->createPageService(new Page()->setSlug('home')->setTitle('Accueil')->setIsPublished(true)),
            $this->createConfigService(),
            enabledLocales: ['fr', 'en'],
            translatedLocales: ['fr'],
        );

        $request = Request::create('/');
        $request->headers->set('Accept-Language', 'en');
        $request->setLocale('en');

        $this->assertSame(200, $controller->home($request)->getStatusCode());
    }

    // The localised routes exist for every language the site declares, and answer only for the pages that language was written in: nothing ever linked to the others, neither the head nor the sitemap declaring them
    public function testALocalisedUrlIsNotFoundOnAPageThatLanguageWasNeverWrittenIn(): void
    {
        $controller = $this->createController(
            $this->createPageService(new Page()->setSlug('home')->setTitle('Accueil')->setIsPublished(true)),
            $this->createConfigService(),
            enabledLocales: ['fr', 'en'],
            translatedLocales: ['fr'],
        );

        $request = Request::create('/en/');
        $request->attributes->set('_locale', 'en');

        $this->expectException(NotFoundHttpException::class);

        $controller->home($request);
    }

    // The very same url, once that language has been written: the gate is about the page, never about the route
    public function testALocalisedUrlAnswersOnceThePageIsTranslated(): void
    {
        $controller = $this->createController(
            $this->createPageService(new Page()->setSlug('home')->setTitle('Accueil')->setIsPublished(true)),
            $this->createConfigService(),
            enabledLocales: ['fr', 'en'],
            translatedLocales: ['fr', 'en'],
        );

        $request = Request::create('/en/');
        $request->attributes->set('_locale', 'en');

        $this->assertSame(200, $controller->home($request)->getStatusCode());
    }

    // A crawler announcing no language at all is left on the url it asked for, answered in the writing language
    public function testAVisitorAskingForNothingIsServedTheWritingLanguage(): void
    {
        $controller = $this->createController(
            $this->createPageService(new Page()->setSlug('home')->setTitle('Accueil')->setIsPublished(true)),
            $this->createConfigService(),
            enabledLocales: ['fr', 'en'],
        );

        // Request::create() announces a language of its own, so the header is taken back off: this is a client announcing none
        $request = Request::create('/');
        $request->headers->remove('Accept-Language');
        $request->setLocale('en');

        $response = $controller->home($request);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('fr', $request->getLocale());
    }

    // What a bare url answers depends on the language the browser asks for, which a shared cache has to be told
    public function testABareUrlSaysItsAnswerDependsOnTheLanguageAsked(): void
    {
        $controller = $this->createController(
            $this->createPageService(new Page()->setSlug('home')->setTitle('Accueil')->setIsPublished(true)),
            $this->createConfigService(),
            enabledLocales: ['fr', 'en'],
        );

        $request = Request::create('/');
        $request->setLocale('fr');

        $this->assertSame(['Accept-Language'], $controller->home($request)->getVary());
    }

    // A site declaring a single language answers exactly as it always has: no redirect, and nothing said about any language
    public function testASingleLanguageSiteAnswersAsBefore(): void
    {
        $controller = $this->createController(
            $this->createPageService(new Page()->setSlug('home')->setTitle('Accueil')->setIsPublished(true)),
            $this->createConfigService(),
        );

        $request = Request::create('/');
        $request->headers->set('Accept-Language', 'en');
        $request->setLocale('en');

        $response = $controller->home($request);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame([], $response->getVary());
    }

    // The browser announces a regional variant, the site declares the language: LocaleListener reads "en-GB" as "en" through getPreferredLanguage(), and the controller has to read it the same way or the visitor is served the writing language on a site translated for them
    public function testARegionalVariantIsRecognisedAsItsLanguage(): void
    {
        $controller = $this->createController(
            $this->createPageService(new Page()->setSlug('home')->setTitle('Accueil')->setIsPublished(true)),
            $this->createConfigService(),
            enabledLocales: ['fr', 'en'],
        );

        $request = Request::create('/');
        $request->headers->set('Accept-Language', 'en-GB');
        $request->setLocale('en');

        $response = $controller->home($request);

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame('/page_home_localized', $response->getTargetUrl());
    }

    // The first click on the language menu, by a visitor arriving without a session cookie: the language is read from the query the menu links to, or that click would be served the writing language and only the one after it would move them
    public function testAPickedLanguageMovesTheVisitorOnThatVeryRequest(): void
    {
        $controller = $this->createController(
            $this->createPageService(new Page()->setSlug('home')->setTitle('Accueil')->setIsPublished(true)),
            $this->createConfigService(),
            enabledLocales: ['fr', 'en'],
        );

        // What the menu links to, on a browser asking for the language the site is written in: the query alone says otherwise
        $request = Request::create('/?_locale=en');
        $request->headers->set('Accept-Language', 'fr');
        // LocaleListener has read the query and set the request's locale from it, which is what makes the value below anything but a string a visitor typed
        $request->setLocale('en');

        $response = $controller->home($request);

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame('/page_home_localized', $response->getTargetUrl());
    }

    // A language nobody picked and no browser asked for: the query is only ever read back through the locale LocaleListener accepted, so a url typed by hand moves nobody
    public function testAQueryTheListenerRefusedMovesNobody(): void
    {
        $controller = $this->createController(
            $this->createPageService(new Page()->setSlug('home')->setTitle('Accueil')->setIsPublished(true)),
            $this->createConfigService(),
            enabledLocales: ['fr', 'en'],
        );

        $request = Request::create('/?_locale=de');
        $request->headers->set('Accept-Language', 'fr');

        $this->assertSame(200, $controller->home($request)->getStatusCode());
    }

    // The redirect carries the query string along: a campaign's attribution would otherwise be lost on the way to the visitor's own language
    public function testTheLanguageRedirectKeepsTheQueryString(): void
    {
        // A router spelling out every parameter it is given, the shared stub only naming the page
        $router = $this->createStub(UrlGeneratorInterface::class);
        $router->method('generate')->willReturnCallback(
            static fn (string $name, array $parameters = []): string => '/' . $name . '?' . http_build_query($parameters)
        );

        $controller = $this->createController(
            $this->createPageService(forDisplayBySlug: ['contact' => new Page()->setSlug('contact')->setTitle('Contact')->setIsPublished(true)]),
            $this->createConfigService(),
            enabledLocales: ['fr', 'en'],
            router: $router,
        );

        $request = Request::create('/pages/contact?utm_source=newsletter&_locale=es');
        $request->headers->set('Accept-Language', 'en');
        $request->setLocale('en');

        $response = $controller->display('contact', $request);

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertStringContainsString('utm_source=newsletter', $response->getTargetUrl());
        // The page and the language stay what the controller decided, a query string of the same name never overwriting them
        $this->assertStringContainsString('page=contact', $response->getTargetUrl());
        $this->assertStringContainsString('_locale=en', $response->getTargetUrl());
        $this->assertStringNotContainsString('_locale=es', $response->getTargetUrl());
    }

    // A site may declare its languages without naming the one it is written in: "Vary" has to be told from the same list the redirect is, or a shared cache hands one visitor's language to everyone
    public function testABareUrlVariesWhenTheDefaultLanguageIsNotDeclared(): void
    {
        $controller = $this->createController(
            $this->createPageService(new Page()->setSlug('home')->setTitle('Accueil')->setIsPublished(true)),
            $this->createConfigService(),
            enabledLocales: ['en'],
        );

        $request = Request::create('/');
        $request->setLocale('fr');

        $this->assertSame(['Accept-Language'], $controller->home($request)->getVary());
    }

    // A collection item is served by its parent Page and nothing translates the item itself - CollectionItem carries no Translation rows. The controller hands over no group at all, the template declaring none for a detail view
    public function testACollectionDetailViewDeclaresNoLanguages(): void
    {
        $parent = new Page()->setTitle('Catalog')->setSlug('catalog')->setIsPublished(true);
        $parent->addBlock(new Block()->setKind('collection')->setData([
            'source' => 'app.collection.demo',
            'detailPage' => 'catalog-detail',
        ]));
        $detailPage = new Page()->setTitle('Detail template')->setSlug('catalog-detail')->setIsPublished(true);

        $collectionSourceRegistry = $this->createStub(CollectionSourceRegistry::class);
        $collectionSourceRegistry->method('detail')->willReturn(['title' => 'Item One']);

        $capturedPageParameters = null;
        $twig = $this->createStub(Environment::class);
        $twig->method('render')->willReturnCallback(
            function (string $view, array $parameters = []) use (&$capturedPageParameters): string {
                if ('@c975LSite/pages/page.html.twig' === $view) {
                    $capturedPageParameters = $parameters;
                }

                return $view;
            }
        );

        $controller = $this->createController(
            $this->createPageService(forDisplayBySlug: [
                'catalog' => $parent,
                'catalog-detail' => $detailPage,
            ]),
            $this->createConfigService(),
            collectionSourceRegistry: $collectionSourceRegistry,
            twig: $twig,
            enabledLocales: ['fr', 'en'],
        );

        $request = Request::create('/pages/catalog/item-1');
        $request->attributes->set('_locale', 'en');

        $controller->display('catalog/item-1', $request);

        $this->assertArrayNotHasKey('detailAlternates', $capturedPageParameters);
    }
}

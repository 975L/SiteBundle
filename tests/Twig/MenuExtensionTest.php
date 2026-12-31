<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Tests\Twig;

use c975L\ConfigBundle\Management\LinkableRouteRegistry;
use c975L\ConfigBundle\Service\LocalizedUrlGenerator;
use c975L\ConfigBundle\Service\SiteLocales;
use c975L\ConfigBundle\Twig\CopyrightExtension;
use c975L\SiteBundle\Entity\Menu;
use c975L\SiteBundle\Entity\Page;
use c975L\SiteBundle\Repository\MenuRepository;
use c975L\SiteBundle\Repository\PageRepository;
use c975L\SiteBundle\Service\DefaultPagesImporter;
use c975L\SiteBundle\Service\PageTranslator;
use c975L\SiteBundle\Twig\MenuExtension;
use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Repository\TranslationRepository;
use c975L\UiBundle\Service\BlockAnchorCollector;
use c975L\UiBundle\Service\ContentTranslator;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Adapter\TagAwareAdapter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

class MenuExtensionTest extends TestCase
{
    // Real tag-aware in-memory pool with storeSerialized true, so non round-trippable Blocks are caught
    private function createCache(): TagAwareCacheInterface
    {
        return new TagAwareAdapter(new ArrayAdapter());
    }

    // Builds a MenuRepository double whose findOneByLocation() answers $menu (null if not given)
    private function createMenuRepository(?Menu $menu = null): MenuRepository
    {
        $repository = $this->createStub(MenuRepository::class);
        $repository->method('findOneByLocation')->willReturn($menu);

        return $repository;
    }

    // Builds a PageRepository double whose find() answers $pagesById, keyed by (string) id
    private function createPageRepository(array $pagesById = []): PageRepository
    {
        // Each page given the id it is keyed on, the copyright link being told by it (see MenuExtension::isMenuLinkCopyright())
        foreach ($pagesById as $id => $page) {
            if (null === $page->getId()) {
                new \ReflectionProperty(Page::class, 'id')->setValue($page, (int) $id);
            }
        }

        $repository = $this->createStub(PageRepository::class);
        $repository->method('find')->willReturnCallback(
            static fn (mixed $id): ?Page => $pagesById[(string) $id] ?? null
        );
        $repository->method('findBy')->willReturnCallback(
            static fn (array $criteria): array => array_values(array_intersect_key($pagesById, array_flip(array_map(strval(...), $criteria['id'] ?? []))))
        );
        $repository->method('findByIdsWithBlocks')->willReturnCallback(
            static fn (array $ids): array => array_values(array_intersect_key($pagesById, array_flip(array_map(strval(...), $ids))))
        );
        $repository->method('findOneBy')->willReturnCallback(
            static fn (array $criteria): ?Page => array_find($pagesById, static fn (Page $page): bool => $page->getSlug() === ($criteria['slug'] ?? null))
        );

        return $repository;
    }

    // Hands back what the real registry does: entries normalized ('route'/'params'/'translation_domain' filled in) and label() reading them, the merging itself being covered by ConfigBundle's own test
    private function createRegistry(array $registeredRoutes): LinkableRouteRegistry
    {
        $entries = [];
        foreach ($registeredRoutes as $name => $entry) {
            $entries[$name] = $entry + ['route' => $name, 'params' => [], 'translation_domain' => false, 'locales' => null];
        }

        $registry = $this->createStub(LinkableRouteRegistry::class);
        $registry->method('has')->willReturnCallback(static fn (string $name): bool => isset($entries[$name]));
        $registry->method('get')->willReturnCallback(static fn (string $name): ?array => $entries[$name] ?? null);
        // Answers each entry with its raw label, the same way the translator double below answers each key with the key itself
        $registry->method('label')->willReturnCallback(static fn (string $name): string => $entries[$name]['label'] ?? '');
        $registry->method('cacheTags')->willReturnCallback(static fn (string $name): ?array => $entries[$name]['cacheTags'] ?? null);

        return $registry;
    }

    private function createRouter(): UrlGeneratorInterface
    {
        $router = $this->createStub(UrlGeneratorInterface::class);
        $router->method('generate')->willReturnCallback(
            static fn (string $name, array $params = []): string => '/' . $name . ([] === $params ? '' : '/' . implode('/', $params))
        );

        return $router;
    }

    // getLegalPageSlugsByModel() answers a single "france/copyright" => $copyrightSlug entry, or none at all when $copyrightSlug is null
    private function createDefaultPagesImporter(?string $copyrightSlug = null): DefaultPagesImporter
    {
        $importer = $this->createStub(DefaultPagesImporter::class);
        $importer->method('getLegalPageSlugsByModel')->willReturn(
            null === $copyrightSlug ? [] : ['france/copyright' => $copyrightSlug]
        );

        return $importer;
    }

    private function createCopyrightExtension(string $copyright = '© 2026'): CopyrightExtension
    {
        $extension = $this->createStub(CopyrightExtension::class);
        $extension->method('getCopyright')->willReturn($copyright);

        return $extension;
    }

    private function createExtension(
        LinkableRouteRegistry $registry,
        array $pagesById = [],
        ?MenuRepository $menuRepository = null,
        ?TagAwareCacheInterface $cache = null,
        ?DefaultPagesImporter $defaultPagesImporter = null,
        ?CopyrightExtension $copyrightExtension = null,
        ?UrlGeneratorInterface $router = null,
        ?RequestStack $requestStack = null,
        ?PageTranslator $pageTranslator = null,
    ): MenuExtension {
        // What the test hands over wins, the rest falls back to defaultCollaborators()
        $collaborators = array_filter([
            'menuRepository' => $menuRepository,
            'cache' => $cache,
            'defaultPagesImporter' => $defaultPagesImporter,
            'copyrightExtension' => $copyrightExtension,
            'router' => $router,
            'requestStack' => $requestStack,
            'pageTranslator' => $pageTranslator,
        ]) + $this->defaultCollaborators();

        return new MenuExtension(
            $collaborators['menuRepository'],
            $this->createPageRepository($pagesById),
            $registry,
            $collaborators['router'],
            $collaborators['cache'],
            $collaborators['defaultPagesImporter'],
            $collaborators['copyrightExtension'],
            new BlockAnchorCollector(),
            $collaborators['requestStack'],
            $collaborators['pageTranslator'],
            $this->createLocalizedUrlGenerator($collaborators['router'], $collaborators['requestStack']),
        );
    }

    // The real one rather than a double: what it does with a route, its parameters and the entry's languages is what half the assertions here are about (see ConfigBundle's LocalizedUrlGenerator)
    private function createLocalizedUrlGenerator(UrlGeneratorInterface $router, RequestStack $requestStack): LocalizedUrlGenerator
    {
        return new LocalizedUrlGenerator($router, new SiteLocales(['fr', 'en'], 'fr'), $requestStack);
    }

    // One stub per collaborator a test says nothing about.
    /** @return array<string, object> */
    private function defaultCollaborators(): array
    {
        return [
            'menuRepository' => $this->createMenuRepository(),
            'cache' => $this->createCache(),
            'defaultPagesImporter' => $this->createDefaultPagesImporter(),
            'copyrightExtension' => $this->createCopyrightExtension(),
            'router' => $this->createRouter(),
            'requestStack' => new RequestStack(),
            'pageTranslator' => $this->createPageTranslator(),
        ];
    }

    // Menu title from the target page in the read language, untranslated; defaults to both languages written
    /** @param array<int, string> $translatedLocales */
    private function createPageTranslator(?string $translated = null, array $translatedLocales = ['fr', 'en']): PageTranslator
    {
        $pageTranslator = $this->createStub(PageTranslator::class);
        $pageTranslator->method('getTitle')->willReturnCallback(
            static fn (Page $page): string => $translated ?? (string) $page->getTitle()
        );
        $pageTranslator->method('translatedLocales')->willReturn($translatedLocales);

        return $pageTranslator;
    }

    // The email-footer location has no dedicated navigation entity, only Blocks attached to its Menu row
    public function testGetMenuBlocksReturnsBlocksOfTheMatchingMenu(): void
    {
        $block = new Block()->setKind('menu_link')->setData(['target' => 'route:gone']);
        $menu = new Menu()->setLocation(Menu::LOCATION_EMAIL_FOOTER);
        $menu->addBlock($block);
        $extension = $this->createExtension($this->createRegistry([]), [], $this->createMenuRepository($menu));

        $blocks = $extension->getMenuBlocks(Menu::LOCATION_EMAIL_FOOTER);

        $this->assertCount(1, $blocks);
        // Not assertSame(): the cached-and-reconstructed Block is a fresh object after the pool's (de)serialization round-trip, equal in value but no longer the same instance
        $this->assertEquals($block, $blocks->first());
    }

    // Same as above for email-header - its own Menu row, independent from email-footer's
    public function testGetMenuBlocksReturnsBlocksOfTheMatchingMenuForEmailHeader(): void
    {
        $block = new Block()->setKind('menu_link')->setData(['target' => 'route:gone']);
        $menu = new Menu()->setLocation(Menu::LOCATION_EMAIL_HEADER);
        $menu->addBlock($block);
        $extension = $this->createExtension($this->createRegistry([]), [], $this->createMenuRepository($menu));

        $blocks = $extension->getMenuBlocks(Menu::LOCATION_EMAIL_HEADER);

        $this->assertCount(1, $blocks);
        $this->assertEquals($block, $blocks->first());
    }

    // A fresh MenuExtension instance (simulating a new request) sharing the same cache pool must not hit the repository again - the whole point of caching across requests
    public function testGetMenuBlocksSurvivesAcrossInstancesSharingTheSameCachePool(): void
    {
        $block = new Block()->setKind('menu_link')->setData(['target' => 'route:gone']);
        $menu = new Menu()->setLocation(Menu::LOCATION_NAVBAR);
        $menu->addBlock($block);

        $menuRepository = $this->createMock(MenuRepository::class);
        $menuRepository->expects($this->once())->method('findOneByLocation')->willReturn($menu);

        $cache = $this->createCache();
        $firstRequest = $this->createExtension($this->createRegistry([]), [], $menuRepository, $cache);
        $this->assertCount(1, $firstRequest->getMenuBlocks(Menu::LOCATION_NAVBAR));

        $secondRequest = $this->createExtension($this->createRegistry([]), [], $menuRepository, $cache);
        $this->assertCount(1, $secondRequest->getMenuBlocks(Menu::LOCATION_NAVBAR));
    }

    // No Menu row yet for that location: an empty collection is returned instead of erroring out
    public function testGetMenuBlocksReturnsEmptyCollectionWhenMenuDoesNotExist(): void
    {
        $extension = $this->createExtension($this->createRegistry([]), [], $this->createMenuRepository(null));

        $this->assertCount(0, $extension->getMenuBlocks(Menu::LOCATION_EMAIL_FOOTER));
    }

    // Navbar.html.twig calls menu_blocks('navbar') twice in the same render (an "is not empty" guard, then the actual render) - only the first call should hit the repository
    public function testGetMenuBlocksMemoizesPerLocation(): void
    {
        $block = new Block();
        $menu = new Menu()->setLocation(Menu::LOCATION_NAVBAR);
        $menu->addBlock($block);

        $menuRepository = $this->createMock(MenuRepository::class);
        $menuRepository->expects($this->once())->method('findOneByLocation')->with(Menu::LOCATION_NAVBAR)->willReturn($menu);

        $extension = new MenuExtension(
            $menuRepository,
            $this->createPageRepository(),
            $this->createRegistry([]),
            $this->createRouter(),
            $this->createCache(),
            $this->createDefaultPagesImporter(),
            $this->createCopyrightExtension(),
            new BlockAnchorCollector(),
            new RequestStack(),
            $this->createPageTranslator(),
            $this->createLocalizedUrlGenerator($this->createRouter(), new RequestStack()),
        );

        $first = $extension->getMenuBlocks(Menu::LOCATION_NAVBAR);
        $second = $extension->getMenuBlocks(Menu::LOCATION_NAVBAR);

        $this->assertSame($first, $second);
    }

    // The blocks and the style are cached under two keys of their own, so a request finding both cold read the same menu twice - and that query joins the menu's blocks and their medias
    public function testTheMenuIsReadOnceForItsBlocksAndItsStyleAlike(): void
    {
        $menu = new Menu()->setLocation(Menu::LOCATION_FOOTER)->setStyle(Menu::STYLE_INLINE);
        $menu->addBlock(new Block());

        $menuRepository = $this->createMock(MenuRepository::class);
        $menuRepository->expects($this->once())->method('findOneByLocation')->with(Menu::LOCATION_FOOTER)->willReturn($menu);

        $extension = $this->createExtension($this->createRegistry([]), [], $menuRepository);

        $this->assertCount(1, $extension->getMenuBlocks(Menu::LOCATION_FOOTER));
        $this->assertSame(Menu::STYLE_INLINE, $extension->getMenuStyle(Menu::LOCATION_FOOTER));
    }

    // --- getMenuStyle ---------------------------------------------------------------------------------------

    // The layout an admin picked on the menu edit screen, which Footer.html.twig turns into its own class
    public function testGetMenuStyleReturnsTheStyleOfTheMatchingMenu(): void
    {
        $menu = new Menu()->setLocation(Menu::LOCATION_FOOTER)->setStyle(Menu::STYLE_INLINE);
        $extension = $this->createExtension($this->createRegistry([]), [], $this->createMenuRepository($menu));

        $this->assertSame(Menu::STYLE_INLINE, $extension->getMenuStyle(Menu::LOCATION_FOOTER));
    }

    // Left on the theme's own choice, or no Menu row at all for that location: an empty string, which the template reads as "add no class and let the --footer-items-* tokens decide"
    public function testGetMenuStyleReturnsAnEmptyStringWhenNoStyleIsPicked(): void
    {
        $menu = new Menu()->setLocation(Menu::LOCATION_FOOTER);
        $extension = $this->createExtension($this->createRegistry([]), [], $this->createMenuRepository($menu));

        $this->assertSame('', $extension->getMenuStyle(Menu::LOCATION_FOOTER));
        $this->assertSame('', $this->createExtension($this->createRegistry([]), [], $this->createMenuRepository(null))->getMenuStyle(Menu::LOCATION_FOOTER));
    }

    // Cached across requests like the blocks are - a fresh instance sharing the pool must not query again
    public function testGetMenuStyleSurvivesAcrossInstancesSharingTheSameCachePool(): void
    {
        $menu = new Menu()->setLocation(Menu::LOCATION_FOOTER)->setStyle(Menu::STYLE_BLOCK);

        $menuRepository = $this->createMock(MenuRepository::class);
        $menuRepository->expects($this->once())->method('findOneByLocation')->willReturn($menu);

        $cache = $this->createCache();
        $this->assertSame(Menu::STYLE_BLOCK, $this->createExtension($this->createRegistry([]), [], $menuRepository, $cache)->getMenuStyle(Menu::LOCATION_FOOTER));
        $this->assertSame(Menu::STYLE_BLOCK, $this->createExtension($this->createRegistry([]), [], $menuRepository, $cache)->getMenuStyle(Menu::LOCATION_FOOTER));
    }

    // getMenuBlocks() preloads targets in one findBy() (anchored ones by findByIdsWithBlocks()), avoiding per-link find()
    public function testGetMenuBlocksPreloadsAllMenuLinkTargetPagesInOneBatchQuery(): void
    {
        $pageA = new Page()->setTitle('About')->setSlug('about')->setIsPublished(true);
        new \ReflectionProperty(Page::class, 'id')->setValue($pageA, 42);
        $pageB = new Page()->setTitle('Contact')->setSlug('contact')->setIsPublished(true);
        new \ReflectionProperty(Page::class, 'id')->setValue($pageB, 43);

        $menu = new Menu()->setLocation(Menu::LOCATION_NAVBAR);
        $menu->addBlock(new Block()->setKind('menu_link')->setData(['target' => 'page:42']));
        $menu->addBlock(new Block()->setKind('menu_link')->setData(['target' => 'page:43#services-7']));

        $pageRepository = $this->createMock(PageRepository::class);
        $pageRepository->expects($this->once())
            ->method('findBy')
            ->with(['id' => ['42']])
            ->willReturn([$pageA]);
        $pageRepository->expects($this->once())
            ->method('findByIdsWithBlocks')
            ->with(['43'])
            ->willReturn([$pageB]);
        $pageRepository->expects($this->never())->method('find');

        $extension = new MenuExtension(
            $this->createMenuRepository($menu),
            $pageRepository,
            $this->createRegistry([]),
            $this->createRouter(),
            $this->createCache(),
            $this->createDefaultPagesImporter(),
            $this->createCopyrightExtension(),
            new BlockAnchorCollector(),
            new RequestStack(),
            $this->createPageTranslator(),
            $this->createLocalizedUrlGenerator($this->createRouter(), new RequestStack()),
        );

        $extension->getMenuBlocks(Menu::LOCATION_NAVBAR);

        $this->assertSame('/page_display/about', $extension->getMenuLinkUrl('page:42'));
        $this->assertSame('/page_display/contact#services-7', $extension->getMenuLinkUrl('page:43#services-7'));
        $this->assertSame('About', $extension->getMenuLinkLabel('page:42'));
        $this->assertSame('Contact', $extension->getMenuLinkLabel('page:43#services-7'));
    }

    // A footer's links can sit one level down, inside a "menu_group" - one left out of the batch would fall back to an individual find() at render time, which is exactly what the batch exists to avoid
    public function testGetMenuBlocksPreloadsTheTargetPagesOfTheLinksHeldInAGroup(): void
    {
        $page = new Page()->setTitle('Contact')->setSlug('contact')->setIsPublished(true);
        new \ReflectionProperty(Page::class, 'id')->setValue($page, 44);

        $group = new Block()->setKind('menu_group');
        $group->addSlot(new Block()->setKind('menu_link')->setData(['target' => 'page:44']));

        $menu = new Menu()->setLocation(Menu::LOCATION_FOOTER);
        $menu->addBlock($group);

        $pageRepository = $this->createMock(PageRepository::class);
        $pageRepository->expects($this->once())
            ->method('findBy')
            ->with(['id' => ['44']])
            ->willReturn([$page]);
        $pageRepository->expects($this->never())->method('find');

        $extension = new MenuExtension(
            $this->createMenuRepository($menu),
            $pageRepository,
            $this->createRegistry([]),
            $this->createRouter(),
            $this->createCache(),
            $this->createDefaultPagesImporter(),
            $this->createCopyrightExtension(),
            new BlockAnchorCollector(),
            new RequestStack(),
            $this->createPageTranslator(),
            $this->createLocalizedUrlGenerator($this->createRouter(), new RequestStack()),
        );

        $extension->getMenuBlocks(Menu::LOCATION_FOOTER);

        $this->assertSame('/page_display/contact', $extension->getMenuLinkUrl('page:44'));
        $this->assertSame('Contact', $extension->getMenuLinkLabel('page:44'));
    }

    // Ids with no row are cached as null, else each resolution would find() again
    public function testGetMenuBlocksCachesAMissingPreloadedPageAsNull(): void
    {
        $menu = new Menu()->setLocation(Menu::LOCATION_NAVBAR);
        $menu->addBlock(new Block()->setKind('menu_link')->setData(['target' => 'page:99']));

        $pageRepository = $this->createMock(PageRepository::class);
        $pageRepository->expects($this->once())->method('findBy')->willReturn([]);
        $pageRepository->expects($this->never())->method('find');

        $extension = new MenuExtension(
            $this->createMenuRepository($menu),
            $pageRepository,
            $this->createRegistry([]),
            $this->createRouter(),
            $this->createCache(),
            $this->createDefaultPagesImporter(),
            $this->createCopyrightExtension(),
            new BlockAnchorCollector(),
            new RequestStack(),
            $this->createPageTranslator(),
            $this->createLocalizedUrlGenerator($this->createRouter(), new RequestStack()),
        );

        $extension->getMenuBlocks(Menu::LOCATION_NAVBAR);

        $this->assertSame('', $extension->getMenuLinkUrl('page:99'));
        $this->assertSame('', $extension->getMenuLinkLabel('page:99'));
    }

    // A "page:ID" target resolves via the page_display route, using the page's slug
    public function testGetMenuLinkUrlResolvesPageDisplayRouteForPageTargets(): void
    {
        $page = new Page()->setTitle('About')->setSlug('about')->setIsPublished(true);
        $extension = $this->createExtension($this->createRegistry([]), ['42' => $page]);

        $this->assertSame('/page_display/about', $extension->getMenuLinkUrl('page:42'));
    }

    // A "page:ID" target whose page is unpublished or deleted no longer resolves - the block template skips rendering it, same as the removed MenuExtension::getMenuItems() live filtering did
    public function testGetMenuLinkUrlReturnsEmptyStringForUnpublishedPageTarget(): void
    {
        $page = new Page()->setTitle('Draft')->setSlug('draft')->setIsPublished(false);
        $extension = $this->createExtension($this->createRegistry([]), ['42' => $page]);

        $this->assertSame('', $extension->getMenuLinkUrl('page:42'));
    }

    // Only a page target can lead to a page kept for members; the link is then hidden from a guest by its marker class (see MenuLink.html.twig)
    public function testIsMenuLinkMembersOnlyTellsAPageKeptForMembers(): void
    {
        $kept = new Page()->setTitle('Espace membres')->setSlug('espace-membres')->setIsPublished(true)->setIsMembersOnly(true);
        $open = new Page()->setTitle('About')->setSlug('about')->setIsPublished(true);
        $extension = $this->createExtension($this->createRegistry([]), ['42' => $kept, '43' => $open]);

        $this->assertTrue($extension->isMenuLinkMembersOnly('page:42'));
        $this->assertFalse($extension->isMenuLinkMembersOnly('page:43'));
        $this->assertFalse($extension->isMenuLinkMembersOnly('route:app_login'));
        $this->assertFalse($extension->isMenuLinkMembersOnly(null));
    }

    // A "route:NAME" target resolves via the router directly, using its route name
    public function testGetMenuLinkUrlResolvesDirectRouteForRouteTargets(): void
    {
        $registry = $this->createRegistry(['some_bundle_route' => ['label' => 'label.contact', 'translation_domain' => 'some_bundle']]);
        $extension = $this->createExtension($registry);

        $this->assertSame('/some_bundle_route', $extension->getMenuLinkUrl('route:some_bundle_route'));
    }

    // A target standing for one row of a bundle's own data (a gallery category) is keyed on that row, not on a route name: the entry names the route to generate and the parameters to fill it with
    public function testGetMenuLinkUrlGeneratesTheDeclaredRouteAndParametersForARowTarget(): void
    {
        $registry = $this->createRegistry(['gallery_category.12' => [
            'label' => 'Paysages',
            'translation_domain' => false,
            'route' => 'gallery_category',
            'params' => ['category' => 'paysages'],
        ]]);
        $extension = $this->createExtension($registry);

        $this->assertSame('/gallery_category/paysages', $extension->getMenuLinkUrl('route:gallery_category.12'));
        $this->assertSame('Paysages', $extension->getMenuLinkLabel('route:gallery_category.12'));
    }

    // A "route:NAME" target whose route disappeared from the registry (contributing bundle removed) no longer resolves
    public function testGetMenuLinkUrlReturnsEmptyStringForUnregisteredRouteTarget(): void
    {
        $extension = $this->createExtension($this->createRegistry([]));

        $this->assertSame('', $extension->getMenuLinkUrl('route:gone'));
    }

    // A still-registered entry whose route was renamed, or whose parameters no longer fit its placeholders, drops the item rather than 500-ing every page through the navbar
    public function testGetMenuLinkUrlReturnsEmptyStringWhenTheRouterCannotGenerateTheEntry(): void
    {
        $router = $this->createStub(UrlGeneratorInterface::class);
        $router->method('generate')->willThrowException(new RouteNotFoundException());
        $registry = $this->createRegistry(['gallery_category.12' => [
            'label' => 'Paysages',
            'route' => 'gallery_category_renamed',
            'params' => ['category' => 'paysages'],
        ]]);
        $extension = $this->createExtension($registry, router: $router);

        $this->assertSame('', $extension->getMenuLinkUrl('route:gallery_category.12'));
    }

    // A "page:ID#anchor-blockId" target (see MenuLinkType's anchor choices, UiBundle's BlockAnchorSlugger) resolves the page normally and appends the fragment as-is
    public function testGetMenuLinkUrlAppendsFragmentForPageTargetWithAnchor(): void
    {
        $page = new Page()->setTitle('Contact')->setSlug('contact')->setIsPublished(true);
        $extension = $this->createExtension($this->createRegistry([]), ['42' => $page]);

        $this->assertSame('/page_display/contact#services-7', $extension->getMenuLinkUrl('page:42#services-7'));
    }

    // The home page's only canonical url is the site root - PageController 301s "/pages/home" there, so a menu link going through page_display would cost a redirect hop on every click
    public function testGetMenuLinkUrlResolvesTheHomePageToTheSiteRoot(): void
    {
        $page = new Page()->setTitle('Home')->setSlug('home')->setIsPublished(true);
        $extension = $this->createExtension($this->createRegistry([]), ['42' => $page]);

        $this->assertSame('/page_home', $extension->getMenuLinkUrl('page:42'));
        $this->assertSame('/page_home#services-7', $extension->getMenuLinkUrl('page:42#services-7'));
    }

    // A "page:ID" target's label is the page's own title
    public function testGetMenuLinkLabelReturnsPageTitle(): void
    {
        $page = new Page()->setTitle('Contact us')->setSlug('contact');
        $extension = $this->createExtension($this->createRegistry([]), ['42' => $page]);

        $this->assertSame('Contact us', $extension->getMenuLinkLabel('page:42'));
    }

    // A "route:NAME" target's label is translated using the label/domain declared by the contributing provider
    public function testGetMenuLinkLabelTranslatesRegisteredRouteLabel(): void
    {
        $registry = $this->createRegistry(['some_bundle_route' => ['label' => 'label.contact', 'translation_domain' => 'some_bundle']]);
        $extension = $this->createExtension($registry);

        $this->assertSame('label.contact', $extension->getMenuLinkLabel('route:some_bundle_route'));
    }

    // A "route:NAME" target whose route disappeared from the registry yields an empty label
    public function testGetMenuLinkLabelReturnsEmptyStringForUnregisteredRouteTarget(): void
    {
        $extension = $this->createExtension($this->createRegistry([]));

        $this->assertSame('', $extension->getMenuLinkLabel('route:gone'));
    }

    // Anchored targets take the section's label, not the page title, so links differ
    public function testGetMenuLinkLabelReturnsTheSectionsOwnTitleForTargetWithAnchor(): void
    {
        $block = new Block();
        new \ReflectionProperty(Block::class, 'id')->setValue($block, 7);
        $block->setData(['anchor' => 'services', 'title' => 'Our services']);

        $page = new Page()->setTitle('Home')->setSlug('home');
        $page->addBlock($block);
        $extension = $this->createExtension($this->createRegistry([]), ['42' => $page]);

        $this->assertSame('Our services', $extension->getMenuLinkLabel('page:42#services-7'));
    }

    // No title set on the block (e.g. a kind whose "title" isn't a TrixEditorType) falls back to the raw anchor, same fallback as MenuLinkType's own picker choices
    public function testGetMenuLinkLabelFallsBackToTheAnchorWhenBlockHasNoTitle(): void
    {
        $block = new Block();
        new \ReflectionProperty(Block::class, 'id')->setValue($block, 7);
        $block->setData(['anchor' => 'contact']);

        $page = new Page()->setTitle('Home')->setSlug('home');
        $page->addBlock($block);
        $extension = $this->createExtension($this->createRegistry([]), ['42' => $page]);

        $this->assertSame('contact', $extension->getMenuLinkLabel('page:42#contact-7'));
    }

    // Nested sections with "slug" ids resolve via the picker's collector, so offered links are labelled
    public function testGetMenuLinkLabelResolvesASectionNestedInAContainer(): void
    {
        $section = new Block()->setKind('text_section')->setData(['slug' => 'le-manifeste', 'title' => 'Le manifeste']);
        new \ReflectionProperty(Block::class, 'id')->setValue($section, 16);
        $container = new Block()->setKind('flex_columns');
        new \ReflectionProperty(Block::class, 'id')->setValue($container, 58);
        $container->addSlot($section);

        $page = new Page()->setTitle('Home')->setSlug('home');
        $page->addBlock($container);
        $extension = $this->createExtension($this->createRegistry([]), ['42' => $page]);

        $this->assertSame('Le manifeste', $extension->getMenuLinkLabel('page:42#le-manifeste'));
    }

    // The section's block was since removed/moved off the page - falls back to the page's own title rather than an empty/broken label
    public function testGetMenuLinkLabelFallsBackToPageTitleWhenAnchoredBlockNoLongerExists(): void
    {
        $page = new Page()->setTitle('Home')->setSlug('home');
        $extension = $this->createExtension($this->createRegistry([]), ['42' => $page]);

        $this->assertSame('Home', $extension->getMenuLinkLabel('page:42#services-7'));
    }

    // The matched block still exists but had both its title and anchor cleared since the menu_link was saved - must fall back to the page's own title, not render an empty label
    public function testGetMenuLinkLabelFallsBackToPageTitleWhenAnchoredBlockHasNoTitleOrAnchor(): void
    {
        $block = new Block();
        new \ReflectionProperty(Block::class, 'id')->setValue($block, 7);
        $block->setData([]);

        $page = new Page()->setTitle('Home')->setSlug('home');
        $page->addBlock($block);
        $extension = $this->createExtension($this->createRegistry([]), ['42' => $page]);

        $this->assertSame('Home', $extension->getMenuLinkLabel('page:42#services-7'));
    }

    // A "page:ID" target whose page is the site's own "Copyright" page (see DefaultPagesImporter's "france/copyright" model) shows the live computed copyright instead of the page's own title
    public function testGetMenuLinkLabelReturnsComputedCopyrightForTheCopyrightPage(): void
    {
        $page = new Page()->setTitle('Copyright')->setSlug('copyright');
        $extension = $this->createExtension(
            $this->createRegistry([]),
            ['42' => $page],
            defaultPagesImporter: $this->createDefaultPagesImporter('copyright'),
            copyrightExtension: $this->createCopyrightExtension('© 2020 - 2026'),
        );

        $this->assertSame('© 2020 - 2026', $extension->getMenuLinkLabel('page:42'));
    }

    // Only the site's own Copyright page doubles as the notice: another legal page keeps its own title
    public function testGetMenuLinkLabelReturnsPageTitleForAnotherLegalPage(): void
    {
        $page = new Page()->setTitle('Legal notice')->setSlug('legal-notice');
        $extension = $this->createExtension(
            $this->createRegistry([]),
            ['42' => $page],
            defaultPagesImporter: $this->createDefaultPagesImporter('copyright'),
        );

        $this->assertSame('Legal notice', $extension->getMenuLinkLabel('page:42'));
    }

    // An anchored target on the Copyright page still labels that specific section, not the computed copyright - only the page's own "whole page" link doubles as the copyright notice
    public function testGetMenuLinkLabelReturnsSectionTitleOnAnchoredCopyrightPageTarget(): void
    {
        $block = new Block();
        new \ReflectionProperty(Block::class, 'id')->setValue($block, 7);
        $block->setData(['anchor' => 'notice', 'title' => 'Notice']);

        $page = new Page()->setTitle('Copyright')->setSlug('copyright');
        $page->addBlock($block);
        $extension = $this->createExtension(
            $this->createRegistry([]),
            ['42' => $page],
            defaultPagesImporter: $this->createDefaultPagesImporter('copyright'),
        );

        $this->assertSame('Notice', $extension->getMenuLinkLabel('page:42#notice-7'));
    }

    // menu_link_is_copyright() (see Footer.html.twig's "hasCopyrightLink") mirrors getMenuLinkLabel()'s own copyright detection
    public function testIsMenuLinkCopyrightReturnsTrueForTheCopyrightPageTarget(): void
    {
        $page = new Page()->setTitle('Copyright')->setSlug('copyright');
        $extension = $this->createExtension(
            $this->createRegistry([]),
            ['42' => $page],
            defaultPagesImporter: $this->createDefaultPagesImporter('copyright'),
        );

        $this->assertTrue($extension->isMenuLinkCopyright('page:42'));
    }

    public function testIsMenuLinkCopyrightReturnsFalseForANonCopyrightPageTarget(): void
    {
        $page = new Page()->setTitle('About')->setSlug('about');
        $extension = $this->createExtension(
            $this->createRegistry([]),
            ['42' => $page],
            defaultPagesImporter: $this->createDefaultPagesImporter('copyright'),
        );

        $this->assertFalse($extension->isMenuLinkCopyright('page:42'));
    }

    public function testIsMenuLinkCopyrightReturnsFalseForARouteTarget(): void
    {
        $extension = $this->createExtension($this->createRegistry(['some_bundle_route' => ['label' => 'label.contact', 'translation_domain' => 'some_bundle']]));

        $this->assertFalse($extension->isMenuLinkCopyright('route:some_bundle_route'));
    }

    // A page read in another language shows a menu written in that language's urls: generating the writing language's ones would send the visitor back into it at the first click
    public function testGetMenuLinkUrlKeepsTheLanguageThePageIsReadIn(): void
    {
        $page = new Page()->setTitle('Nos ateliers')->setSlug('ateliers')->setIsPublished(true);

        $request = new Request();
        $request->attributes->set('_locale', 'en');
        $requestStack = new RequestStack([$request]);

        $extension = $this->createExtension($this->createRegistry([]), ['42' => $page], requestStack: $requestStack);

        $this->assertSame('/page_display_localized/en/ateliers', $extension->getMenuLinkUrl('page:42'));
    }

    // The writing language keeps the bare urls, the ones the sitemap declares: nothing changes for a site reading in it
    public function testGetMenuLinkUrlKeepsTheBareUrlInTheWritingLanguage(): void
    {
        $page = new Page()->setTitle('Nos ateliers')->setSlug('ateliers')->setIsPublished(true);

        $request = new Request();
        $request->attributes->set('_locale', 'fr');
        $requestStack = new RequestStack([$request]);

        $extension = $this->createExtension($this->createRegistry([]), ['42' => $page], requestStack: $requestStack);

        $this->assertSame('/page_display/ateliers', $extension->getMenuLinkUrl('page:42'));
    }

    // Untranslated pages keep the writing url in localised menus, as the localised one is a 404
    public function testGetMenuLinkUrlKeepsTheBareUrlForAPageThatLanguageWasNotWrittenIn(): void
    {
        $page = new Page()->setTitle('Contact')->setSlug('contact')->setIsPublished(true);

        $request = new Request();
        $request->attributes->set('_locale', 'en');
        $requestStack = new RequestStack([$request]);

        $extension = $this->createExtension(
            $this->createRegistry([]),
            ['42' => $page],
            requestStack: $requestStack,
            pageTranslator: $this->createPageTranslator(translatedLocales: ['fr']),
        );

        $this->assertSame('/page_display/contact', $extension->getMenuLinkUrl('page:42'));
    }

    // A route another bundle declares twice is written in the language being read - the shop index answering in every language the site declares
    public function testGetMenuLinkUrlKeepsTheLanguageForARouteAnsweringInIt(): void
    {
        $request = new Request();
        $request->attributes->set('_locale', 'en');

        $extension = $this->createExtension(
            $this->createRegistry(['shop_index' => ['label' => 'label.shop', 'translation_domain' => 'shop', 'locales' => ['fr', 'en']]]),
            requestStack: new RequestStack([$request]),
        );

        $this->assertSame('/shop_index_localized/en', $extension->getMenuLinkUrl('route:shop_index'));
    }

    // Untranslated rows of other bundles' data keep the bare url, since the localised route would 404
    public function testGetMenuLinkUrlKeepsTheBareUrlForARouteThatLanguageAnswersNothingIn(): void
    {
        $request = new Request();
        $request->attributes->set('_locale', 'en');

        $extension = $this->createExtension(
            $this->createRegistry(['shop_category.12' => [
                'label' => 'Salon',
                'translation_domain' => false,
                'route' => 'category_display',
                'params' => ['slug' => 'salon'],
                'locales' => ['fr'],
            ]]),
            requestStack: new RequestStack([$request]),
        );

        $this->assertSame('/category_display/salon', $extension->getMenuLinkUrl('route:shop_category.12'));
    }

    // An item deriving its label from the page it points at reads that page's title in the language being read, not the raw column
    public function testGetMenuLinkLabelReadsTheTranslatedPageTitle(): void
    {
        $page = new Page()->setTitle('Nos ateliers')->setSlug('ateliers')->setIsPublished(true);
        $extension = $this->createExtension(
            $this->createRegistry([]),
            ['42' => $page],
            pageTranslator: $this->createPageTranslator('Our workshops'),
        );

        $this->assertSame('Our workshops', $extension->getMenuLinkLabel('page:42'));
    }

    // The titles of every page a menu points at are read in one query, not one per link
    public function testMenuLabelsReadTheirTranslatedTitlesInOneQuery(): void
    {
        $menu = new Menu()->setLocation(Menu::LOCATION_NAVBAR);
        $menu->addBlock(new Block()->setKind('menu_link')->setData(['target' => 'page:42']));
        $menu->addBlock(new Block()->setKind('menu_link')->setData(['target' => 'page:43']));

        $request = new Request();
        $request->setLocale('en');
        $siteLocales = new SiteLocales(['fr', 'en'], 'fr');

        $translationRepository = $this->createMock(TranslationRepository::class);
        $translationRepository->expects($this->once())
            ->method('findValues')
            ->with(PageTranslator::OWNER, [42, 43], 'en')
            ->willReturn([42 => ['title' => 'Our workshops'], 43 => ['title' => 'Our prices']]);
        $contentTranslator = new ContentTranslator(
            $translationRepository,
            $this->createStub(EntityManagerInterface::class),
            new RequestStack([$request]),
            $siteLocales,
        );

        $extension = $this->createExtension(
            $this->createRegistry([]),
            [
                '42' => new Page()->setTitle('Nos ateliers')->setSlug('ateliers')->setIsPublished(true),
                '43' => new Page()->setTitle('Nos tarifs')->setSlug('tarifs')->setIsPublished(true),
            ],
            $this->createMenuRepository($menu),
            pageTranslator: new PageTranslator($contentTranslator, $siteLocales, $this->createCache()),
        );
        $extension->getMenuBlocks(Menu::LOCATION_NAVBAR);

        $this->assertSame('Our workshops', $extension->getMenuLinkLabel('page:42'));
        $this->assertSame('Our prices', $extension->getMenuLinkLabel('page:43'));
    }

    // A kernel serving several requests: the second one announces its titles again, the translator having forgotten the first's
    public function testResetMakesTheNextRequestReadItsMenuAgain(): void
    {
        $menu = new Menu()->setLocation(Menu::LOCATION_NAVBAR);
        $menu->addBlock(new Block()->setKind('menu_link')->setData(['target' => 'page:42']));
        $pageTranslator = $this->createMock(PageTranslator::class);
        $pageTranslator->expects($this->exactly(2))->method('defer');
        $pageTranslator->method('getTitle')->willReturn('Our workshops');

        $extension = $this->createExtension(
            $this->createRegistry([]),
            ['42' => new Page()->setTitle('Nos ateliers')->setSlug('ateliers')->setIsPublished(true)],
            $this->createMenuRepository($menu),
            pageTranslator: $pageTranslator,
        );
        foreach (range(1, 2) as $ignored) {
            $extension->getMenuBlocks(Menu::LOCATION_NAVBAR);
            $extension->getMenuLinkLabel('page:42');
            $extension->reset();
        }
    }

    // A menu served from the cache reads no page: the batch waits for the first link actually resolved
    public function testGetMenuBlocksAloneReadsNoPage(): void
    {
        $menu = new Menu()->setLocation(Menu::LOCATION_NAVBAR);
        $menu->addBlock(new Block()->setKind('menu_link')->setData(['target' => 'page:42']));

        $pageRepository = $this->createMock(PageRepository::class);
        $pageRepository->expects($this->never())->method('findBy');
        $pageRepository->expects($this->never())->method('find');

        new MenuExtension(
            $this->createMenuRepository($menu),
            $pageRepository,
            $this->createRegistry([]),
            $this->createRouter(),
            $this->createCache(),
            $this->createDefaultPagesImporter(),
            $this->createCopyrightExtension(),
            new BlockAnchorCollector(),
            new RequestStack(),
            $this->createPageTranslator(),
            $this->createLocalizedUrlGenerator($this->createRouter(), new RequestStack()),
        )->getMenuBlocks(Menu::LOCATION_NAVBAR);
    }

    // The footer asks this of every link on every page - an anchored target is told apart without reading any page
    public function testIsMenuLinkCopyrightReadsNoPageForAnAnchoredTarget(): void
    {
        $pageRepository = $this->createMock(PageRepository::class);
        $pageRepository->expects($this->never())->method('find');
        $pageRepository->expects($this->never())->method('findOneBy');

        $extension = new MenuExtension(
            $this->createMenuRepository(),
            $pageRepository,
            $this->createRegistry([]),
            $this->createRouter(),
            $this->createCache(),
            $this->createDefaultPagesImporter('copyright'),
            $this->createCopyrightExtension(),
            new BlockAnchorCollector(),
            new RequestStack(),
            $this->createPageTranslator(),
            $this->createLocalizedUrlGenerator($this->createRouter(), new RequestStack()),
        );

        $this->assertFalse($extension->isMenuLinkCopyright('page:42#notice-7'));
    }

    // A page link goes stale with any block saved (a section label) or any page saved or translated (its slug, publication, title)
    public function testAPageLinkIsCachedUnderTheMenusAndPageLanguagesTags(): void
    {
        $extension = $this->createExtension($this->createRegistry([]), ['42' => new Page()->setSlug('about')]);

        $this->assertSame(['menus_all', PageTranslator::LOCALES_CACHE_TAG], $extension->getMenuLinkCacheTags('page:42', null));
    }

    // The computed notice holds the year, so a copyright link without a label of its own is rendered live - one given its own label is cached like any other
    public function testALinkLeftToTheCopyrightNoticeIsRenderedLive(): void
    {
        $extension = $this->createExtension(
            $this->createRegistry([]),
            ['42' => new Page()->setSlug('copyright')],
            defaultPagesImporter: $this->createDefaultPagesImporter('copyright'),
        );

        $this->assertNull($extension->getMenuLinkCacheTags('page:42', null));
        $this->assertNotNull($extension->getMenuLinkCacheTags('page:42', 'Mentions'));
    }

    // A route standing for a database row is cached under the tags its provider declares, emptied with the row - live when it declares none
    public function testARouteStandingForARowIsCachedUnderItsProvidersTags(): void
    {
        $extension = $this->createExtension($this->createRegistry([
            'shop' => ['label' => 'Boutique'],
            'gallery_category' => ['label' => 'Paysages', 'params' => ['slug' => 'paysages'], 'cacheTags' => ['gallery_galleries']],
            'legacy_row' => ['label' => 'Ancien', 'params' => ['slug' => 'ancien']],
        ]));

        $this->assertSame(['menus_all'], $extension->getMenuLinkCacheTags('route:shop', null));
        $this->assertSame(['menus_all', 'gallery_galleries'], $extension->getMenuLinkCacheTags('route:gallery_category', null));
        $this->assertNull($extension->getMenuLinkCacheTags('route:legacy_row', null));
    }

    // Writing-language urls rendered for another browser language must not be cached for "/{_locale}/" pages
    public function testAMenuLinkIsRenderedLiveWhenTheLanguageIsNotTheRoutes(): void
    {
        $browser = new Request();
        $browser->setLocale('en');
        $prefixed = new Request();
        $prefixed->setLocale('en');
        $prefixed->attributes->set('_locale', 'en');
        $writing = new Request();
        $writing->setLocale('fr');

        $tagsFor = fn (Request $request): ?array => $this->createExtension($this->createRegistry(['shop' => ['label' => 'Boutique']]), requestStack: new RequestStack([$request]))
            ->getMenuLinkCacheTags('route:shop', null);

        $this->assertNull($tagsFor($browser));
        $this->assertSame(['menus_all'], $tagsFor($prefixed));
        $this->assertSame(['menus_all'], $tagsFor($writing));
    }

    // An e-mail has no visitor: a group's links come out of it, and the guests, members and members-only-page links are left out at both levels
    public function testEmailMenuBlocksFlattenGroupsAndDropWhatAVisitorWouldDecide(): void
    {
        $open = new Page()->setTitle('Contact')->setSlug('contact')->setIsPublished(true);
        $kept = new Page()->setTitle('Club')->setSlug('club')->setIsPublished(true)->setIsMembersOnly(true);

        $link = new Block()->setKind('menu_link')->setData(['target' => 'page:1']);
        $guests = new Block()->setKind('menu_link')->setData(['target' => 'page:1', 'visibility' => 'guests']);
        $toKept = new Block()->setKind('menu_link')->setData(['target' => 'page:2']);
        $inGroup = new Block()->setKind('menu_link')->setData(['target' => 'page:1', 'label' => 'item-1']);
        $membersInGroup = new Block()->setKind('menu_link')->setData(['target' => 'page:1', 'visibility' => 'members']);
        $group = new Block()->setKind('menu_group');
        $group->addSlot($inGroup);
        $group->addSlot($membersInGroup);

        $menu = new Menu()->setLocation(Menu::LOCATION_EMAIL_FOOTER);
        foreach ([$link, $guests, $toKept, $group] as $block) {
            $menu->addBlock($block);
        }

        $extension = $this->createExtension($this->createRegistry([]), ['1' => $open, '2' => $kept], $this->createMenuRepository($menu));

        // The menu comes back from the cache, as copies: told apart by what they hold
        $this->assertSame(
            [['target' => 'page:1'], ['target' => 'page:1', 'label' => 'item-1']],
            array_map(static fn (Block $block): array => $block->getData(), $extension->getEmailMenuBlocks(Menu::LOCATION_EMAIL_FOOTER))
        );
    }
}

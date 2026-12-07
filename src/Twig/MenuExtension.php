<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Twig;

use c975L\ConfigBundle\Management\LinkableRouteRegistry;
use c975L\ConfigBundle\Service\LocalizedUrlGenerator;
use c975L\ConfigBundle\Twig\CopyrightExtension;
use c975L\SiteBundle\Entity\Menu;
use c975L\SiteBundle\Entity\Page;
use c975L\SiteBundle\Repository\MenuRepository;
use c975L\SiteBundle\Repository\PageRepository;
use c975L\SiteBundle\Service\DefaultPagesImporter;
use c975L\SiteBundle\Service\PageTranslator;
use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Service\BlockAnchorCollector;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Exception\ExceptionInterface as RoutingExceptionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;
use Twig\Attribute\AsTwigFilter;
use Twig\Attribute\AsTwigFunction;

class MenuExtension
{
    // Keyed by pageId (string, as found in a "page:ID" target) - filled in bulk by preloadPages() so getMenuLinkUrl()/getMenuLinkLabel() resolve every link of a rendered menu from memory instead of one find() call per link
    private array $pageCache = [];

    // Per-location memoization: Navbar.html.twig calls menu_blocks('navbar') twice in the same render (once to check "is not empty", once to actually render) - keeps that to one lookup per location per request even when it's a cache hit below
    private array $menuBlocksCache = [];

    // Keyed by pageId (string) - the "fragment => label" map of a target page's own anchors, see findSectionLabel()
    private array $pageAnchorsCache = [];

    // Per-location memoization of the layout an admin picked, same reasoning as $menuBlocksCache above
    private array $menuStyleCache = [];

    // Per-location memoization of the Menu row itself, keyed by location and holding the null of a location no menu was created for - the two cache entries above are read under keys of their own, so a request finding both cold (right after a menu was saved, or after a deploy) went through findOneByLocation() twice for the same footer, and that query joins the menu's blocks, their slots and everyone's medias
    /** @var array<string, ?Menu> */
    private array $menuCache = [];

    public function __construct(
        private readonly MenuRepository $menuRepository,
        private readonly PageRepository $pageRepository,
        private readonly LinkableRouteRegistry $linkableRouteRegistry,
        private readonly UrlGeneratorInterface $router,
        private readonly TagAwareCacheInterface $cache,
        private readonly DefaultPagesImporter $defaultPagesImporter,
        private readonly CopyrightExtension $copyrightExtension,
        private readonly BlockAnchorCollector $anchorCollector,
        private readonly RequestStack $requestStack,
        private readonly PageTranslator $pageTranslator,
        private readonly LocalizedUrlGenerator $localizedUrlGenerator,
        #[Autowire(param: 'kernel.default_locale')]
        private readonly string $defaultLocale = 'fr',
    ) {
    }

    /** @return Collection<int, Block> */
    #[AsTwigFunction('menu_blocks')]
    public function getMenuBlocks(string $location): Collection
    {
        if (!array_key_exists($location, $this->menuBlocksCache)) {
            $this->menuBlocksCache[$location] = new ArrayCollection($this->loadMenuBlocks($location));
        }

        return $this->menuBlocksCache[$location];
    }

    // What an e-mail's menu prints: a group's links taken out of it, and every link left to guests, to members or leading to a page kept for members dropped - an e-mail has no visitor to show them to, and render_block() of a group would print its slots unfiltered from its cached html (see emails/footer.html.twig)
    /** @return list<Block> */
    #[AsTwigFunction('menu_email_blocks')]
    public function getEmailMenuBlocks(string $location): array
    {
        $blocks = [];
        foreach ($this->getMenuBlocks($location) as $block) {
            array_push($blocks, ...('menu_group' === $block->getKind() ? $block->getSlots()->toArray() : [$block]));
        }

        return array_values(array_filter($blocks, fn (Block $block): bool => !\in_array($block->getData()['visibility'] ?? 'all', ['guests', 'members'], true)
            && !$this->isMenuLinkMembersOnly($block->getData()['target'] ?? null)));
    }

    // The layout an admin picked for that menu's items in the back-office (see Menu::STYLE_*), empty string when it was left to the site's theme - only the footer offers the choice, see MenuCrudController. Cached like the blocks are (its own key rather than a second value under theirs, so nothing has to deal with a cache entry saved in the previous shape), invalidated by the same tag
    #[AsTwigFunction('menu_style')]
    public function getMenuStyle(string $location): string
    {
        return $this->menuStyleCache[$location] ??= $this->cache->get('menu_style_' . $location, function (ItemInterface $item) use ($location): string {
            $item->expiresAfter(null);
            $item->tag(['menus_all']);

            return $this->findMenu($location)?->getStyle() ?? '';
        });
    }

    // Cross-request cache: a menu's items barely ever change but are read on every single page - cached as the Block entities themselves (invalidated by MenuCacheInvalidationListener whenever a Block of any kind is saved/removed). The entities being cached whole, every relation a template may read has to be initialized before they go in, which is what MenuRepository::findOneByLocation() joins its slots and its medias for: a lazy collection cached uninitialized comes back detached and empty. Only "user" is left lazy, no menu template reading it, and Block::__serialize() leaves it out: serialize() would otherwise load it, and throw on every page once that account was deleted
    private function loadMenuBlocks(string $location): array
    {
        return $this->cache->get('menu_' . $location, function (ItemInterface $item) use ($location): array {
            $item->expiresAfter(null);
            $item->tag(['menus_all']);

            return $this->findMenu($location)?->getBlocks()->toArray() ?? [];
        });
    }

    // The menu of a location, read at most once per request whatever the two cache entries above ask for
    private function findMenu(string $location): ?Menu
    {
        if (!array_key_exists($location, $this->menuCache)) {
            $this->menuCache[$location] = $this->menuRepository->findOneByLocation($location);
        }

        return $this->menuCache[$location];
    }

    // Resolves a "menu_link" block's raw target ("page:ID", "page:ID#anchor-blockId" or "route:NAME", see MenuLinkType) into an actual URL - empty string if it no longer resolves (page unpublished/deleted, route no longer registered by a LinkableRouteProviderInterface, or target never set on an incomplete block), so the template can skip rendering it
    #[AsTwigFunction('menu_link_url')]
    public function getMenuLinkUrl(?string $target): string
    {
        if (null === $target || '' === $target) {
            return '';
        }

        $parsed = self::parseTarget($target);

        return match ($parsed['type']) {
            'page' => $this->pageUrl($parsed),
            'route' => $this->routeUrl($parsed['value']),
            default => '',
        };
    }

    // Empty string for a page that no longer resolves (unpublished, soft-deleted, removed), so the template skips rendering the link
    private function pageUrl(array $parsed): string
    {
        $page = $this->resolvePage($parsed['pageId']);
        if (null === $page || !$page->isPublished() || $page->isDeleted()) {
            return '';
        }

        // The home page's only canonical url is the site root - PageController 301s "/pages/home" there, so going through page_display would cost a redirect hop on every single menu click (same rule as PagePublicUrlResolver and PageCrudController::pagePath()). Only the "home" slug: every other menu target keeps its own "/pages/{slug}" url. Read in another language, the whole menu is written in that language's urls: generating the writing language's ones would send the visitor back into it at the first click (PageController answers "/" and "/pages/{page}" in the writing language alone). The route attribute rather than getLocale(), which PageController switches back for the duration of the render. Only for a page really written in that language: a localised url answers for nothing else (PageController::requireTranslated() 404s it), so an untranslated page keeps the writing language's url rather than a link the visitor lands on a 404 from. The && short-circuits, so the writing language costs no lookup at all
        $locale = $this->requestStack->getCurrentRequest()?->attributes->get('_locale');
        $localized = \is_string($locale) && '' !== $locale && $locale !== $this->defaultLocale
            && \in_array($locale, $this->pageTranslator->translatedLocales($page), true);
        $parameters = $localized ? ['_locale' => $locale] : [];

        $path = 'home' === $page->getSlug()
            ? $this->router->generate($localized ? 'page_home_localized' : 'page_home', $parameters)
            : $this->router->generate($localized ? 'page_display_localized' : 'page_display', $parameters + ['page' => $page->getSlug()]);

        return $path . (null !== $parsed['fragment'] ? '#' . $parsed['fragment'] : '');
    }

    // Only a route a LinkableRouteProviderInterface still declares is generated - one dropped since the menu was saved yields an empty string rather than a routing exception on every page
    private function routeUrl(?string $route): string
    {
        $entry = null === $route ? null : $this->linkableRouteRegistry->get($route);
        if (null === $entry) {
            return '';
        }

        // Read in another language, a menu item pointing at a route another bundle declares twice - "/shop" and "/{_locale}/shop" - is written in that language's url too, the same rule the page items above follow, and the very one a template applies through "localized_path". The entry's own "locales" say where that holds: a twin exists for every row of a bundle's data, and generating one for a row not translated yet would write the item as a url that 404s. Generated rather than stored: an entry standing for a database row (a gallery category...) carries the parameters it is reached by, read again at each render, so renaming that row's slug keeps the item pointing at it. Caught for the same reason as an entry dropped from the registry: an entry whose route was renamed, or whose parameters no longer fit its placeholders, drops the item rather than 500-ing every page through the navbar
        try {
            return $this->localizedUrlGenerator->path($entry['route'], $entry['params'], $entry['locales']);
        } catch (RoutingExceptionInterface) {
            return '';
        }
    }

    // Whether the link leads to a page kept for members: written for everyone like a "members" link, and hidden from a guest the same way, the link's html being cached once for every visitor (see MenuLink.html.twig)
    #[AsTwigFunction('menu_link_members_only')]
    public function isMenuLinkMembersOnly(?string $target): bool
    {
        if (null === $target || '' === $target) {
            return false;
        }

        $parsed = self::parseTarget($target);

        return 'page' === $parsed['type'] && true === $this->resolvePage($parsed['pageId'])?->isMembersOnly();
    }

    // The menu links of a rendered html written "nofollow" when asked, for the links of a members' dropdown, cached once for everyone like a members' link (see MenuDropdown.html.twig) - an unsafe input is escaped first
    #[AsTwigFilter('menu_links_nofollow', isSafe: ['html'], preEscape: 'html')]
    public static function nofollowMenuLinks(string $html, bool $nofollow = true): string
    {
        return $nofollow ? str_replace('class="menu-link">', 'class="menu-link" rel="nofollow">', $html) : $html;
    }

    #[AsTwigFunction('menu_link_label')]
    public function getMenuLinkLabel(?string $target): string
    {
        if (null === $target || '' === $target) {
            return '';
        }

        $parsed = self::parseTarget($target);

        return match ($parsed['type']) {
            'page' => $this->pageLabel($parsed),
            'route' => $this->routeLabel($parsed['value']),
            default => '',
        };
    }

    private function pageLabel(array $parsed): string
    {
        $page = $this->resolvePage($parsed['pageId']);
        if (null === $page) {
            return '';
        }

        // No fragment (whole-page target) and this is the site's own "Copyright" legal page: shows the live computed copyright instead of the page's own title, so a footer's "Copyright" link doubles as the copyright notice instead of showing both side by side - a label given to the link in the menu still wins (see MenuLink.html.twig)
        if (null === $parsed['fragment'] && $this->isCopyrightPage($page)) {
            return $this->copyrightExtension->getCopyright(false);
        }

        // A "#anchor-blockId" fragment (see MenuLinkType) labels a specific section, not the page itself - falls back to the page's own title if the block was since removed/moved
        $sectionLabel = null !== $parsed['fragment'] ? $this->findSectionLabel($page, $parsed['fragment']) : null;

        // Through PageTranslator rather than the raw column: an item taking its label from the page it points at reads that page's title in the language being read, the same as the page's own <h1> does
        return $sectionLabel ?? $this->pageTranslator->getTitle($page);
    }

    private function routeLabel(?string $route): string
    {
        return null === $route ? '' : $this->linkableRouteRegistry->label($route);
    }

    // True when $target's own label already is (or would be) the live-computed copyright notice - lets Footer.html.twig skip its own fallback "copyright" span instead of showing it twice
    #[AsTwigFunction('menu_link_is_copyright')]
    public function isMenuLinkCopyright(?string $target): bool
    {
        if (null === $target || '' === $target) {
            return false;
        }

        // The copyright page's id, cached: Footer.html.twig asks this of every item on every page, and comparing ids reads no page at all
        $parsed = self::parseTarget($target);
        if ('page' !== $parsed['type'] || null !== $parsed['fragment']) {
            return false;
        }

        $copyrightId = $this->copyrightPageId();

        return null !== $copyrightId && (string) $copyrightId === $parsed['pageId'];
    }

    // The id of the site's own "Copyright" legal page, null when there is none - kept under the pages' own tag, which a page saved empties
    private function copyrightPageId(): ?int
    {
        $id = $this->cache->get('site_copyright_page_id', function (ItemInterface $item): int {
            $item->expiresAfter(null);
            $item->tag([PageTranslator::LOCALES_CACHE_TAG]);

            $slug = $this->defaultPagesImporter->getLegalPageSlugsByModel()['france/copyright'] ?? null;

            return null === $slug ? 0 : (int) $this->pageRepository->findOneBy(['slug' => $slug])?->getId();
        });

        return 0 === $id ? null : $id;
    }

    // Whether $page is the site's own "Copyright" legal page (see DefaultPagesImporter's "france/copyright" model)
    private function isCopyrightPage(Page $page): bool
    {
        return $page->getSlug() === ($this->defaultPagesImporter->getLegalPageSlugsByModel()['france/copyright'] ?? null);
    }

    // The tags a "menu_link" block is cached under, or null to render it live (see MenuBlockCacheTagProvider). "menus_all" is emptied by any block saved, which covers a section label read off another page's blocks; the page's own languages tag by any page saved or translated, which covers its slug, its publication and its title. Live: a request read out of its route's language (see isLocaleOutOfItsRoute()), a link to the copyright page whose label is left to the page (the computed notice holds the year), and a route standing for a database row whose provider cannot say when it changes
    /** @return string[]|null */
    public function getMenuLinkCacheTags(?string $target, ?string $label): ?array
    {
        if ($this->isLocaleOutOfItsRoute()) {
            return null;
        }

        $parsed = self::parseTarget($target);

        return match ($parsed['type']) {
            'page' => $this->isLeftToTheCopyrightNotice($parsed, $label) ? null : ['menus_all', PageTranslator::LOCALES_CACHE_TAG],
            'route' => $this->routeLinkCacheTags((string) $parsed['value']),
            default => ['menus_all'],
        };
    }

    // A request read in another language than its route says - a browser's language on an unprefixed route (contact, search, login...). The cache is keyed by getLocale() while the urls follow the "_locale" attribute, so storing that render would serve the writing language's urls on every "/{_locale}/..." page
    private function isLocaleOutOfItsRoute(): bool
    {
        $request = $this->requestStack->getCurrentRequest();

        return null !== $request
            && !$request->attributes->has('_locale')
            && $request->getLocale() !== $this->defaultLocale;
    }

    // A route of the bundle's own is cached with the menus; one standing for a database row under the tags its provider declares, emptied with the row - or live when it declares none (see ConfigBundle's LinkableRouteCacheTagsInterface)
    /** @return string[]|null */
    private function routeLinkCacheTags(string $key): ?array
    {
        if ([] === ($this->linkableRouteRegistry->get($key)['params'] ?? [])) {
            return ['menus_all'];
        }

        $tags = $this->linkableRouteRegistry->cacheTags($key);

        return null === $tags ? null : ['menus_all', ...$tags];
    }

    // A whole-page link to the copyright page with no label of its own
    private function isLeftToTheCopyrightNotice(array $parsed, ?string $label): bool
    {
        if (null !== $parsed['fragment'] || '' !== (string) $label) {
            return false;
        }

        // The cached id rather than the page itself: this runs each time a menu's tags are resolved, and reads no page that way
        $copyrightId = $this->copyrightPageId();

        return null !== $copyrightId && (string) $copyrightId === $parsed['pageId'];
    }

    // Single point of "type:value" parsing, shared by every target reader above
    /** @return array{type: ?string, value: ?string, pageId: ?string, fragment: ?string} */
    private static function parseTarget(?string $target): array
    {
        [$type, $value] = array_pad(explode(':', (string) $target, 2), 2, null);
        [$pageId, $fragment] = 'page' === $type ? array_pad(explode('#', (string) $value, 2), 2, null) : [null, null];

        return ['type' => $type, 'value' => $value, 'pageId' => $pageId, 'fragment' => $fragment];
    }

    // Batches every "menu_link" block's target Page into a single query instead of one find() call per link (see resolvePage()) - parses each block's raw target the same way getMenuLinkUrl()/getMenuLinkLabel() do, but only to collect ids upfront
    private function preloadPages(Collection $blocks): void
    {
        $ids = $this->collectPageIds($blocks);
        if ([] === $ids) {
            return;
        }

        // A page reached through an anchor comes with its blocks, findSectionLabel() reading its sections next
        $anchored = array_keys(array_filter($ids));
        $plain = array_keys(array_diff_key($ids, array_flip($anchored)));
        $pages = array_merge(
            [] === $plain ? [] : $this->pageRepository->findBy(['id' => $plain]),
            [] === $anchored ? [] : $this->pageRepository->findByIdsWithBlocks($anchored),
        );
        foreach ($pages as $page) {
            $this->pageCache[(string) $page->getId()] = $page;
        }

        // Any id that yielded no row (deleted since the menu was saved) still needs a cache entry, otherwise resolvePage() would retry it with an individual find() on every call
        foreach (array_keys($ids) as $pageId) {
            $this->pageCache[$pageId] ??= null;
        }
    }

    // The ids of every "page:ID" target of the given blocks not already cached, as keys (deduped), true when one of its links carries an anchor - a block of another kind, a "route:" target or an incomplete one contributes nothing
    /** @return array<string, bool> */
    private function collectPageIds(Collection $blocks): array
    {
        $ids = [];
        foreach ($blocks as $block) {
            // A container's own slots hold links too (a footer's links grouped in a "menu_group"), and one left out here would fall back to an individual find() at render time, which is exactly what this batch exists to avoid
            foreach ($this->collectPageIds($block->getSlots()) as $pageId => $anchored) {
                $ids[$pageId] = $anchored || ($ids[$pageId] ?? false);
            }

            if ('menu_link' !== $block->getKind()) {
                continue;
            }

            $parsed = self::parseTarget((string) ($block->getData()['target'] ?? ''));
            if ('page' === $parsed['type'] && null !== $parsed['pageId'] && !array_key_exists($parsed['pageId'], $this->pageCache)) {
                $ids[$parsed['pageId']] = null !== $parsed['fragment'] || ($ids[$parsed['pageId']] ?? false);
            }
        }

        return $ids;
    }

    // Single point of Page lookup for both getMenuLinkUrl()/getMenuLinkLabel() - the first page asked for batches every page the menus read so far point at (see preloadPages()), so a menu whose links are all served from the cache reads none. An individual find() stays the fallback for a target reached without going through getMenuBlocks()
    private function resolvePage(?string $pageId): ?Page
    {
        if (null === $pageId) {
            return null;
        }

        if (!array_key_exists($pageId, $this->pageCache)) {
            foreach ($this->menuBlocksCache as $blocks) {
                $this->preloadPages($blocks);
            }
        }

        return array_key_exists($pageId, $this->pageCache)
            ? $this->pageCache[$pageId]
            : $this->pageCache[$pageId] = $this->pageRepository->find($pageId);
    }

    // Resolves an in-page fragment back to the label of the block declaring it - through the very collector MenuLinkType builds its picker choices with, so both stay in sync (nested container slots and "slug"-based ids included). Memoized per page: a menu often carries several anchors of the same page, each one otherwise re-walking its whole block tree. Null for a fragment no block declares any more (section removed since the menu_link was saved), which getMenuLinkLabel() falls back from to the page's own title
    private function findSectionLabel(Page $page, string $fragment): ?string
    {
        $anchors = $this->pageAnchorsCache[(string) $page->getId()] ??= $this->anchorCollector->collect($page->getBlocks());

        return $anchors[$fragment] ?? null;
    }
}

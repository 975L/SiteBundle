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
use Symfony\Contracts\Service\ResetInterface;
use Twig\Attribute\AsTwigFilter;
use Twig\Attribute\AsTwigFunction;

class MenuExtension implements ResetInterface
{
    // Keyed by pageId, filled by preloadPages() so menu links resolve without one find() per link
    private array $pageCache = [];

    // Memoized per location, as Navbar.html.twig calls menu_blocks('navbar') twice per render
    private array $menuBlocksCache = [];

    // Keyed by pageId (string) - the "fragment => label" map of a target page's own anchors, see findSectionLabel()
    private array $pageAnchorsCache = [];

    // Per-location memoization of the layout an admin picked, same reasoning as $menuBlocksCache above
    private array $menuStyleCache = [];

    // Memoizes the Menu row per location (null included), else a cold cache ran the heavy findOneByLocation() twice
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

    // Forgets what one request read, a kernel serving several would hand its pages and menus to the next
    public function reset(): void
    {
        $this->pageCache = [];
        $this->menuBlocksCache = [];
        $this->pageAnchorsCache = [];
        $this->menuStyleCache = [];
        $this->menuCache = [];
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

    // Menu for e-mails: groups flattened and links for guests, members or private pages dropped, as e-mails have no visitor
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

    // Admin-chosen menu layout (footer only), '' for theme default, cached under its own key with the same tag
    #[AsTwigFunction('menu_style')]
    public function getMenuStyle(string $location): string
    {
        return $this->menuStyleCache[$location] ??= $this->cache->get('menu_style_' . $location, function (ItemInterface $item) use ($location): string {
            $item->expiresAfter(null);
            $item->tag(['menus_all']);

            return $this->findMenu($location)?->getStyle() ?? '';
        });
    }

    // Cross-request cache of Block entities, so relations must be initialized first; "user" stays lazy and unserialized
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

    // Resolves "page:ID", anchor or "route:NAME" to a URL, empty if unresolvable so the template skips it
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

        // Home links to "/" (not "/pages/home"), and pages translated into the read language get localised urls, else the writing one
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

        // Routes with a localised twin use the current language's url where declared, dropping the item on a broken route instead of 500
        try {
            return $this->localizedUrlGenerator->path($entry['route'], $entry['params'], $entry['locales']);
        } catch (RoutingExceptionInterface) {
            return '';
        }
    }

    // Whether the link leads to a members page, hidden from guests like a "members" link as html is cached for all
    #[AsTwigFunction('menu_link_members_only')]
    public function isMenuLinkMembersOnly(?string $target): bool
    {
        if (null === $target || '' === $target) {
            return false;
        }

        $parsed = self::parseTarget($target);

        return 'page' === $parsed['type'] && true === $this->resolvePage($parsed['pageId'])?->isMembersOnly();
    }

    // Marks menu links "nofollow" when asked, for members' dropdowns cached for everyone; unsafe input is escaped first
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

        // The "Copyright" page's link shows the computed copyright notice, unless the menu gives it a label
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

    // Cache tags of a "menu_link" block, null to render it live: route out of its language, computed copyright, or a route with no known change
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

    // Request language differing from the route's is not cached, or writing-language urls would serve on "/{_locale}/" pages
    private function isLocaleOutOfItsRoute(): bool
    {
        $request = $this->requestStack->getCurrentRequest();

        return null !== $request
            && !$request->attributes->has('_locale')
            && $request->getLocale() !== $this->defaultLocale;
    }

    // Bundle routes cached with menus, database-backed ones under provider tags, or live if none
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

    // Loads all "menu_link" target pages in one query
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

        // Labels left to the page's title read its translation, one query per link otherwise
        $this->pageTranslator->defer($pages);

        // Any id that yielded no row (deleted since the menu was saved) still needs a cache entry, otherwise resolvePage() would retry it with an individual find() on every call
        foreach (array_keys($ids) as $pageId) {
            $this->pageCache[$pageId] ??= null;
        }
    }

    // Uncached "page:ID" ids as keys, true when a link has an anchor; other blocks contribute nothing
    /** @return array<string, bool> */
    private function collectPageIds(Collection $blocks): array
    {
        $ids = [];
        foreach ($blocks as $block) {
            // Includes container slot links, else they fall back to a find() at render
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

    // Single Page lookup, batching all menus' targets on first use, find() as fallback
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

    // Resolves a fragment to its block label via the picker's collector, memoized per page, null if gone
    private function findSectionLabel(Page $page, string $fragment): ?string
    {
        $anchors = $this->pageAnchorsCache[(string) $page->getId()] ??= $this->anchorCollector->collect($page->getBlocks());

        return $anchors[$fragment] ?? null;
    }
}

<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Management;

use c975L\ConfigBundle\Service\SiteLocales;
use c975L\SiteBundle\Entity\Page;
use c975L\SiteBundle\Repository\PageRepository;
use c975L\SiteBundle\Service\PageEditUrlResolver;
use c975L\SiteBundle\Service\PagePublicUrlResolver;
use c975L\SiteBundle\Service\PageTranslator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Intl\Locales;
use Symfony\Component\Security\Core\Authorization\Voter\AuthenticatedVoter;
use Symfony\Component\Security\Http\AccessMapInterface;

// One row per page per language, since each translation is a different page to crawlers and validators
class PageHealthCheckTargets
{
    public function __construct(
        private readonly PageRepository $pageRepository,
        private readonly PagePublicUrlResolver $pagePublicUrlResolver,
        private readonly PageEditUrlResolver $pageEditUrlResolver,
        private readonly PageTranslator $pageTranslator,
        private readonly SiteLocales $siteLocales,
        private readonly ?AccessMapInterface $accessMap = null,
    ) {
    }

    // Throws when "site-url" is unset, as an empty exhaustive run would clear all stored rows
    /** @return list<array{url: string, label: string, editUrl: string, locale: string, page: Page}> */
    public function all(): array
    {
        $pages = $this->pageRepository->findAllOrdered();

        // Every page's translations in one query per language, resolveAll() below asking them of each page in turn
        $this->pageTranslator->preload($pages);

        $targets = [];
        foreach ($pages as $page) {
            // Ticked "Members only" rather than guarded by an access_control rule, the page answers the login form all the same (see isPublic())
            if ($page->isMembersOnly()) {
                continue;
            }

            $urls = $this->pagePublicUrlResolver->resolveAll($page);
            if ([] === $urls) {
                throw new \RuntimeException('Site url is not configured: no page url can be resolved.');
            }

            foreach ($urls as $locale => $url) {
                if (!$this->isPublic($url)) {
                    continue;
                }

                $targets[] = [
                    'url' => $url,
                    'label' => $this->label($page, $locale),
                    'editUrl' => $this->pageEditUrlResolver->resolve($page, $locale),
                    'locale' => $locale,
                    'page' => $page,
                ];
            }
        }

        return $targets;
    }

    // Whether anonymous users may read the url per access_control, so login forms are not judged as the page
    private function isPublic(string $url): bool
    {
        $attributes = $this->accessMap?->getPatterns(Request::create($url))[0] ?? null;

        return null === $attributes || [] === array_diff($attributes, [AuthenticatedVoter::PUBLIC_ACCESS]);
    }

    // Page title in the row's language, named in it when not the writing one; public for dev-profile paths
    public function label(Page $page, string $locale, ?string $title = null): string
    {
        $title ??= (string) ($this->pageTranslator->value($page, $locale, 'title') ?? $page->getTitle());

        // Named as a label names it, not as a sentence does: the same reading CoreBundle's "language_name" makes of Intl's own lowercase form
        return $locale === $this->siteLocales->getDefaultLocale()
            ? $title
            : sprintf('%s (%s)', $title, mb_ucfirst(Locales::getName($locale, $locale)));
    }
}

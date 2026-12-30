<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Management;

use c975L\ConfigBundle\Management\SelfCheckedSitemapProviderInterface;
use c975L\SiteBundle\Service\PagePublicUrlResolver;
use c975L\SiteBundle\Service\PageServiceInterface;
use c975L\SiteBundle\Service\PageTranslator;

// Declares site pages (public/sitemap-site.xml), self-checked since content quality reports them in more detail
class SitePageSitemapProvider implements SelfCheckedSitemapProviderInterface
{
    public function __construct(
        private readonly PagePublicUrlResolver $pagePublicUrlResolver,
        private readonly PageServiceInterface $pageService,
        private readonly PageTranslator $pageTranslator,
    ) {
    }

    public function getSitemapName(): string
    {
        return 'site';
    }

    // Gets urls from database
    public function getUrls(): array
    {
        $pages = $this->pageService->findAll();

        // Every page's translations in one query per language, resolveAlternates() below asking them of each page in turn
        $this->pageTranslator->preload($pages);

        // Urls for the pages
        $urls = [];
        foreach ($pages as $page) {
            // Filtered here, not in the repository, so non-indexable pages are still checked; isReferenced() excludes member pages too
            if (!$page->isReferenced()) {
                continue;
            }

            // Built via PagePublicUrlResolver for canonical urls (home at root), null without "site-url"
            $url = $this->pagePublicUrlResolver->resolve($page);
            if (null === $url) {
                continue;
            }

            // The same content in the other declared languages - empty on a single-language site, whose sitemap is then the one it has always been (see SitemapWriter::normalizeUrls())
            $alternates = $this->pagePublicUrlResolver->resolveAlternates($page);

            // Translated pages are declared per language with the whole group, writing language first to keep the single-language entry identical
            foreach ([] === $alternates ? [$url] : array_values($alternates) as $loc) {
                $urls[] = [
                    'loc' => $loc,
                    'lastmod' => date('Y-m-d', $page->getModification()->getTimestamp()),
                    'changefreq' => $page->getChangeFrequency() ?? 'weekly',
                    // Priority passed on its 0-10 scale (SitemapWriter converts), default 4 for plain pages
                    'priority' => $page->getPriority() ?? 4,
                    // Ignored by the sitemap, used by SeoFilesWriter for llms.txt; social summary doubles as meta description
                    'title' => $page->getTitle(),
                    'description' => $page->getSummarySocialNetwork(),
                    'alternates' => $alternates,
                ];
            }
        }

        return $urls;
    }
}

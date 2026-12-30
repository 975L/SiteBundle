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
use c975L\SiteBundle\Service\PagePublicUrlResolver;
use c975L\SiteBundle\Service\PageTranslator;
use c975L\UiBundle\Entity\Media;
use c975L\UiBundle\Service\MediaTranslator;
use Twig\Attribute\AsTwigFunction;

// Translated page texts as functions, since an entity with replaced title would be written back on flush
class PageTranslationExtension
{
    public function __construct(
        private readonly PageTranslator $pageTranslator,
        private readonly PagePublicUrlResolver $pagePublicUrlResolver,
        // Optional and last, the way PageCrudController takes it: a construction that leaves it out shares the image as it was written
        private readonly ?MediaTranslator $mediaTranslator = null,
    ) {
    }

    // Page share image per language with alt text, the MediaTranslator overlay never persisted
    #[AsTwigFunction('page_og_image')]
    public function getOgImage(Page $page): ?Media
    {
        $ogImage = $page->getOgImage();
        if (null !== $ogImage) {
            $this->mediaTranslator?->apply([$ogImage]);
        }

        return $ogImage;
    }

    #[AsTwigFunction('page_title')]
    public function getTitle(Page $page): string
    {
        return $this->pageTranslator->getTitle($page);
    }

    #[AsTwigFunction('page_summary')]
    public function getSummary(Page $page): ?string
    {
        return $this->pageTranslator->getSummarySocialNetwork($page);
    }

    // The page in every declared language, for "hreflang" links
    /** @return array<string, string> hreflang => absolute url */
    #[AsTwigFunction('page_alternates')]
    public function getAlternates(Page $page): array
    {
        return $this->pagePublicUrlResolver->resolveAlternates($page);
    }

    // Page languages as bare url with "?_locale=xx" (session kept), never "/en/" links; empty for single-language pages
    /** @return array<string, string> locale => the url that switches to it */
    #[AsTwigFunction('page_languages')]
    public function getLanguages(Page $page): array
    {
        $locales = $this->pageTranslator->translatedLocales($page);

        if (\count($locales) < 2) {
            return [];
        }

        $path = $this->pagePublicUrlResolver->resolvePath($page);

        return array_combine($locales, array_map(static fn (string $locale): string => $path . '?_locale=' . $locale, $locales));
    }
}

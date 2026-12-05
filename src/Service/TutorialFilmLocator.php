<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Service;

use c975L\SiteBundle\Entity\Page;
use c975L\SiteBundle\Repository\PageRepository;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

// The films shown on the one page holding the "site.collection.tutorials" block, each at its anchor
#[AsAlias(TutorialFilmLocatorInterface::class)]
class TutorialFilmLocator implements TutorialFilmLocatorInterface
{
    // The page holding the films, false until read: looked up once per request whatever the number of films asked
    private Page | false | null $page = false;

    public function __construct(
        private readonly PageRepository $pageRepository,
        private readonly TutorialCatalog $catalog,
        private readonly PagePublicUrlResolver $urlResolver,
    ) {
    }

    // The page holding the films, in the reader's language
    public function indexPath(string $locale): ?string
    {
        if (false === $this->page) {
            $this->page = $this->pageRepository->findOneByCollectionSource(TutorialCollectionSourceProvider::SOURCE);
        }

        return null === $this->page ? null : $this->urlResolver->resolvePath($this->page, $locale);
    }

    // The film's anchor on that page, for a film the catalog knows in that language
    public function filmPath(string $slug, string $locale): ?string
    {
        $index = $this->indexPath($locale);

        return null === $index || null === $this->catalog->find($slug, $locale) ? null : $index . '#' . $slug;
    }
}

<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Tests\Service;

use c975L\SiteBundle\Entity\Page;
use c975L\SiteBundle\Repository\PageRepository;
use c975L\SiteBundle\Service\PagePublicUrlResolver;
use c975L\SiteBundle\Service\TutorialCatalog;
use c975L\SiteBundle\Service\TutorialCollectionSourceProvider;
use c975L\SiteBundle\Service\TutorialFilmLocator;
use PHPUnit\Framework\TestCase;

class TutorialFilmLocatorTest extends TestCase
{
    // A site whose films sit on the given page, "film-1" being the only one filmed
    private function locator(?Page $page): TutorialFilmLocator
    {
        $pageRepository = $this->createMock(PageRepository::class);
        $pageRepository->expects($this->once())->method('findOneByCollectionSource')->with(TutorialCollectionSourceProvider::SOURCE)->willReturn($page);

        $catalog = $this->createStub(TutorialCatalog::class);
        $catalog->method('find')->willReturnCallback(static fn (string $slug): ?array => 'film-1' === $slug ? ['slug' => $slug] : null);

        $urlResolver = $this->createStub(PagePublicUrlResolver::class);
        $urlResolver->method('resolvePath')->willReturnCallback(static fn (Page $page, ?string $locale): string => ('en' === $locale ? '/en' : '') . '/pages/' . $page->getSlug());

        return new TutorialFilmLocator($pageRepository, $catalog, $urlResolver);
    }

    // A filmed project opens at its anchor on the page holding the films, in the reader's language, the page being looked up once
    public function testAFilmOpensAtItsAnchorOnTheTutorialsPage(): void
    {
        $locator = $this->locator(new Page()->setSlug('tutorials'));

        $this->assertSame('/pages/tutorials', $locator->indexPath('fr'));
        $this->assertSame('/pages/tutorials#film-1', $locator->filmPath('film-1', 'fr'));
        $this->assertSame('/en/pages/tutorials#film-1', $locator->filmPath('film-1', 'en'));
    }

    // A project not filmed, or a site with no page holding the films, has nowhere to be shown
    public function testNothingIsShownWithoutAFilmOrAPage(): void
    {
        $this->assertNull($this->locator(new Page()->setSlug('tutorials'))->filmPath('item-1', 'fr'));

        $locator = $this->locator(null);
        $this->assertNull($locator->indexPath('fr'));
        $this->assertNull($locator->filmPath('film-1', 'fr'));
    }
}

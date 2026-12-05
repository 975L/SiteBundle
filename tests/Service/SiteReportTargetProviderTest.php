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
use c975L\SiteBundle\Service\SiteReportTargetProvider;
use c975L\SiteBundle\Service\TutorialCatalog;
use c975L\SiteBundle\Service\TutorialFilmLocator;
use c975L\SiteBundle\Service\TutorialFilmLocatorInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class SiteReportTargetProviderTest extends TestCase
{
    private const array FILM = ['slug' => 'film-1', 'label' => 'Film one', 'steps' => [['label' => 'Open'], ['label' => 'Save']]];

    private function page(string $slug, bool $published = true, bool $deleted = false, bool $membersOnly = false): Page
    {
        return new Page()->setSlug($slug)->setTitle('Title ' . $slug)->setIsPublished($published)->setIsDeleted($deleted)->setIsMembersOnly($membersOnly);
    }

    private function provider(?Page $page = null, ?Page $tutorials = null, bool $signedIn = false, ?TutorialFilmLocatorInterface $filmLocator = null): SiteReportTargetProvider
    {
        $pageRepository = $this->createStub(PageRepository::class);
        $pageRepository->method('find')->willReturn($page);
        $pageRepository->method('findOneByCollectionSource')->willReturn($tutorials);

        $catalog = $this->createStub(TutorialCatalog::class);
        $catalog->method('find')->willReturnCallback(static fn (string $slug): ?array => self::FILM['slug'] === $slug ? self::FILM : null);

        $urlResolver = $this->createStub(PagePublicUrlResolver::class);
        $urlResolver->method('resolvePath')->willReturnCallback(static fn (Page $page): string => 'home' === $page->getSlug() ? '/' : '/pages/' . $page->getSlug());

        $authorizationChecker = $this->createStub(AuthorizationCheckerInterface::class);
        $authorizationChecker->method('isGranted')->willReturn($signedIn);

        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(static fn (string $key, array $parameters): string => $parameters['%number%'] . ':' . $parameters['%label%']);

        return new SiteReportTargetProvider($pageRepository, $catalog, $filmLocator ?? new TutorialFilmLocator($pageRepository, $catalog, $urlResolver), $urlResolver, $authorizationChecker, $translator, new RequestStack(), 'fr');
    }

    // Both kinds are offered, the films open until a site says otherwise and the pages closed
    public function testKindsAndTheirDefaults(): void
    {
        $provider = $this->provider();

        $this->assertSame(['page', 'tutorial'], array_keys($provider->getReportTypes()));
        $this->assertFalse($provider->isReportedByDefault('page'));
        $this->assertTrue($provider->isReportedByDefault('tutorial'));
        $this->assertFalse($provider->isReportedByDefault('book'));
    }

    // A published page resolves to its own url, the home page to the site root
    public function testAPublishedPageResolves(): void
    {
        $target = $this->provider($this->page('about'))->resolveReportTarget('page', '12');

        $this->assertSame('Title about', $target?->label);
        $this->assertSame('/pages/about', $target->url);
        $this->assertNull($target->where);
        $this->assertSame('/', $this->provider($this->page('home'))->resolveReportTarget('page', '1')?->url);
    }

    // Nothing a visitor may not read: a draft, a trashed page, a members' page to an anonymous visitor, a step, a key that is no id
    public function testAPageAVisitorMayNotSeeResolvesToNothing(): void
    {
        $this->assertNull($this->provider($this->page('draft', published: false))->resolveReportTarget('page', '1'));
        $this->assertNull($this->provider($this->page('bin', deleted: true))->resolveReportTarget('page', '1'));
        $this->assertNull($this->provider($this->page('club', membersOnly: true))->resolveReportTarget('page', '1'));
        $this->assertNotNull($this->provider($this->page('club', membersOnly: true), signedIn: true)->resolveReportTarget('page', '1'));
        $this->assertNull($this->provider($this->page('about'))->resolveReportTarget('page', '1', 1));
        $this->assertNull($this->provider($this->page('about'))->resolveReportTarget('page', 'about'));
        $this->assertNull($this->provider()->resolveReportTarget('page', '1'));
        $this->assertNull($this->provider($this->page('about'))->resolveReportTarget('book', '1'));
    }

    // A film opens on the tutorials page at its anchor, a step being named by its number and label
    public function testAFilmAndOneOfItsStepsResolve(): void
    {
        $provider = $this->provider(tutorials: $this->page('tutorials'));

        $whole = $provider->resolveReportTarget('tutorial', 'film-1');
        $this->assertSame('Film one', $whole?->label);
        $this->assertSame('/pages/tutorials#film-1', $whole->url);
        $this->assertNull($whole->where);
        $this->assertSame('2:Save', $provider->resolveReportTarget('tutorial', 'film-1', 2)?->where);
        $this->assertSame('/#film-1', $this->provider(tutorials: $this->page('home'))->resolveReportTarget('tutorial', 'film-1')?->url);
    }

    // An unknown film, a step it does not have, or a site with no tutorials page has nothing to report on
    public function testAFilmOutOfReachResolvesToNothing(): void
    {
        $provider = $this->provider(tutorials: $this->page('tutorials'));

        $this->assertNull($provider->resolveReportTarget('tutorial', 'unknown'));
        $this->assertNull($provider->resolveReportTarget('tutorial', 'film-1', 3));
        $this->assertNull($this->provider()->resolveReportTarget('tutorial', 'film-1'));
    }

    // A site showing its films on pages of its own sends the report back to the one the film is on
    public function testAFilmShownElsewhereResolvesWhereTheSiteShowsIt(): void
    {
        $filmLocator = $this->createStub(TutorialFilmLocatorInterface::class);
        $filmLocator->method('filmPath')->willReturn('/pages/catalog/item-1#film-1');

        $this->assertSame('/pages/catalog/item-1#film-1', $this->provider(filmLocator: $filmLocator)->resolveReportTarget('tutorial', 'film-1', 1)?->url);
    }
}

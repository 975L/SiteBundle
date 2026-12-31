<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Tests\Twig;

use c975L\SiteBundle\Entity\Page;
use c975L\SiteBundle\Repository\PageRepository;
use c975L\SiteBundle\Service\DefaultPagesImporter;
use c975L\SiteBundle\Service\PageEditUrlResolver;
use c975L\SiteBundle\Service\PageTranslator;
use c975L\SiteBundle\Twig\PageExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class PageExtensionTest extends TestCase
{
    private function extension(PageRepository $repository, ?PageEditUrlResolver $resolver = null, ?DefaultPagesImporter $importer = null, bool $authenticated = false, ?PageTranslator $pageTranslator = null): PageExtension
    {
        $authorizationChecker = $this->createStub(AuthorizationCheckerInterface::class);
        $authorizationChecker->method('isGranted')->willReturn($authenticated);

        return new PageExtension($repository, $resolver ?? $this->createStub(PageEditUrlResolver::class), $importer ?? $this->createStub(DefaultPagesImporter::class), $authorizationChecker, $pageTranslator ?? $this->createStub(PageTranslator::class));
    }

    // A content holder is meant to stay unpublished: the zone reads it whatever its status, through the same row-alone lookup as a page display
    public function testGetContentPageReturnsAnUnpublishedPage(): void
    {
        $page = new Page()->setSlug('shortcut-preview');
        $repository = $this->createMock(PageRepository::class);
        $repository->expects($this->once())->method('findOneBySlugForDisplay')->with('shortcut-preview')->willReturn($page);

        $this->assertSame($page, $this->extension($repository)->getContentPage('shortcut-preview'));
    }

    public function testGetContentPageReturnsNullWhenNoPageHasTheSlug(): void
    {
        $repository = $this->createStub(PageRepository::class);
        $repository->method('findOneBySlugForDisplay')->willReturn(null);

        $this->assertNull($this->extension($repository)->getContentPage('shortcut-preview'));
    }

    public function testGetPageNewUrlDelegatesToTheResolver(): void
    {
        $resolver = $this->createMock(PageEditUrlResolver::class);
        $resolver->expects($this->once())->method('resolveNew')->with('shortcut-preview')->willReturn('/management/page/new?slug=shortcut-preview');

        $this->assertSame('/management/page/new?slug=shortcut-preview', $this->extension($this->createStub(PageRepository::class), $resolver)->getPageNewUrl('shortcut-preview'));
    }

    // A null id (e.g. an unset articles_slider block option) short-circuits without hitting the repository
    public function testGetPageReturnsNullWithoutQueryingRepositoryWhenIdIsNull(): void
    {
        $repository = $this->createMock(PageRepository::class);
        $repository->expects($this->never())->method('findOneByIdWithBlocks');

        $this->assertNull($this->extension($repository)->getPage(null));
    }

    // A given id delegates to the repository's eager-loading finder
    public function testGetPageDelegatesToRepositoryWhenIdIsGiven(): void
    {
        $page = new Page()->setIsPublished(true);
        $repository = $this->createStub(PageRepository::class);
        $repository->method('findOneByIdWithBlocks')->willReturn($page);

        $this->assertSame($page, $this->extension($repository)->getPage(42));
    }

    // The slider's render is shared by every visitor: a draft, a trashed page or one kept for members gives it nothing to show
    public function testGetPageReturnsAPublicPageAlone(): void
    {
        foreach ([new Page(), new Page()->setIsPublished(true)->setIsDeleted(true), new Page()->setIsPublished(true)->setIsMembersOnly(true)] as $page) {
            $repository = $this->createStub(PageRepository::class);
            $repository->method('findOneByIdWithBlocks')->willReturn($page);

            $this->assertNull($this->extension($repository, authenticated: true)->getPage(42));
        }
    }

    // Legal pages are resolved by delegating the given legal_model identifiers to the repository
    public function testGetLegalPagesDelegatesToRepository(): void
    {
        $pages = [new Page()];
        $repository = $this->createStub(PageRepository::class);
        $repository->method('findByLegalModels')->willReturn($pages);

        $this->assertSame($pages, $this->extension($repository)->getLegalPages(['france/cookies']));
    }

    // A legal page kept for members is left out of the "About" menu for an anonymous visitor, as a menu link to it is
    public function testGetLegalPagesLeavesMembersOnlyPagesOutForAnAnonymousVisitor(): void
    {
        $open = new Page()->setSlug('mentions-legales');
        $kept = new Page()->setSlug('cgv')->setIsMembersOnly(true);
        $repository = $this->createStub(PageRepository::class);
        $repository->method('findByLegalModels')->willReturn([$kept, $open]);

        $this->assertSame([$open], $this->extension($repository)->getLegalPages());
        $this->assertSame([$kept, $open], $this->extension($repository, authenticated: true)->getLegalPages());
    }

    // The "About" menu draws each page as a link: their titles are announced together, those left out not being read
    public function testGetLegalPagesAnnouncesTheTitlesOfThePagesItReturns(): void
    {
        $open = new Page()->setSlug('mentions-legales');
        $repository = $this->createStub(PageRepository::class);
        $repository->method('findByLegalModels')->willReturn([new Page()->setIsMembersOnly(true), $open]);
        $pageTranslator = $this->createMock(PageTranslator::class);
        $pageTranslator->expects($this->once())->method('defer')->with([$open]);

        $this->extension($repository, pageTranslator: $pageTranslator)->getLegalPages();
    }

    // The models name their annexes inside a render cached once for everyone: a page kept for members stays out of it, whoever opened it first
    public function testGetLegalPagesWithModelsAlwaysLeavesMembersOnlyPagesOut(): void
    {
        $open = new Page()->setSlug('mentions-legales');
        $kept = new Page()->setSlug('cgv')->setIsMembersOnly(true);
        $repository = $this->createStub(PageRepository::class);
        $repository->method('findByLegalModels')->willReturn([$kept, $open]);

        $this->assertSame([$open], $this->extension($repository, authenticated: true)->getLegalPages(['france/legal-notice']));
    }

    // No model given asks for every one the site can carry, in the importer's display order - the installed app's "About" menu
    public function testGetLegalPagesWithoutModelsAsksForEveryModelInDisplayOrder(): void
    {
        $importer = $this->createStub(DefaultPagesImporter::class);
        $importer->method('getLegalPageSlugsByModel')->willReturn(['france/legal-notice' => 'mentions-legales', 'france/cookies' => 'cookies']);
        $repository = $this->createMock(PageRepository::class);
        $repository->expects($this->once())->method('findByLegalModels')->with(['france/legal-notice', 'france/cookies'])->willReturn([]);

        $this->assertSame([], $this->extension($repository, null, $importer)->getLegalPages());
    }

    // Links to the real Page carrying a "form" Block pointing at "register"/"reset_password_request", instead of the bare/generic route
    public function testGetPageForFormBlockDelegatesToRepository(): void
    {
        $page = new Page();
        $repository = $this->createMock(PageRepository::class);
        $repository->expects($this->once())->method('findOneByFormBlockName')->with('register')->willReturn($page);

        $this->assertSame($page, $this->extension($repository)->getPageForFormBlock('register'));
    }

    // No Page carries a "form" Block for that name (e.g. the admin removed it) - the caller falls back to the bare route
    public function testGetPageForFormBlockReturnsNullWhenNoPageCarriesIt(): void
    {
        $repository = $this->createStub(PageRepository::class);
        $repository->method('findOneByFormBlockName')->willReturn(null);

        $this->assertNull($this->extension($repository)->getPageForFormBlock('reset_password_request'));
    }
}

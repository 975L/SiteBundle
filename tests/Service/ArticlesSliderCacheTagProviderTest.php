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
use c975L\SiteBundle\Service\ArticlesSliderCacheTagProvider;
use c975L\UiBundle\Entity\Block;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;

class ArticlesSliderCacheTagProviderTest extends TestCase
{
    use ClockSensitiveTrait;

    public function testResolverReturnsPageTagForTheReferencedPage(): void
    {
        $block = new Block()->setKind('articles_slider')->setData(['pageId' => 5]);

        $this->assertSame(['page_5'], $this->resolver(new Block()->setKind('article'))($block));
    }

    public function testResolverReturnsEmptyArrayWhenNoPageIdIsSet(): void
    {
        $block = new Block()->setKind('articles_slider')->setData([]);

        $this->assertSame([], $this->resolver()($block));
    }

    // An article waiting for a date has no save to empty the slider's entry when it comes, so the slider is not cached meanwhile
    public function testResolverVetoesTheCacheWhileAnArticleWaitsForADate(): void
    {
        self::mockTime('2026-12-22 10:00');
        $block = new Block()->setKind('articles_slider')->setData(['pageId' => 5]);

        $this->assertNull($this->resolver(new Block()->setKind('article')->setShowFrom(new \DateTimeImmutable('2026-12-25 08:00')))($block));
        $this->assertSame(['page_5'], $this->resolver(new Block()->setKind('article')->setShowUntil(new \DateTimeImmutable('2026-12-01 00:00')))($block));
        $this->assertSame(['page_5'], $this->resolver(new Block()->setKind('text')->setShowFrom(new \DateTimeImmutable('2026-12-25 08:00')))($block));
        $this->assertSame(['page_5'], $this->resolver(new Block()->setKind('article')->setHidden(true)->setShowFrom(new \DateTimeImmutable('2026-12-25 08:00')))($block));
    }

    // The articles_slider resolver, page 5 holding the blocks given
    private function resolver(Block ...$blocks): callable
    {
        $page = new Page();
        foreach ($blocks as $block) {
            $page->addBlock($block);
        }
        $repository = $this->createStub(PageRepository::class);
        $repository->method('findOneByIdWithBlocks')->willReturn($page);

        return new ArticlesSliderCacheTagProvider($repository)->getCacheTagResolvers()['articles_slider'];
    }
}

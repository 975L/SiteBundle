<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Service;

use c975L\SiteBundle\Repository\PageRepository;
use c975L\UiBundle\Contract\BlockCacheTagProviderInterface;
use c975L\UiBundle\Entity\Block;

use function Symfony\Component\Clock\now;

// articles_slider resolves another Page's own "article" blocks live at render time (see ArticlesSlider.html.twig/site_page()) - tagging its cache entry with "page_{id}" lets ArticleBlockCacheInvalidationListener invalidate it whenever that page's articles change, something BlockCacheInvalidationListener alone can't do (it only knows about the directly changed Block/Media, not blocks elsewhere referencing it)
class ArticlesSliderCacheTagProvider implements BlockCacheTagProviderInterface
{
    public function __construct(
        private readonly PageRepository $pageRepository,
    ) {
    }

    // The slider's entry carries the page's tag, and is not kept at all while one of its articles waits for a date to appear or disappear at, no save telling the entry when
    public function getCacheTagResolvers(): array
    {
        return [
            'articles_slider' => function (Block $block): ?array {
                $pageId = $block->getData()['pageId'] ?? null;
                if (null === $pageId) {
                    return [];
                }

                return $this->hasScheduledArticle((int) $pageId) ? null : ['page_' . $pageId];
            },
        ];
    }

    // Whether an article of the page, not set aside, has a date still to come
    private function hasScheduledArticle(int $pageId): bool
    {
        $now = now();
        foreach ($this->pageRepository->findOneByIdWithBlocks($pageId)?->getBlocks() ?? [] as $block) {
            if ('article' === $block->getKind() && !$block->isHidden() && null !== $block->nextSwitchAfter($now)) {
                return true;
            }
        }

        return false;
    }
}

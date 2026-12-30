<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Management;

use c975L\SiteBundle\Controller\Management\PageCrudController;
use c975L\SiteBundle\Entity\Page;
use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Service\BlockFocusUrl;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;

// Traces rendered HTML back to its Block, best-effort: anonymous markup has no block id, so null falls back to the page url
class PageBlockLocator
{
    // Below this, a needle is too generic to substring-match on and is only ever used as an exact match
    private const int MIN_LOOSE_NEEDLE_LENGTH = 4;

    // Each block's own data as a searchable string, keyed by object id (see haystack())
    private array $haystacks = [];

    public function __construct(
        private readonly AdminUrlGeneratorInterface $adminUrlGenerator,
    ) {
    }

    // Returns label and editUrl of the block holding the image at $src, or null; language is null for the writing one
    public function locateImage(Page $page, string $src, ?string $contentLocale = null): ?array
    {
        $needle = $this->basename($src);
        if ('' === $needle) {
            return null;
        }

        foreach ($this->blocksOf($page) as $block) {
            foreach ($block->getMedias() as $media) {
                if ($this->matchesFilename($needle, $media->getFilename()) || $this->matchesFilename($needle, $this->basename((string) $media->getUrl()))) {
                    return $this->describe($page, $block, $contentLocale);
                }
            }

            // Also matches images written into block data, with a length floor so a generic "cv.png" does not claim a block
            if (\strlen($needle) >= self::MIN_LOOSE_NEEDLE_LENGTH && str_contains($this->haystack($block), $needle)) {
                return $this->describe($page, $block, $contentLocale);
            }
        }

        return null;
    }

    // Returns label and editUrl of the block linking to $href, or null for menu, footer or template links
    public function locateLink(Page $page, string $href, ?string $contentLocale = null): ?array
    {
        $path = (string) (parse_url($href, \PHP_URL_PATH) ?: $href);
        // Both the path as written and its last segment: a block's data usually stores the full target ("/pages/contact/"), but a link field pointing at another page can hold just that page's slug
        $needles = array_filter([$path, trim($path, '/'), $this->basename($path)], fn (string $needle) => '' !== $needle);

        foreach ($this->blocksOf($page) as $block) {
            $haystack = $this->haystack($block);
            foreach ($needles as $needle) {
                if (\strlen($needle) >= self::MIN_LOOSE_NEEDLE_LENGTH && str_contains($haystack, $needle)) {
                    return $this->describe($page, $block, $contentLocale);
                }
            }
        }

        return null;
    }

    // A block's slots are rendered inside their parent but edited as rows of their own, so a nested block is worth focusing directly rather than pointing at its parent
    private function blocksOf(Page $page): \Generator
    {
        foreach ($page->getBlocks() as $block) {
            yield from $this->withSlots($block);
        }
    }

    private function withSlots(Block $block): \Generator
    {
        yield $block;

        foreach ($block->getSlots() as $slot) {
            yield from $this->withSlots($slot);
        }
    }

    // Compares the src's basename with the stored name, then its stem as a prefix, as the src carries a directory, a query and a size suffix
    private function matchesFilename(string $needle, ?string $filename): bool
    {
        if (null === $filename || '' === $filename) {
            return false;
        }

        if ($needle === $filename) {
            return true;
        }

        $stem = pathinfo($filename, \PATHINFO_FILENAME);
        if (\strlen($stem) < self::MIN_LOOSE_NEEDLE_LENGTH || !str_starts_with($needle, $stem)) {
            return false;
        }

        // Requires a separator after the stem, else "photo-1" would also claim "photo-11.webp" variants
        $rest = substr($needle, \strlen($stem));

        return '' === $rest || 1 !== preg_match('/^[a-z0-9]/i', $rest);
    }

    // Block text as one searchable string with unescaped slashes, encoded once per block since pages are rescanned often
    private function haystack(Block $block): string
    {
        return $this->haystacks[spl_object_id($block)] ??= (string) json_encode($block->getData(), \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE);
    }

    private function basename(string $url): string
    {
        $path = (string) (parse_url($url, \PHP_URL_PATH) ?: $url);

        return rawurldecode(basename($path));
    }

    private function describe(Page $page, Block $block, ?string $contentLocale): array
    {
        $parameters = null === $contentLocale ? [] : [PageCrudController::CONTENT_LOCALE_PARAM => $contentLocale];

        return [
            'label' => (string) $block,
            'editUrl' => BlockFocusUrl::build($this->adminUrlGenerator, PageCrudController::class, $page->getId(), $block, $parameters),
        ];
    }
}

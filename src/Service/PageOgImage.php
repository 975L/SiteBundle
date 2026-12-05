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
use c975L\UiBundle\Management\BlockDataImporter;
use Doctrine\ORM\EntityManagerInterface;

// A page's share image replaced by an import or by an agent: Page::$ogImage is owned by the page alone, with no listener to orphan-remove it, so the one it held is dropped by hand once its replacement is known
class PageOgImage
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly BlockDataImporter $blockDataImporter,
    ) {
    }

    // The image $ogImageData describes (see BlockDataImporter::buildOgImage()) set on the page, none clearing it - false when its file is refused, the current image left in place
    /** @param ?array<string, mixed> $ogImageData */
    public function replace(Page $page, ?array $ogImageData, ?string $filesDir): bool
    {
        $ogImage = null;
        if (null !== $ogImageData) {
            $ogImage = $this->blockDataImporter->buildOgImage($ogImageData, $filesDir);
            if (null === $ogImage) {
                return false;
            }
        }

        $existing = $page->getOgImage();
        if (null !== $existing) {
            $this->em->remove($existing);
        }

        if (null !== $ogImage) {
            $this->em->persist($ogImage);
        }
        $page->setOgImage($ogImage);

        return true;
    }
}

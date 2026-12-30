<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Management;

use c975L\ConfigBundle\Management\ExportProviderInterface;
use c975L\SiteBundle\Repository\PageRepository;
use c975L\SiteBundle\Service\PageTranslator;
use c975L\UiBundle\Management\BlockDataExporter;

// Serializes pages with blocks, translations and Media for ContentExporter, shared by selection and full export
class PageExportProvider implements ExportProviderInterface
{
    public function __construct(
        private readonly PageRepository $pageRepository,
        private readonly BlockDataExporter $blockDataExporter,
    ) {
    }

    public function getKind(): string
    {
        return PageImportProvider::KIND;
    }

    // Drafts are included too (unlike PageRepository::findAllOrdered(), built for public display) - a prod sync shouldn't silently drop work in progress
    public function exportAll(): array
    {
        return $this->serialize($this->pageRepository->findBy(['isDeleted' => false]));
    }

    // @param iterable<Page> $pages
    public function serialize(iterable $pages): array
    {
        $files = [];
        $items = [];
        foreach ($pages as $page) {
            $ogImage = $page->getOgImage();

            // An empty 'translations' stays in the zip: the import replaces an existing page's translations, so a page without any must say so
            $items[] = $this->blockDataExporter->withTranslations([
                'title' => $page->getTitle(),
                'slug' => $page->getSlug(),
                'changeFrequency' => $page->getChangeFrequency(),
                'priority' => $page->getPriority(),
                'isPublished' => $page->isPublished(),
                'isIndexable' => $page->isIndexable(),
                'isMembersOnly' => $page->isMembersOnly(),
                'summarySocialNetwork' => $page->getSummarySocialNetwork(),
                'options' => $page->getOptions(),
                'ogImage' => null !== $ogImage ? $this->blockDataExporter->exportMedia($ogImage, $files) : null,
                'blocks' => $this->blockDataExporter->exportBlocks($page->getBlocks(), $files),
                'translations' => [],
            ], PageTranslator::OWNER, $page->getId());
        }

        return ['items' => $items, 'files' => $files];
    }
}

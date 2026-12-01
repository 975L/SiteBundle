<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Service;

use c975L\ConfigBundle\Entity\Redirect;
use c975L\ConfigBundle\Repository\RedirectRepository;
use c975L\SiteBundle\Entity\Page;
use c975L\SiteBundle\Repository\PageRepository;
use Doctrine\ORM\EntityManagerInterface;

// The recycle bin of the pages, shared by their screen and the MCP tools: a page put there unpublished, restored on the slug it had when still free, removed for good with every url it answered left answering 410
class PageTrash
{
    public function __construct(
        private readonly PageSlugs $pageSlugs,
        private readonly RedirectRepository $redirectRepository,
        private readonly PageRepository $pageRepository,
    ) {
    }

    // A page put in the bin, unpublished on the way
    public function trash(EntityManagerInterface $entityManager, Page $page): void
    {
        $page->setIsDeleted(true)->setIsPublished(false)->setModification(new \DateTimeImmutable());
        $entityManager->flush();
    }

    // A page brought back, on its archived slug when no other page took it meanwhile; false when it was taken, the page keeping the one it has
    public function restore(EntityManagerInterface $entityManager, Page $page): bool
    {
        $archivedSlug = $page->getArchivedSlug();
        $slugBack = true;
        if (null !== $archivedSlug) {
            $slugBack = null === $this->pageRepository->findOneBy(['slug' => $archivedSlug]);
            if ($slugBack) {
                $page->setSlug($archivedSlug);
            }
            $page->setArchivedSlug(null);
        }
        $page->setIsDeleted(false)->setModification(new \DateTimeImmutable());
        $entityManager->flush();

        return $slugBack;
    }

    // A page removed for good, every url it answered, its languages' included, left answering 410
    public function purge(EntityManagerInterface $entityManager, Page $page): void
    {
        foreach ($this->pageSlugs->paths($page, (string) $page->getSlug()) as $path) {
            $this->markGone($entityManager, $page, $path);
        }
        $entityManager->remove($page);
        $entityManager->flush();
    }

    // Redirects pointing at the path turned into "gone" rows, and a "gone" row written for it unless an admin covered it already; the home page's path never declared gone
    private function markGone(EntityManagerInterface $entityManager, Page $page, string $path): void
    {
        foreach ($this->redirectRepository->findByToUrl($path) as $redirect) {
            $redirect->setGone(true)->setToUrl(null);
        }
        if ('home' !== $page->getSlug() && null === $this->redirectRepository->findOneByFromPath($path)) {
            $entityManager->persist(new Redirect()->setFromPath($path)->setGone(true));
        }
    }
}

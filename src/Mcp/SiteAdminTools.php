<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Mcp;

use c975L\ConfigBundle\Mcp\McpGuard;
use c975L\ConfigBundle\Mcp\McpTool;
use c975L\SiteBundle\Entity\CollectionGroup;
use c975L\SiteBundle\Entity\CollectionItem;
use c975L\SiteBundle\Entity\Menu;
use c975L\SiteBundle\Entity\Page;
use c975L\SiteBundle\Repository\CollectionGroupRepository;
use c975L\SiteBundle\Repository\MenuRepository;
use c975L\SiteBundle\Repository\PageRepository;
use c975L\SiteBundle\Service\MenuLocations;
use c975L\SiteBundle\Service\PageOgImage;
use c975L\SiteBundle\Service\PageSlugs;
use c975L\SiteBundle\Service\PageTrash;
use c975L\UiBundle\Service\UniqueSlug;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\String\Slugger\SluggerInterface;

// The rest of the site's screens: a page's indexing, display and share image written by an editor, publishing it, opening it to members only and the recycle bin an administrator's; the menus of each location and their style, the collections and their items' order for an editor, deleting one an administrator's
class SiteAdminTools
{
    // How often a page changes, as the sitemap names it
    private const array FREQUENCIES = ['always', 'hourly', 'daily', 'weekly', 'monthly', 'yearly', 'never'];

    public function __construct(
        private readonly McpGuard $guard,
        private readonly PageRepository $pageRepository,
        private readonly PageSlugs $pageSlugs,
        private readonly PageTrash $pageTrash,
        private readonly MenuRepository $menuRepository,
        private readonly MenuLocations $menuLocations,
        private readonly CollectionGroupRepository $collectionRepository,
        private readonly SluggerInterface $slugger,
        private readonly EntityManagerInterface $entityManager,
        private readonly PageOgImage $pageOgImage,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
    ) {
    }

    /** @return iterable<McpTool> */
    public function getMcpTools(): iterable
    {
        yield new McpTool('site_page_settings', 'Page settings', 'Changes only what is given of a page: indexable by search engines, title displayed, sitemap change frequency and priority (0 to 10), social network summary.', $this->settings(...), true);
        yield new McpTool('site_page_og_image', 'Page share image', 'Sets the image social networks show for a page, copied from the picture of a collection item (a JPEG, PNG or WebP under 2 MB), or removes it when no item is given; the page then shares the site\'s default image.', $this->ogImage(...), true);
        yield new McpTool('site_page_publish', 'Publish a page', 'For an administrator: publishes a page or takes it back to a draft, and opens it to members only or to everyone. A draft it publishes is indexed by search engines and listed in the sitemap, unless indexable is false.', $this->publish(...), true);
        yield new McpTool('site_page_trashed', 'Recycle bin', 'For an administrator: the pages in the recycle bin.', $this->trashed(...));
        yield new McpTool('site_page_trash', 'Put a page in the bin', 'For an administrator: puts a page in the recycle bin, unpublished, its url answering 410 until restored.', $this->toBin(...), true, true);
        yield new McpTool('site_page_restore', 'Restore a page', 'For an administrator: brings a page of the bin back, on its slug when still free, unpublished.', $this->restore(...), true);
        yield new McpTool('site_page_purge', 'Delete a page for good', 'For an administrator: removes a page of the bin for good, every url it answered left answering 410.', $this->purge(...), true, true);
        yield new McpTool('site_menus', 'Menus', 'The menu locations of the site, each with its menu when created and its style; a menu\'s links are blocks, composed with the ui_block tools (owner type menu).', $this->menus(...));
        yield new McpTool('site_menu_save', 'Save a menu', 'Creates the menu of a location if it has none, and sets its style: inline, block or columns.', $this->saveMenu(...), true);
        yield new McpTool('site_collection_save', 'Save a collection', 'Adds a collection with its name, its slug kept unique, or renames one, its slug kept.', $this->saveCollection(...), true);
        yield new McpTool('site_collection_item_move', 'Move a collection item', 'Puts an item at a rank of its collection, the others moving around it.', $this->moveItem(...), true);
        yield new McpTool('site_collection_delete', 'Delete a collection or an item', 'For an administrator: deletes a collection with its items, or one item; a collection block pointing at a deleted collection shows nothing.', $this->delete(...), true, true);
    }

    // A page's indexing and display settings, only those given
    /**
     * @param int     $page            id of the page
     * @param ?bool   $indexable       whether search engines index it
     * @param ?bool   $titleDisplayed  whether its title shows above its blocks
     * @param ?string $changeFrequency always, hourly, daily, weekly, monthly, yearly or never
     * @param ?int    $priority        its priority in the sitemap, 0 to 10
     * @param ?string $summary         the summary social networks show, empty to clear it
     *
     * @return array{id: ?int}
     */
    public function settings(int $page, ?bool $indexable = null, ?bool $titleDisplayed = null, ?string $changeFrequency = null, ?int $priority = null, ?string $summary = null): array
    {
        $found = $this->page($page, 'site-role-editor');
        if (null !== $changeFrequency && !\in_array($changeFrequency, self::FREQUENCIES, true)) {
            throw new ToolCallException(sprintf('The change frequency is one of %s.', implode(', ', self::FREQUENCIES)));
        }
        $found->setIsIndexable($indexable ?? $found->isIndexable())->setIsTitleDisplayed($titleDisplayed ?? $found->isTitleDisplayed());
        $found->setChangeFrequency($changeFrequency ?? $found->getChangeFrequency())->setPriority($priority ?? $found->getPriority());
        if (null !== $summary) {
            $found->setSummarySocialNetwork('' === trim($summary) ? null : trim($summary));
        }

        return $this->save($found);
    }

    // A page's share image copied from a collection item's picture, each keeping its own file, none removing it
    /**
     * @param int  $page id of the page
     * @param ?int $item id of the collection item whose picture becomes the share image, none to remove it
     *
     * @return array{id: ?int, ogImage: ?string}
     */
    public function ogImage(int $page, ?int $item = null): array
    {
        $found = $this->page($page, 'site-role-editor');
        $source = null === $item ? null : $this->itemPicture($item);
        if (!$this->pageOgImage->replace($found, $source, $this->projectDir . '/public')) {
            throw new ToolCallException(sprintf('The picture of the collection item %d may not be a share image: a JPEG, PNG or WebP under 2 MB.', $item));
        }

        return $this->save($found) + ['ogImage' => $found->getOgImage()?->getFilename()];
    }

    // A collection item's picture as BlockDataImporter::buildMedia() reads it, refused when the item has none or its file is missing
    /** @return array{file: string, alt: ?string} */
    private function itemPicture(int $item): array
    {
        $found = $this->entityManager->find(CollectionItem::class, $item) ?? throw new ToolCallException(sprintf('No collection item %d.', $item));
        $filename = (string) $found->getFilename();
        if ('' === $filename || !is_file($this->projectDir . '/public/' . $filename)) {
            throw new ToolCallException(sprintf('The collection item %d has no picture.', $item));
        }

        return ['file' => $filename, 'alt' => $found->getTitle()];
    }

    // A page published or taken back to a draft, opened to members only or to everyone, a draft going online indexed unless told otherwise, its slug and redirects settled as its screen does
    /**
     * @param int   $page        id of the page
     * @param ?bool $published   true to publish it, false to take it back to a draft
     * @param ?bool $membersOnly true to show it to signed-in members only
     * @param ?bool $indexable   false to keep it out of search engines, a draft being published indexed without it
     *
     * @return array{id: ?int, published: bool, indexable: bool}
     */
    public function publish(int $page, ?bool $published = null, ?bool $membersOnly = null, ?bool $indexable = null): array
    {
        $found = $this->page($page, 'site-role-admin');

        // A draft always reads as not indexable (see Page::unreferenceWhenUnpublished()), so its own value says nothing of what was wanted
        $found->setIsIndexable($indexable ?? (!$found->isPublished() || $found->isIndexable()));
        $found->setIsPublished($published ?? $found->isPublished())->setIsMembersOnly($membersOnly ?? $found->isMembersOnly());
        $found->unreferenceWhenUnpublished();
        $this->pageSlugs->prepareUpdate($this->entityManager, $found);

        return $this->save($found) + ['published' => $found->isPublished(), 'indexable' => $found->isIndexable()];
    }

    // The pages in the recycle bin
    /** @return list<array{id: ?int, title: ?string}> */
    public function trashed(): array
    {
        $this->guard->role('site-role-admin', 'Only an administrator works on the recycle bin.');

        return array_map(static fn (Page $page): array => ['id' => $page->getId(), 'title' => $page->getTitle()], $this->pageRepository->findBy(['isDeleted' => true], ['modification' => 'DESC']));
    }

    // A page put in the bin through its screen's own service
    /**
     * @param int $page id of the page
     *
     * @return array{id: int}
     */
    public function toBin(int $page): array
    {
        $this->pageTrash->trash($this->entityManager, $this->page($page, 'site-role-admin'));

        return ['id' => $page];
    }

    // A page of the bin brought back
    /**
     * @param int $page id of the page in the bin
     *
     * @return array{id: int, slugRestored: bool}
     */
    public function restore(int $page): array
    {
        return ['id' => $page, 'slugRestored' => $this->pageTrash->restore($this->entityManager, $this->page($page, 'site-role-admin', true))];
    }

    // A page of the bin removed for good
    /**
     * @param int $page id of the page in the bin
     *
     * @return array{id: int}
     */
    public function purge(int $page): array
    {
        $this->pageTrash->purge($this->entityManager, $this->page($page, 'site-role-admin', true));

        return ['id' => $page];
    }

    // The menu locations with their menus
    /** @return list<array{location: string, label: string, menu: ?int, style: ?string}> */
    public function menus(): array
    {
        $this->editor();
        $menus = [];
        foreach ($this->menuLocations->all() as $location => $label) {
            $menu = $this->menuRepository->findOneByLocation($location);
            $menus[] = ['location' => $location, 'label' => $label, 'menu' => $menu?->getId(), 'style' => $menu?->getStyle()];
        }

        return $menus;
    }

    // The menu of a location created when missing, its style set when given
    /**
     * @param string  $location a location site_menus lists
     * @param ?string $style    inline, block or columns
     *
     * @return array{menu: ?int, style: ?string}
     */
    public function saveMenu(string $location, ?string $style = null): array
    {
        $this->editor();
        if (!$this->menuLocations->has($location)) {
            throw new ToolCallException('Unknown location: read site_menus.');
        }
        $menu = $this->menuRepository->findOneByLocation($location);
        if (null === $menu) {
            $menu = new Menu()->setLocation($location);
            $this->entityManager->persist($menu);
        }
        if (null !== $style) {
            $menu->setStyle(\in_array($style, [Menu::STYLE_INLINE, Menu::STYLE_BLOCK, Menu::STYLE_COLUMNS], true) ? $style : throw new ToolCallException('The style is inline, block or columns.'));
        }
        $this->guard->valid($menu);
        $this->entityManager->flush();

        return ['menu' => $menu->getId(), 'style' => $menu->getStyle()];
    }

    // A collection added with a unique slug, or renamed, its slug kept
    /**
     * @param string $name       its name
     * @param ?int   $collection id of the collection renamed, none to add one
     *
     * @return array{id: ?int, slug: ?string}
     */
    public function saveCollection(string $name, ?int $collection = null): array
    {
        $this->editor();
        if ('' === trim($name)) {
            throw new ToolCallException('The name is empty.');
        }
        $group = null === $collection ? null : $this->collection($collection);
        if (null === $group) {
            $group = new CollectionGroup()->setSlug(UniqueSlug::build($this->slugger, trim($name), fn (string $candidate): bool => null !== $this->collectionRepository->findOneBySlug($candidate)));
            $this->entityManager->persist($group);
        }
        $group->setName(trim($name));
        $this->guard->valid($group);
        $this->entityManager->flush();

        return ['id' => $group->getId(), 'slug' => $group->getSlug()];
    }

    // An item put at a rank of its collection, the others renumbered around it
    /**
     * @param int $item     id of the item
     * @param int $position its rank from 0
     *
     * @return array{id: int, position: int}
     */
    public function moveItem(int $item, int $position): array
    {
        $this->editor();
        $found = $this->entityManager->find(CollectionItem::class, $item) ?? throw new ToolCallException(sprintf('No collection item %d.', $item));
        $siblings = array_values(array_filter($this->entityManager->getRepository(CollectionItem::class)->findBy(['collectionGroup' => $found->getCollectionGroup()], ['position' => 'ASC']), static fn (CollectionItem $sibling): bool => $sibling !== $found));
        array_splice($siblings, max(0, min($position, \count($siblings))), 0, [$found]);
        foreach ($siblings as $rank => $sibling) {
            $sibling->setPosition($rank);
        }
        $this->entityManager->flush();

        return ['id' => $item, 'position' => $found->getPosition()];
    }

    // A collection deleted with its items, or one item
    /**
     * @param string $kind collection or item
     * @param int    $id   id of the collection or item
     *
     * @return array{id: int}
     */
    public function delete(string $kind, int $id): array
    {
        $this->guard->role('site-role-admin', 'Only an administrator deletes a collection or an item.');
        if ('item' === $kind) {
            $this->entityManager->remove($this->entityManager->find(CollectionItem::class, $id) ?? throw new ToolCallException(sprintf('No collection item %d.', $id)));
        } elseif ('collection' === $kind) {
            $group = $this->collection($id);
            foreach ($this->entityManager->getRepository(CollectionItem::class)->findBy(['collectionGroup' => $group]) as $item) {
                $this->entityManager->remove($item);
            }
            $this->entityManager->remove($group);
        } else {
            throw new ToolCallException('The kind is collection or item.');
        }
        $this->entityManager->flush();

        return ['id' => $id];
    }

    // The menus and the collections are the editor's, as on their screens
    private function editor(): void
    {
        $this->guard->role('site-role-editor', 'This account may not work on the site\'s pages, menus and collections.');
    }

    // A page by its id, in the bin or out of it as asked, refused unless the account holds the role named
    private function page(int $id, string $roleKey, bool $trashed = false): Page
    {
        $this->guard->role($roleKey, 'site-role-admin' === $roleKey ? 'Only an administrator publishes or deletes a page.' : 'This account may not work on the site\'s pages, menus and collections.');
        $page = $this->pageRepository->find($id);
        if (!$page instanceof Page || $page->isDeleted() !== $trashed) {
            throw new ToolCallException(sprintf('No page %d%s.', $id, $trashed ? ' in the recycle bin' : ''));
        }

        return $page;
    }

    // A collection by its id
    private function collection(int $id): CollectionGroup
    {
        return $this->collectionRepository->find($id) ?? throw new ToolCallException(sprintf('No collection %d.', $id));
    }

    // A page checked and saved, its modification stamped
    /** @return array{id: ?int} */
    private function save(Page $page): array
    {
        $page->setModification(new \DateTimeImmutable());
        $this->guard->valid($page);
        $this->entityManager->flush();

        return ['id' => $page->getId()];
    }
}

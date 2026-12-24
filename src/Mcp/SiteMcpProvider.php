<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Mcp;

use c975L\ConfigBundle\Mcp\McpTool;
use c975L\ConfigBundle\Mcp\McpToolProviderInterface;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\SiteBundle\Entity\Page;
use c975L\SiteBundle\Repository\PageRepository;
use c975L\SiteBundle\Service\PagePublicUrlResolver;
use c975L\SiteBundle\Service\PageSlugs;
use c975L\SiteBundle\Service\PageTranslator;
use c975L\UiBundle\Service\BlockTextCollector;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;
use Psr\Clock\ClockInterface;

// The site's pages on the site's MCP endpoint, for an account that edits them on the back office: listed, read with the texts of their blocks, a draft added and its title and description written with the slugs and redirects the back office writes (see PageSlugs), publishing left to a human - the collections' tools joined from SiteCollectionTools
class SiteMcpProvider implements McpToolProviderInterface
{
    // Pages a list gives at most
    public const int LIMIT = 50;

    // Page::$title is VARCHAR(100)
    private const int TITLE_LENGTH = 100;

    // The words a translation covers, by the name the tools give them, and the field PageTranslator stores each under
    private const array TRANSLATED = ['title' => 'title', 'description' => 'summarySocialNetwork'];

    public function __construct(
        private readonly PageRepository $pageRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly ConfigServiceInterface $configService,
        private readonly SiteMcpAccess $access,
        private readonly SiteCollectionTools $collectionTools,
        private readonly ClockInterface $clock,
        private readonly PageSlugs $pageSlugs,
        private readonly PagePublicUrlResolver $pagePublicUrlResolver,
        private readonly BlockTextCollector $blockTextCollector,
        private readonly SiteAdminTools $adminTools,
        private readonly PageTranslator $pageTranslator,
    ) {
    }

    public function getMcpKey(): string
    {
        return 'site';
    }

    public function getMcpInstructions(): string
    {
        return 'Pages are the content of the site, made of blocks, read here in the language the site is written in; a page answers in another language once its title is written there (site_page_translate), its blocks translated with ui_block_translate. A page added by an agent is a draft, unpublished: its blocks are composed with the ui_block tools (owner type page), and an administrator publishes it (site_page_publish), search engines then indexing it unless indexable is false, opens it to members only or puts it in the recycle bin. An edit of a page already published shows on the site at once, a new title moving its address with a redirect. Collections hold ready-made items (title, description, link, image) shown by the collection blocks of the pages; items have no draft state, so an item added or edited by an agent shows at once; its order is set by site_collection_item_move, its image uploaded on the back office, and deleting a collection or an item is an administrator\'s. The menus of each location (site_menus) hold their links as blocks, composed with the ui_block tools (owner type menu).';
    }

    public function getMcpTools(): iterable
    {
        yield new McpTool('site_page_list', 'Pages', 'The pages whose title holds the search words, every page without them, drafts included, the latest modified first, with their public url once published.', $this->list(...));
        yield new McpTool('site_page_get', 'Page', 'A page: title, SEO description, status, public url once published, and the texts of its blocks.', $this->get(...));
        yield new McpTool('site_page_create', 'Add a draft page', 'Adds an unpublished page with its title and an optional SEO description, without blocks.', $this->create(...), true);
        yield new McpTool('site_page_translation', 'Page in another language', 'What a page says of itself in another language of the site: its title and SEO description, each with its source text and its translation, null where nobody wrote it; its blocks are read with ui_block_translation.', $this->translation(...));
        yield new McpTool('site_page_translate', 'Translate a page', 'Writes only the title or SEO description given of a page in another language of the site, an empty one removing it; the page answers at its url in that language once its title is written there, its blocks being translated with ui_block_translate.', $this->translate(...), true);
        yield new McpTool('site_page_edit', 'Write a page', 'Changes only the title or SEO description given of a page; a page already published shows the change at once, a new title renaming its slug as the back office does and redirecting its old url to the new one.', $this->edit(...), true);
        yield from $this->collectionTools->getMcpTools();
        yield from $this->adminTools->getMcpTools();
    }

    // The pages whose title holds the words, every one without them, the trash left aside
    /**
     * @param ?string $search words looked for in the titles
     *
     * @return list<array{id: ?int, title: ?string, slug: ?string, published: bool, indexable: bool, membersOnly: bool, url: ?string}>
     */
    public function list(?string $search = null): array
    {
        $this->access->guard('pages');
        $builder = $this->pageRepository->createQueryBuilder('p')
            ->andWhere('p.isDeleted = false')
            ->orderBy('p.modification', \SortDirection::Descending)
            ->setMaxResults(self::LIMIT);
        if ('' !== trim((string) $search)) {
            $builder->andWhere('p.title LIKE :words')->setParameter('words', '%' . addcslashes(trim((string) $search), '%_') . '%');
        }

        return array_map($this->summary(...), $builder->getQuery()->getResult());
    }

    // A page with its description and the texts of its blocks, slots included
    /**
     * @param int $page id of the page
     *
     * @return array{id: ?int, title: ?string, slug: ?string, published: bool, indexable: bool, membersOnly: bool, url: ?string, description: ?string, blocks: list<array{block: string, field: string, text: string}>}
     */
    public function get(int $page): array
    {
        $this->access->guard('pages');
        $found = $this->pageRepository->findOneByIdWithBlocks($page);
        if (!$found instanceof Page || $found->isDeleted()) {
            throw new ToolCallException(sprintf('No page %d.', $page));
        }

        $blocks = array_map(
            static fn (array $row): array => ['block' => $row['label'], 'field' => $row['field'], 'text' => $row['source']],
            $this->blockTextCollector->collect($found->getBlocks(), (string) $found->getTitle()),
        );

        return [...$this->summary($found), 'description' => $found->getSummarySocialNetwork(), 'blocks' => $blocks];
    }

    // A draft page added as the back office adds one, unpublished and members only when the site says so, its slug made from its title, kept unique and taken back from any redirect left on it
    /**
     * @param string  $title       title of the page
     * @param ?string $description its SEO description, also shown when the page is shared
     *
     * @return array{id: ?int, slug: ?string}
     */
    public function create(string $title, ?string $description = null): array
    {
        $this->access->guard('pages');
        $title = mb_substr(trim($title), 0, self::TITLE_LENGTH);
        if ('' === $title) {
            throw new ToolCallException('The title is empty.');
        }
        $now = $this->clock->now();
        $page = new Page()
            ->setTitle($title)
            ->setSlug($title)
            ->setSummarySocialNetwork('' === trim((string) $description) ? null : trim((string) $description))
            ->setIsMembersOnly($this->configService->getBool($this->configService->get('site-pages-members-only')))
            ->setCreation($now)
            ->setModification($now)
            ->setUser($this->access->user());
        $this->pageSlugs->prepareNew($this->entityManager, $page);
        if ('' === $page->getSlug()) {
            throw new ToolCallException('The title gives no slug.');
        }
        $this->entityManager->persist($page);
        $this->entityManager->flush();

        return ['id' => $page->getId(), 'slug' => $page->getSlug()];
    }

    // A page's title or description changed, only those given, an empty description clearing it - a new title moving the slug and redirecting a published page's old urls, as the back office does
    /**
     * @param int     $page        id of the page
     * @param ?string $title       new title
     * @param ?string $description new SEO description, empty to clear it
     *
     * @return array{id: ?int, slug: ?string}
     */
    public function edit(int $page, ?string $title = null, ?string $description = null): array
    {
        $this->access->guard('pages');
        $found = $this->pageRepository->find($page);
        if (!$found instanceof Page || $found->isDeleted()) {
            throw new ToolCallException(sprintf('No page %d.', $page));
        }
        if ('' !== trim((string) $title)) {
            $found->setTitle(mb_substr(trim((string) $title), 0, self::TITLE_LENGTH));
        }
        if (null !== $description) {
            $found->setSummarySocialNetwork('' === trim($description) ? null : trim($description));
        }
        $user = $this->access->user();
        if (null !== $user) {
            $found->setUser($user);
        }
        $this->pageSlugs->prepareUpdate($this->entityManager, $found);
        if ('' === $found->getSlug()) {
            throw new ToolCallException('The title gives no slug.');
        }
        $found->setModification($this->clock->now());
        $this->entityManager->flush();

        return ['id' => $found->getId(), 'slug' => $found->getSlug()];
    }

    // A page's title and description in a language, beside the text they translate
    /**
     * @param int    $page   id of the page
     * @param string $locale a language of the site other than the one it is written in
     *
     * @return array{id: ?int, locale: string, fields: array<string, array{source: ?string, translation: ?string}>}
     */
    public function translation(int $page, string $locale): array
    {
        $found = $this->translatablePage($page, $locale);
        $written = $this->pageTranslator->all($found)[$locale] ?? [];
        $source = ['title' => $found->getTitle(), 'description' => $found->getSummarySocialNetwork()];
        $fields = [];
        foreach (self::TRANSLATED as $field => $stored) {
            $fields[$field] = ['source' => $source[$field], 'translation' => $written[$stored] ?? null];
        }

        return ['id' => $found->getId(), 'locale' => $locale, 'fields' => $fields];
    }

    // A page's title or description written in a language, only those given, an empty one removing it; a title written there opens the page's url in that language
    /**
     * @param int     $page        id of the page
     * @param string  $locale      a language of the site other than the one it is written in
     * @param ?string $title       its title in that language, empty to remove it
     * @param ?string $description its SEO description in that language, empty to remove it
     *
     * @return array{id: ?int, locale: string, fields: list<string>}
     */
    public function translate(int $page, string $locale, ?string $title = null, ?string $description = null): array
    {
        $found = $this->translatablePage($page, $locale);
        $values = array_filter(['title' => null === $title ? null : mb_substr(trim($title), 0, self::TITLE_LENGTH), 'summarySocialNetwork' => null === $description ? null : trim($description)], static fn (?string $value): bool => null !== $value);
        if ([] === $values) {
            throw new ToolCallException('Nothing to write: give a title or a description.');
        }
        $this->pageTranslator->write($found, $locale, $values);

        return ['id' => $found->getId(), 'locale' => $locale, 'fields' => array_keys(array_intersect(self::TRANSLATED, array_keys($values)))];
    }

    // The page a translation is read or written of, in a language the site translates into
    private function translatablePage(int $page, string $locale): Page
    {
        $this->access->guard('pages');
        $found = $this->pageRepository->find($page);
        if (!$found instanceof Page || $found->isDeleted()) {
            throw new ToolCallException(sprintf('No page %d.', $page));
        }
        $locales = $this->pageTranslator->getTranslatableLocales();
        if (!\in_array($locale, $locales, true)) {
            throw new ToolCallException(sprintf('The site is not translated in "%s": %s.', $locale, [] === $locales ? 'it offers no other language' : implode(', ', $locales)));
        }

        return $found;
    }

    // A page in a list, its public url only once it is published
    /** @return array{id: ?int, title: ?string, slug: ?string, published: bool, indexable: bool, membersOnly: bool, url: ?string} */
    private function summary(Page $page): array
    {
        return [
            'id' => $page->getId(),
            'title' => $page->getTitle(),
            'slug' => $page->getSlug(),
            'published' => $page->isPublished(),
            'indexable' => $page->isIndexable(),
            'membersOnly' => $page->isMembersOnly(),
            'url' => $page->isPublished() ? $this->pagePublicUrlResolver->resolve($page) : null,
        ];
    }
}

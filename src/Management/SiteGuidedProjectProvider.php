<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Management;

use c975L\ConfigBundle\Management\AbstractGuidedProjectProvider;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\SiteBundle\Controller\Management\CollectionCrudController;
use c975L\SiteBundle\Controller\Management\MenuCrudController;
use c975L\SiteBundle\Controller\Management\PageCrudController;
use c975L\SiteBundle\Entity\Menu;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;

// This bundle's guided projects, running the 2000 block GuidedProjectProviderInterface reserves them - the same docblock stating every other bundle's, so a range is read there rather than recopied here. They are ordered by the task a site lives through (Collections, Pages, then Menus), not by the sidebar, and the projects sharing a screen follow each other in the order a page lives: created, made findable, checked, then reworked. Only the opening step of each project carries an url: from there the parcours walks the screen the user is on, each step highlighting the button or the field they are meant to use next - a button they click themselves, which brings the panel back on the very step that pointed at it (see guided-project.js resume())
class SiteGuidedProjectProvider extends AbstractGuidedProjectProvider
{
    protected const string TRANSLATION_DOMAIN = 'site';

    // The page's or menu's own blocks collection: a container's "slots" collection carries the same sorting group, and would be the one found first on an entity not saved yet, whose own collection is left unmarked
    private const string BLOCK_COLLECTION = '[data-ui-sort-group="block"]:not([data-ui-move-target])';

    public function __construct(
        private readonly AdminUrlGeneratorInterface $adminUrlGenerator,
        private readonly ConfigServiceInterface $configService,
    ) {
    }

    public function getGuidedProjects(): array
    {
        return [
            $this->collectionProject(),
            $this->collectionTranslationProject(),
            $this->pageCreationProject(),
            $this->blockProject(),
            $this->tutorialsPageProject(),
            $this->pageSeoProject(),
            $this->pageTranslationProject(),
            $this->pageHealthProject(),
            $this->pageRevisionProject(),
            $this->trashProject(),
            $this->contentExportProject(),
            $this->pageMenuProject(),
            $this->menuTranslationProject(),
            $this->footerProject(),
            $this->emailMenusProject(),
        ];
    }

    // Repeating content (team, references, events) belongs in a collection, not in as many hand-built pages
    private function collectionProject(): array
    {
        return self::project('collection', 2010, $this->configService->get('site-role-editor'), [
            ['key' => 'open', 'url' => $this->indexUrl(CollectionCrudController::class)],
            ['key' => 'new', 'description' => null, 'highlight' => '.action-new'],
            ['key' => 'name', 'highlight' => '#CollectionGroup_name'],
            // Stays on the collection just created, where the next step's ".action-items" is the only one on the screen - on the index it exists once per row and querySelector would take the first
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndContinue'],
            ['key' => 'items', 'highlight' => '.action-items'],
            ['key' => 'add_item', 'highlight' => '.action-new'],
            ['key' => 'item_title', 'highlight' => '#CollectionItem_title'],
            ['key' => 'item_save', 'highlight' => '.action-saveAndReturn'],
            // The row marker collection_item_crud_index.html.twig opts each item into, read by UiBundle's ea-index-sort.js - an index row carries no id of its own to point at
            ['key' => 'order', 'highlight' => '[data-reorder-group]'],
            ['key' => 'display'],
        ]);
    }

    // An item of a collection is said again in each of the site's languages, on its very own edit screen opened on another one - the same mechanism as a page's
    private function collectionTranslationProject(): array
    {
        return self::project('collection_translation', 2015, $this->configService->get('site-role-editor'), [
            ['key' => 'open', 'url' => $this->indexUrl(CollectionCrudController::class)],
            ['key' => 'items', 'highlight' => '.action-items'],
            // Only shown where the site declares more than one language, which is what the step's description says
            ['key' => 'action', 'highlight' => '.action-translate'],
            // The same pill bar CoreBundle draws above a page's language screen
            ['key' => 'locale', 'highlight' => '[data-content-locales]'],
            ['key' => 'write', 'highlight' => '#CollectionItem_title'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'check'],
        ]);
    }

    // A page, its content, its publication - what everything else on the site hangs off
    private function pageCreationProject(): array
    {
        return self::project('page_creation', 2020, $this->configService->get('site-role-editor'), [
            ['key' => 'open', 'url' => $this->indexUrl(PageCrudController::class)],
            ['key' => 'new', 'highlight' => '.action-new'],
            ['key' => 'title', 'highlight' => '#Page_title'],
            ['key' => 'save', 'highlight' => '.action-saveAndReturn'],
            ['key' => 'reopen', 'highlight' => '.action-edit'],
            ['key' => 'title_displayed', 'highlight' => '#Page_isTitleDisplayed'],
            ['key' => 'blocks', 'highlight' => self::BLOCK_COLLECTION],
            ['key' => 'publish', 'highlight' => '#Page_isPublished'],
            ['key' => 'members', 'highlight' => '#Page_isMembersOnly'],
            ['key' => 'report', 'highlight' => '#Page_reportState'],
            ['key' => 'save_again', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'view', 'highlight' => '.action-viewOnSite'],
        ]);
    }

    // A block is more than its kind: each one carries settings of its own (a map's places as a menu, a single photograph's credits), all on the page's edit screen and all easy to leave at their default
    private function blockProject(): array
    {
        return self::project('block', 2025, $this->configService->get('site-role-editor'), [
            ['key' => 'open', 'url' => $this->indexUrl(PageCrudController::class)],
            ['key' => 'edit', 'highlight' => '.action-edit'],
            ['key' => 'add', 'highlight' => self::BLOCK_COLLECTION],
            // The row marker UiBundle's BlockType puts on the kind picker, EasyAdmin writing no id on a collection entry's field
            ['key' => 'kind', 'highlight' => '[data-kind-row]'],
            // The class UiBundle's BlockType gives the sub-form every kind renders its own settings into
            ['key' => 'options', 'highlight' => '.block-data-form'],
            // The row marker UiBundle's BlockType puts on the "show from" and "show until" dates
            ['key' => 'schedule', 'highlight' => '[data-block-schedule-row]'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'view', 'highlight' => '.action-viewOnSite'],
        ]);
    }

    // The films of the guided projects, shown on a page of the site: an ordinary page holding a collection block on the tutorials source, the contact page taking the reports (see TutorialCollectionSourceProvider)
    private function tutorialsPageProject(): array
    {
        return self::project('tutorials_page', 2027, $this->configService->get('site-role-editor'), [
            ['key' => 'open', 'url' => $this->indexUrl(PageCrudController::class)],
            ['key' => 'new', 'highlight' => '.action-new'],
            ['key' => 'title', 'highlight' => '#Page_title'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'reopen', 'highlight' => '.action-edit'],
            ['key' => 'blocks', 'highlight' => self::BLOCK_COLLECTION],
            ['key' => 'kind', 'highlight' => '[data-kind-row]'],
            // The collection block's own settings, its source among them, rendered into the sub-form UiBundle's BlockType draws
            ['key' => 'source', 'highlight' => '.block-data-form'],
            ['key' => 'publish', 'highlight' => '#Page_isPublished'],
            ['key' => 'save_again', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'view', 'highlight' => '.action-viewOnSite'],
            // Nothing to point at: reports are turned on in the site's settings, and the step only says so
            ['key' => 'report'],
        ]);
    }

    // A page nobody finds and whose shared link shows nothing is a page nobody reads - the fields saying so are all on the form, and all easy to leave empty
    private function pageSeoProject(): array
    {
        return self::project('page_seo', 2030, $this->configService->get('site-role-editor'), [
            ['key' => 'open', 'url' => $this->indexUrl(PageCrudController::class)],
            ['key' => 'edit', 'highlight' => '.action-edit'],
            ['key' => 'slug', 'highlight' => '#Page_slug'],
            ['key' => 'indexable', 'highlight' => '#Page_isIndexable'],
            // The step names the priority right below it rather than taking a ninth step of its own: the two are read together, and are the only sitemap hints
            ['key' => 'frequency', 'highlight' => '#Page_changeFrequency'],
            // The wrapping div OgImageType renders as a compound type, the upload sitting inside it
            ['key' => 'image', 'highlight' => '#Page_ogImage'],
            ['key' => 'summary', 'highlight' => '#Page_summarySocialNetwork'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'check'],
        ]);
    }

    // A page written and made findable is said again in each of the site's languages, on its very own edit screen opened on another one
    private function pageTranslationProject(): array
    {
        return self::project('page_translation', 2035, $this->configService->get('site-role-editor'), [
            ['key' => 'open', 'url' => $this->indexUrl(PageCrudController::class)],
            // Only shown where the site declares more than one language, which is what the step's description says
            ['key' => 'action', 'highlight' => '.action-translate'],
            // The pill bar CoreBundle's _content_locale_tabs.html.twig draws above the page's edit screen, which carries this marker for want of a class of its own
            ['key' => 'locale', 'highlight' => '[data-content-locales]'],
            // The group a language cannot change on its own, painted apart on every language screen (see configureFields): written here, these fields are written for every language at once
            ['key' => 'common', 'highlight' => '.fieldset-all-languages'],
            ['key' => 'title', 'highlight' => '#Page_title'],
            ['key' => 'summary', 'highlight' => '#Page_summarySocialNetwork'],
            // Shown only once the page has a share image, the image itself being chosen for every language at once (see PageCrudController::translationFields)
            ['key' => 'og_image', 'highlight' => '#Page_' . PageCrudController::OG_IMAGE_TRANSLATION_FIELD],
            // The marker the controller puts on the collection's row, EasyAdmin writing no id on it, and not its sort group: a language screen renders the blocks without the reordering markup, a page not being reordered from a translation of it (see translationFields). The step names the repeated texts a block holds too - a question and its answer, a card, a step, an item of a bar, the name of a map point - which are written entry by entry inside the block rather than on a screen of their own (see UiBundle's BlockRegistry::getTranslatableCollections())
            ['key' => 'blocks', 'highlight' => '[data-page-translation-blocks]'],
            // The marker UiBundle's BlockType puts on each media translation sub-form: the pictures' own texts hang under the blocks, with no id of their own to point at (see MediaTranslationType)
            ['key' => 'medias', 'highlight' => '[data-media-translation]'],
            // UiBundle's MediaTranslationType adds this field to a picture or a video (MP4, WebM), a PDF being the same file in every language
            ['key' => 'media_file', 'highlight' => '[data-media-translation] input[type=file]'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'check'],
        ]);
    }

    // The two things a page's own screen offers to check it rather than to write it, and which an editor never opens on their own
    private function pageHealthProject(): array
    {
        return self::project('page_health', 2040, $this->configService->get('site-role-editor'), [
            ['key' => 'open', 'url' => $this->indexUrl(PageCrudController::class)],
            ['key' => 'edit', 'highlight' => '.action-edit'],
            // The QR code comes before the tab below, and not after it: it sits in the "Data" tab, the one already open, so the parcours never sends the user back and forth between the two
            ['key' => 'qrcode', 'highlight' => '[data-page-qrcode]'],
            // The tab link itself, the user opening the pane by clicking it: highlight() only expands the sidebar's own submenu (see guided-ui.js), so a step pointing straight into an inactive tab would outline something nobody sees
            ['key' => 'tab', 'highlight' => '#tablist-' . PageCrudController::TAB_HEALTH_CHECK],
            // ConfigBundle's own health check table, included as-is by PageHealthCheckPanelType's widget (see page_crud_form_theme.html.twig)
            ['key' => 'table', 'highlight' => '[data-controller="health-check-table"]'],
            // Running the check is ConfigBundle's own screen and its own parcours ("config-health-check"), a site-wide one this step names rather than sends the user into
            ['key' => 'run'],
        ]);
    }

    // Reworking a page that is already online, without ever showing a half-finished version to a visitor
    private function pageRevisionProject(): array
    {
        return self::project('page_revision', 2050, $this->configService->get('site-role-editor'), [
            ['key' => 'open', 'url' => $this->indexUrl(PageCrudController::class)],
            ['key' => 'duplicate', 'highlight' => '.action-duplicate'],
            ['key' => 'rework', 'highlight' => self::BLOCK_COLLECTION],
            // The preview shows the copy as saved, and the replacement is a link leaving the form: saving without leaving is what keeps both of them on the rework
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndContinue'],
            ['key' => 'preview', 'highlight' => '.action-preview'],
            ['key' => 'replace', 'highlight' => '.action-publishAsReplacement'],
            ['key' => 'done'],
        ]);
    }

    // Deleting a page is never final here, and knowing that is what lets an editor delete one at all
    private function trashProject(): array
    {
        // Deleting only moves a page to the trash, which an editor may do - emptying it or pulling a page back out is "site-role-admin" (see PageCrudController::restore()/deletePermanently()), so the whole parcours takes that role rather than ending on an access-denied page
        return self::project('trash', 2060, $this->configService->get('site-role-admin'), [
            ['key' => 'open', 'url' => $this->indexUrl(PageCrudController::class)],
            ['key' => 'delete', 'highlight' => '.action-delete'],
            // The one button toggling between the pages and the trash, see PageCrudController::trashAction()
            ['key' => 'open_trash', 'highlight' => '.action-trash'],
            ['key' => 'restore', 'highlight' => '.action-restore'],
            ['key' => 'delete_permanently', 'highlight' => '.action-deletePermanently'],
            ['key' => 'back'],
        ]);
    }

    // Moving pages to another site, or keeping a copy of them off the server, without touching the database
    private function contentExportProject(): array
    {
        // Same role the "exportSelection" batch action is given, see PageCrudController::configureActions()
        return self::project('content_export', 2070, $this->configService->get('site-role-admin'), [
            ['key' => 'open', 'url' => $this->indexUrl(PageCrudController::class)],
            // EasyAdmin's own "check them all" box, in the index header - the batch actions stay hidden until at least one row is checked, so this step comes before the export button below
            ['key' => 'select', 'highlight' => '#form-batch-checkbox-all'],
            ['key' => 'run', 'highlight' => '.action-exportSelection'],
            // The zip is re-uploaded from ConfigBundle's own import screen, a stricter one this parcours does not walk into (see its README) - the step names it rather than sending the user there
            ['key' => 'import'],
            // The other export, a global one this time: the pages as a table, in the format the reader needs. An ActionGroup carries no default class, so PageCrudController states this one itself
            ['key' => 'formats', 'highlight' => '.action-export'],
        ]);
    }

    // A published page nobody can reach from the navbar is a page nobody reads
    private function pageMenuProject(): array
    {
        return self::project('page_menu', 2080, $this->configService->get('site-role-editor'), [
            ['key' => 'open', 'url' => $this->indexUrl(MenuCrudController::class)],
            // One create button per location not created yet, so the value is what tells the navbar's apart - and nothing is highlighted on a site already holding it, which is what the step's own description says to do
            ['key' => 'create', 'highlight' => sprintf('button[name="location"][value="%s"]', Menu::LOCATION_NAVBAR)],
            // The row marker menu_crud_index.html.twig writes, the index carrying no default sort: ".action-edit" alone would take the first row, whichever menu was created first
            ['key' => 'edit', 'highlight' => sprintf('[data-menu-location="%s"] .action-edit', Menu::LOCATION_NAVBAR)],
            ['key' => 'add_link', 'highlight' => self::BLOCK_COLLECTION],
            ['key' => 'target'],
            ['key' => 'visibility'],
            ['key' => 'dropdown', 'highlight' => '[data-kind-row]'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'check'],
            // Back on the same screen, for the location under the site's name: what a site says under its own name is blocks of this menu, and used to be the "site-tagline" setting. Same button as the navbar step above - nothing is highlighted on a site already holding the row, which is what the step's description says
            ['key' => 'brand', 'highlight' => sprintf('button[name="location"][value="%s"]', Menu::LOCATION_NAVBAR_BRAND)],
            ['key' => 'brand_edit', 'highlight' => sprintf('[data-menu-location="%s"] .action-edit', Menu::LOCATION_NAVBAR_BRAND)],
            ['key' => 'brand_write', 'highlight' => self::BLOCK_COLLECTION],
            ['key' => 'brand_save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
        ]);
    }

    // A menu says its own labels again in each language from a screen of its own, an item taking its label from the page it points at being translated with that page
    private function menuTranslationProject(): array
    {
        return self::project('menu_translation', 2085, $this->configService->get('site-role-editor'), [
            ['key' => 'open', 'url' => $this->indexUrl(MenuCrudController::class)],
            // Only shown where the site declares more than one language, which is what the step's description says
            ['key' => 'action', 'highlight' => '.action-translate'],
            // The pill bar of translation.html.twig, which carries this marker for want of a class of its own
            ['key' => 'locale', 'highlight' => '[data-site-content-locales]'],
            ['key' => 'write', 'highlight' => 'textarea.form-control'],
            // The screen is a form of its own, not an EasyAdmin CRUD, so there is no ".action-saveAndReturn" here - the marker translation.html.twig puts on its button, the layout carrying other forms
            ['key' => 'save', 'description' => null, 'highlight' => '[data-menu-translation-submit]'],
        ]);
    }

    // The footer is the one menu laid out from its own edit screen, its items spread over as many lines as it needs
    private function footerProject(): array
    {
        return self::project('footer', 2090, $this->configService->get('site-role-editor'), [
            ['key' => 'open', 'url' => $this->indexUrl(MenuCrudController::class)],
            // Same button as the navbar step above, for the footer's own location - nothing is highlighted on a site already holding the row, which is what the step's description says to do
            ['key' => 'create', 'highlight' => sprintf('button[name="location"][value="%s"]', Menu::LOCATION_FOOTER)],
            // The row marker menu_crud_index.html.twig writes: ".action-edit" alone exists once per row and querySelector would take the first one, the navbar's in general
            ['key' => 'edit', 'highlight' => sprintf('[data-menu-location="%s"] .action-edit', Menu::LOCATION_FOOTER)],
            ['key' => 'items', 'highlight' => self::BLOCK_COLLECTION],
            ['key' => 'group'],
            // Offered on the footer alone, see MenuCrudController::configureFields()
            ['key' => 'style', 'highlight' => '#Menu_style'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'check'],
            // Both shortcuts live on the public site, out of the back-office the tour runs in, so there is nothing to highlight
            ['key' => 'shortcuts'],
        ]);
    }

    // Every e-mail the site sends carries a header and a footer of its own, built like the site's menus but apart from them
    private function emailMenusProject(): array
    {
        return self::project('email_menus', 2095, $this->configService->get('site-role-editor'), [
            ['key' => 'open', 'url' => $this->indexUrl(MenuCrudController::class)],
            // Same button as the navbar and footer steps, for the e-mail header's own location - nothing is highlighted on a site already holding the row
            ['key' => 'header_create', 'highlight' => sprintf('button[name="location"][value="%s"]', Menu::LOCATION_EMAIL_HEADER)],
            ['key' => 'header_edit', 'highlight' => sprintf('[data-menu-location="%s"] .action-edit', Menu::LOCATION_EMAIL_HEADER)],
            ['key' => 'header_items', 'highlight' => self::BLOCK_COLLECTION],
            ['key' => 'header_save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'footer_create', 'highlight' => sprintf('button[name="location"][value="%s"]', Menu::LOCATION_EMAIL_FOOTER)],
            ['key' => 'footer_edit', 'highlight' => sprintf('[data-menu-location="%s"] .action-edit', Menu::LOCATION_EMAIL_FOOTER)],
            ['key' => 'footer_items', 'highlight' => self::BLOCK_COLLECTION],
            ['key' => 'footer_save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            // What the law asks of an e-mail footer is printed by emails/fullLayout.html.twig from the settings, under this menu - there is nothing on this screen to highlight
            ['key' => 'legal'],
        ]);
    }

    private function indexUrl(string $controllerFqcn): string
    {
        return $this->adminUrlGenerator
            ->unsetAll()
            ->setController($controllerFqcn)
            ->setAction(Action::INDEX)
            ->generateUrl();
    }

    // The slugs carry the bundle's prefix, the translation keys do not
    protected static function project(string $name, int $order, string | array | null $role, array $steps): array
    {
        return ['slug' => 'site-' . str_replace('_', '-', $name)] + parent::project($name, $order, $role, $steps);
    }
}

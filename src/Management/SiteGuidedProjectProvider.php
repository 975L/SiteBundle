<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Management;

use c975L\ConfigBundle\Management\GuidedProjectProviderInterface;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\SiteBundle\Controller\Management\CollectionCrudController;
use c975L\SiteBundle\Controller\Management\MenuCrudController;
use c975L\SiteBundle\Controller\Management\PageCrudController;
use c975L\SiteBundle\Entity\Menu;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;

// This bundle's guided projects, running the 2000 block GuidedProjectProviderInterface reserves them - the same docblock stating every other bundle's, so a range is read there rather than recopied here. They are ordered by the task a site lives through (Collections, Pages, then Menus), not by the sidebar, and the projects sharing a screen follow each other in the order a page lives: created, made findable, checked, then reworked. Only the opening step of each project carries an url: from there the parcours walks the screen the user is on, each step highlighting the button or the field they are meant to use next - a button they click themselves, which brings the panel back on the very step that pointed at it (see guided-project.js resume())
class SiteGuidedProjectProvider implements GuidedProjectProviderInterface
{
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
        return [
            'slug' => 'site-collection',
            'label' => 'label.guided_project_collection',
            'description' => 'description.guided_project_collection',
            'translation_domain' => 'site',
            'order' => 2010,
            'role' => $this->configService->get('site-role-editor'),
            'steps' => [
                [
                    'label' => 'label.guided_step_collection_open',
                    'description' => 'description.guided_step_collection_open',
                    'narration' => 'narration.guided_step_collection_open',
                    'url' => $this->indexUrl(CollectionCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_collection_new',
                    'narration' => 'narration.guided_step_collection_new',
                    'highlight' => '.action-new',
                ],
                [
                    'label' => 'label.guided_step_collection_name',
                    'description' => 'description.guided_step_collection_name',
                    'narration' => 'narration.guided_step_collection_name',
                    'highlight' => '#CollectionGroup_name',
                ],
                [
                    'label' => 'label.guided_step_collection_save',
                    'narration' => 'narration.guided_step_collection_save',
                    // Stays on the collection just created, where the next step's ".action-items" is the only one on the screen - on the index it exists once per row and querySelector would take the first
                    'highlight' => '.action-saveAndContinue',
                ],
                [
                    'label' => 'label.guided_step_collection_items',
                    'description' => 'description.guided_step_collection_items',
                    'narration' => 'narration.guided_step_collection_items',
                    'highlight' => '.action-items',
                ],
                [
                    'label' => 'label.guided_step_collection_add_item',
                    'description' => 'description.guided_step_collection_add_item',
                    'narration' => 'narration.guided_step_collection_add_item',
                    'highlight' => '.action-new',
                ],
                [
                    'label' => 'label.guided_step_collection_item_title',
                    'description' => 'description.guided_step_collection_item_title',
                    'narration' => 'narration.guided_step_collection_item_title',
                    'highlight' => '#CollectionItem_title',
                ],
                [
                    'label' => 'label.guided_step_collection_item_save',
                    'description' => 'description.guided_step_collection_item_save',
                    'narration' => 'narration.guided_step_collection_item_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    // The row marker collection_item_crud_index.html.twig opts each item into, read by UiBundle's ea-index-sort.js - an index row carries no id of its own to point at
                    'label' => 'label.guided_step_collection_order',
                    'description' => 'description.guided_step_collection_order',
                    'narration' => 'narration.guided_step_collection_order',
                    'highlight' => '[data-reorder-group]',
                ],
                [
                    'label' => 'label.guided_step_collection_display',
                    'description' => 'description.guided_step_collection_display',
                    'narration' => 'narration.guided_step_collection_display',
                ],
            ],
        ];
    }

    // An item of a collection is said again in each of the site's languages, on its very own edit screen opened on another one - the same mechanism as a page's
    private function collectionTranslationProject(): array
    {
        return [
            'slug' => 'site-collection-translation',
            'label' => 'label.guided_project_collection_translation',
            'description' => 'description.guided_project_collection_translation',
            'translation_domain' => 'site',
            'order' => 2015,
            'role' => $this->configService->get('site-role-editor'),
            'steps' => [
                [
                    'label' => 'label.guided_step_collection_translation_open',
                    'description' => 'description.guided_step_collection_translation_open',
                    'narration' => 'narration.guided_step_collection_translation_open',
                    'url' => $this->indexUrl(CollectionCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_collection_translation_items',
                    'description' => 'description.guided_step_collection_translation_items',
                    'narration' => 'narration.guided_step_collection_translation_items',
                    'highlight' => '.action-items',
                ],
                [
                    'label' => 'label.guided_step_collection_translation_action',
                    'description' => 'description.guided_step_collection_translation_action',
                    'narration' => 'narration.guided_step_collection_translation_action',
                    // Only shown where the site declares more than one language, which is what the step's description says
                    'highlight' => '.action-translate',
                ],
                [
                    'label' => 'label.guided_step_collection_translation_locale',
                    'description' => 'description.guided_step_collection_translation_locale',
                    'narration' => 'narration.guided_step_collection_translation_locale',
                    // The same pill bar CoreBundle draws above a page's language screen
                    'highlight' => '[data-content-locales]',
                ],
                [
                    'label' => 'label.guided_step_collection_translation_write',
                    'description' => 'description.guided_step_collection_translation_write',
                    'narration' => 'narration.guided_step_collection_translation_write',
                    'highlight' => '#CollectionItem_title',
                ],
                [
                    'label' => 'label.guided_step_collection_translation_save',
                    'narration' => 'narration.guided_step_collection_translation_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_collection_translation_check',
                    'description' => 'description.guided_step_collection_translation_check',
                    'narration' => 'narration.guided_step_collection_translation_check',
                ],
            ],
        ];
    }

    // A page, its content, its publication - what everything else on the site hangs off
    private function pageCreationProject(): array
    {
        return [
            'slug' => 'site-page-creation',
            'label' => 'label.guided_project_page_creation',
            'description' => 'description.guided_project_page_creation',
            'translation_domain' => 'site',
            'order' => 2020,
            'role' => $this->configService->get('site-role-editor'),
            'steps' => [
                [
                    'label' => 'label.guided_step_page_creation_open',
                    'description' => 'description.guided_step_page_creation_open',
                    'narration' => 'narration.guided_step_page_creation_open',
                    'url' => $this->indexUrl(PageCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_page_creation_new',
                    'description' => 'description.guided_step_page_creation_new',
                    'narration' => 'narration.guided_step_page_creation_new',
                    'highlight' => '.action-new',
                ],
                [
                    'label' => 'label.guided_step_page_creation_title',
                    'description' => 'description.guided_step_page_creation_title',
                    'narration' => 'narration.guided_step_page_creation_title',
                    'highlight' => '#Page_title',
                ],
                [
                    'label' => 'label.guided_step_page_creation_save',
                    'description' => 'description.guided_step_page_creation_save',
                    'narration' => 'narration.guided_step_page_creation_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_page_creation_reopen',
                    'description' => 'description.guided_step_page_creation_reopen',
                    'narration' => 'narration.guided_step_page_creation_reopen',
                    'highlight' => '.action-edit',
                ],
                [
                    'label' => 'label.guided_step_page_creation_title_displayed',
                    'description' => 'description.guided_step_page_creation_title_displayed',
                    'narration' => 'narration.guided_step_page_creation_title_displayed',
                    'highlight' => '#Page_isTitleDisplayed',
                ],
                [
                    'label' => 'label.guided_step_page_creation_blocks',
                    'description' => 'description.guided_step_page_creation_blocks',
                    'narration' => 'narration.guided_step_page_creation_blocks',
                    'highlight' => self::BLOCK_COLLECTION,
                ],
                [
                    'label' => 'label.guided_step_page_creation_publish',
                    'description' => 'description.guided_step_page_creation_publish',
                    'narration' => 'narration.guided_step_page_creation_publish',
                    'highlight' => '#Page_isPublished',
                ],
                [
                    'label' => 'label.guided_step_page_creation_members',
                    'description' => 'description.guided_step_page_creation_members',
                    'narration' => 'narration.guided_step_page_creation_members',
                    'highlight' => '#Page_isMembersOnly',
                ],
                [
                    'label' => 'label.guided_step_page_creation_report',
                    'description' => 'description.guided_step_page_creation_report',
                    'narration' => 'narration.guided_step_page_creation_report',
                    'highlight' => '#Page_reportState',
                ],
                [
                    'label' => 'label.guided_step_page_creation_save_again',
                    'narration' => 'narration.guided_step_page_creation_save_again',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_page_creation_view',
                    'description' => 'description.guided_step_page_creation_view',
                    'narration' => 'narration.guided_step_page_creation_view',
                    'highlight' => '.action-viewOnSite',
                ],
            ],
        ];
    }

    // A block is more than its kind: each one carries settings of its own (a map's places as a menu, a single photograph's credits), all on the page's edit screen and all easy to leave at their default
    private function blockProject(): array
    {
        return [
            'slug' => 'site-block',
            'label' => 'label.guided_project_block',
            'description' => 'description.guided_project_block',
            'translation_domain' => 'site',
            'order' => 2025,
            'role' => $this->configService->get('site-role-editor'),
            'steps' => [
                [
                    'label' => 'label.guided_step_block_open',
                    'description' => 'description.guided_step_block_open',
                    'narration' => 'narration.guided_step_block_open',
                    'url' => $this->indexUrl(PageCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_block_edit',
                    'description' => 'description.guided_step_block_edit',
                    'narration' => 'narration.guided_step_block_edit',
                    'highlight' => '.action-edit',
                ],
                [
                    'label' => 'label.guided_step_block_add',
                    'description' => 'description.guided_step_block_add',
                    'narration' => 'narration.guided_step_block_add',
                    'highlight' => self::BLOCK_COLLECTION,
                ],
                [
                    // The row marker UiBundle's BlockType puts on the kind picker, EasyAdmin writing no id on a collection entry's field
                    'label' => 'label.guided_step_block_kind',
                    'description' => 'description.guided_step_block_kind',
                    'narration' => 'narration.guided_step_block_kind',
                    'highlight' => '[data-kind-row]',
                ],
                [
                    // The class UiBundle's BlockType gives the sub-form every kind renders its own settings into
                    'label' => 'label.guided_step_block_options',
                    'description' => 'description.guided_step_block_options',
                    'narration' => 'narration.guided_step_block_options',
                    'highlight' => '.block-data-form',
                ],
                [
                    'label' => 'label.guided_step_block_save',
                    'narration' => 'narration.guided_step_block_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_block_view',
                    'description' => 'description.guided_step_block_view',
                    'narration' => 'narration.guided_step_block_view',
                    'highlight' => '.action-viewOnSite',
                ],
            ],
        ];
    }

    // The films of the guided projects, shown on a page of the site: an ordinary page holding a collection block on the tutorials source, the contact page taking the reports (see TutorialCollectionSourceProvider)
    private function tutorialsPageProject(): array
    {
        return [
            'slug' => 'site-tutorials-page',
            'label' => 'label.guided_project_tutorials_page',
            'description' => 'description.guided_project_tutorials_page',
            'translation_domain' => 'site',
            'order' => 2027,
            'role' => $this->configService->get('site-role-editor'),
            'steps' => [
                [
                    'label' => 'label.guided_step_tutorials_page_open',
                    'description' => 'description.guided_step_tutorials_page_open',
                    'narration' => 'narration.guided_step_tutorials_page_open',
                    'url' => $this->indexUrl(PageCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_tutorials_page_new',
                    'description' => 'description.guided_step_tutorials_page_new',
                    'narration' => 'narration.guided_step_tutorials_page_new',
                    'highlight' => '.action-new',
                ],
                [
                    'label' => 'label.guided_step_tutorials_page_title',
                    'description' => 'description.guided_step_tutorials_page_title',
                    'narration' => 'narration.guided_step_tutorials_page_title',
                    'highlight' => '#Page_title',
                ],
                [
                    'label' => 'label.guided_step_tutorials_page_save',
                    'narration' => 'narration.guided_step_tutorials_page_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_tutorials_page_reopen',
                    'description' => 'description.guided_step_tutorials_page_reopen',
                    'narration' => 'narration.guided_step_tutorials_page_reopen',
                    'highlight' => '.action-edit',
                ],
                [
                    'label' => 'label.guided_step_tutorials_page_blocks',
                    'description' => 'description.guided_step_tutorials_page_blocks',
                    'narration' => 'narration.guided_step_tutorials_page_blocks',
                    'highlight' => self::BLOCK_COLLECTION,
                ],
                [
                    'label' => 'label.guided_step_tutorials_page_kind',
                    'description' => 'description.guided_step_tutorials_page_kind',
                    'narration' => 'narration.guided_step_tutorials_page_kind',
                    'highlight' => '[data-kind-row]',
                ],
                [
                    // The collection block's own settings, its source among them, rendered into the sub-form UiBundle's BlockType draws
                    'label' => 'label.guided_step_tutorials_page_source',
                    'description' => 'description.guided_step_tutorials_page_source',
                    'narration' => 'narration.guided_step_tutorials_page_source',
                    'highlight' => '.block-data-form',
                ],
                [
                    'label' => 'label.guided_step_tutorials_page_publish',
                    'description' => 'description.guided_step_tutorials_page_publish',
                    'narration' => 'narration.guided_step_tutorials_page_publish',
                    'highlight' => '#Page_isPublished',
                ],
                [
                    'label' => 'label.guided_step_tutorials_page_save_again',
                    'narration' => 'narration.guided_step_tutorials_page_save_again',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_tutorials_page_view',
                    'description' => 'description.guided_step_tutorials_page_view',
                    'narration' => 'narration.guided_step_tutorials_page_view',
                    'highlight' => '.action-viewOnSite',
                ],
                [
                    // Nothing to point at: reports are turned on in the site's settings, and the step only says so
                    'label' => 'label.guided_step_tutorials_page_report',
                    'description' => 'description.guided_step_tutorials_page_report',
                    'narration' => 'narration.guided_step_tutorials_page_report',
                ],
            ],
        ];
    }

    // A page nobody finds and whose shared link shows nothing is a page nobody reads - the fields saying so are all on the form, and all easy to leave empty
    private function pageSeoProject(): array
    {
        return [
            'slug' => 'site-page-seo',
            'label' => 'label.guided_project_page_seo',
            'description' => 'description.guided_project_page_seo',
            'translation_domain' => 'site',
            'order' => 2030,
            'role' => $this->configService->get('site-role-editor'),
            'steps' => [
                [
                    'label' => 'label.guided_step_page_seo_open',
                    'description' => 'description.guided_step_page_seo_open',
                    'narration' => 'narration.guided_step_page_seo_open',
                    'url' => $this->indexUrl(PageCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_page_seo_edit',
                    'description' => 'description.guided_step_page_seo_edit',
                    'narration' => 'narration.guided_step_page_seo_edit',
                    'highlight' => '.action-edit',
                ],
                [
                    'label' => 'label.guided_step_page_seo_slug',
                    'description' => 'description.guided_step_page_seo_slug',
                    'narration' => 'narration.guided_step_page_seo_slug',
                    'highlight' => '#Page_slug',
                ],
                [
                    'label' => 'label.guided_step_page_seo_indexable',
                    'description' => 'description.guided_step_page_seo_indexable',
                    'narration' => 'narration.guided_step_page_seo_indexable',
                    'highlight' => '#Page_isIndexable',
                ],
                [
                    'label' => 'label.guided_step_page_seo_frequency',
                    'description' => 'description.guided_step_page_seo_frequency',
                    'narration' => 'narration.guided_step_page_seo_frequency',
                    // The step names the priority right below it rather than taking a ninth step of its own: the two are read together, and are the only sitemap hints
                    'highlight' => '#Page_changeFrequency',
                ],
                [
                    'label' => 'label.guided_step_page_seo_image',
                    'description' => 'description.guided_step_page_seo_image',
                    'narration' => 'narration.guided_step_page_seo_image',
                    // The wrapping div OgImageType renders as a compound type, the upload sitting inside it
                    'highlight' => '#Page_ogImage',
                ],
                [
                    'label' => 'label.guided_step_page_seo_summary',
                    'description' => 'description.guided_step_page_seo_summary',
                    'narration' => 'narration.guided_step_page_seo_summary',
                    'highlight' => '#Page_summarySocialNetwork',
                ],
                [
                    'label' => 'label.guided_step_page_seo_save',
                    'narration' => 'narration.guided_step_page_seo_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_page_seo_check',
                    'description' => 'description.guided_step_page_seo_check',
                    'narration' => 'narration.guided_step_page_seo_check',
                ],
            ],
        ];
    }

    // A page written and made findable is said again in each of the site's languages, on its very own edit screen opened on another one
    private function pageTranslationProject(): array
    {
        return [
            'slug' => 'site-page-translation',
            'label' => 'label.guided_project_page_translation',
            'description' => 'description.guided_project_page_translation',
            'translation_domain' => 'site',
            'order' => 2035,
            'role' => $this->configService->get('site-role-editor'),
            'steps' => [
                [
                    'label' => 'label.guided_step_page_translation_open',
                    'description' => 'description.guided_step_page_translation_open',
                    'narration' => 'narration.guided_step_page_translation_open',
                    'url' => $this->indexUrl(PageCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_page_translation_action',
                    'description' => 'description.guided_step_page_translation_action',
                    'narration' => 'narration.guided_step_page_translation_action',
                    // Only shown where the site declares more than one language, which is what the step's description says
                    'highlight' => '.action-translate',
                ],
                [
                    'label' => 'label.guided_step_page_translation_locale',
                    'description' => 'description.guided_step_page_translation_locale',
                    'narration' => 'narration.guided_step_page_translation_locale',
                    // The pill bar CoreBundle's _content_locale_tabs.html.twig draws above the page's edit screen, which carries this marker for want of a class of its own
                    'highlight' => '[data-content-locales]',
                ],
                [
                    'label' => 'label.guided_step_page_translation_common',
                    'description' => 'description.guided_step_page_translation_common',
                    'narration' => 'narration.guided_step_page_translation_common',
                    // The group a language cannot change on its own, painted apart on every language screen (see configureFields): written here, these fields are written for every language at once
                    'highlight' => '.fieldset-all-languages',
                ],
                [
                    'label' => 'label.guided_step_page_translation_title',
                    'description' => 'description.guided_step_page_translation_title',
                    'narration' => 'narration.guided_step_page_translation_title',
                    'highlight' => '#Page_title',
                ],
                [
                    'label' => 'label.guided_step_page_translation_summary',
                    'description' => 'description.guided_step_page_translation_summary',
                    'narration' => 'narration.guided_step_page_translation_summary',
                    'highlight' => '#Page_summarySocialNetwork',
                ],
                [
                    'label' => 'label.guided_step_page_translation_og_image',
                    'description' => 'description.guided_step_page_translation_og_image',
                    'narration' => 'narration.guided_step_page_translation_og_image',
                    // Shown only once the page has a share image, the image itself being chosen for every language at once (see PageCrudController::translationFields)
                    'highlight' => '#Page_' . PageCrudController::OG_IMAGE_TRANSLATION_FIELD,
                ],
                [
                    'label' => 'label.guided_step_page_translation_blocks',
                    'description' => 'description.guided_step_page_translation_blocks',
                    'narration' => 'narration.guided_step_page_translation_blocks',
                    // The marker the controller puts on the collection's row, EasyAdmin writing no id on it, and not its sort group: a language screen renders the blocks without the reordering markup, a page not being reordered from a translation of it (see translationFields). The step names the repeated texts a block holds too - a question and its answer, a card, a step, an item of a bar, the name of a map point - which are written entry by entry inside the block rather than on a screen of their own (see UiBundle's BlockRegistry::getTranslatableCollections())
                    'highlight' => '[data-page-translation-blocks]',
                ],
                [
                    'label' => 'label.guided_step_page_translation_medias',
                    'description' => 'description.guided_step_page_translation_medias',
                    'narration' => 'narration.guided_step_page_translation_medias',
                    // The marker UiBundle's BlockType puts on each media translation sub-form: the pictures' own texts hang under the blocks, with no id of their own to point at (see MediaTranslationType)
                    'highlight' => '[data-media-translation]',
                ],
                [
                    'label' => 'label.guided_step_page_translation_media_file',
                    'description' => 'description.guided_step_page_translation_media_file',
                    'narration' => 'narration.guided_step_page_translation_media_file',
                    // UiBundle's MediaTranslationType adds this field to a picture alone, a PDF or a video being the same file in every language
                    'highlight' => '[data-media-translation] input[type=file]',
                ],
                [
                    'label' => 'label.guided_step_page_translation_save',
                    'narration' => 'narration.guided_step_page_translation_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_page_translation_check',
                    'description' => 'description.guided_step_page_translation_check',
                    'narration' => 'narration.guided_step_page_translation_check',
                ],
            ],
        ];
    }

    // The two things a page's own screen offers to check it rather than to write it, and which an editor never opens on their own
    private function pageHealthProject(): array
    {
        return [
            'slug' => 'site-page-health',
            'label' => 'label.guided_project_page_health',
            'description' => 'description.guided_project_page_health',
            'translation_domain' => 'site',
            'order' => 2040,
            'role' => $this->configService->get('site-role-editor'),
            'steps' => [
                [
                    'label' => 'label.guided_step_page_health_open',
                    'description' => 'description.guided_step_page_health_open',
                    'narration' => 'narration.guided_step_page_health_open',
                    'url' => $this->indexUrl(PageCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_page_health_edit',
                    'description' => 'description.guided_step_page_health_edit',
                    'narration' => 'narration.guided_step_page_health_edit',
                    'highlight' => '.action-edit',
                ],
                [
                    // The QR code comes before the tab below, and not after it: it sits in the "Data" tab, the one already open, so the parcours never sends the user back and forth between the two
                    'label' => 'label.guided_step_page_health_qrcode',
                    'description' => 'description.guided_step_page_health_qrcode',
                    'narration' => 'narration.guided_step_page_health_qrcode',
                    'highlight' => '[data-page-qrcode]',
                ],
                [
                    // The tab link itself, the user opening the pane by clicking it: highlight() only expands the sidebar's own submenu (see guided-ui.js), so a step pointing straight into an inactive tab would outline something nobody sees. Positional rather than by id, EasyAdmin building the id off the translated label - the health check tab is the last one configureFields() declares
                    'label' => 'label.guided_step_page_health_tab',
                    'description' => 'description.guided_step_page_health_tab',
                    'narration' => 'narration.guided_step_page_health_tab',
                    'highlight' => '.form-tabs-tablist .nav-item:last-child .nav-link',
                ],
                [
                    // ConfigBundle's own health check table, included as-is by PageHealthCheckPanelType's widget (see page_crud_form_theme.html.twig)
                    'label' => 'label.guided_step_page_health_table',
                    'description' => 'description.guided_step_page_health_table',
                    'narration' => 'narration.guided_step_page_health_table',
                    'highlight' => '[data-controller="health-check-table"]',
                ],
                [
                    // Running the check is ConfigBundle's own screen and its own parcours ("config-health-check"), a site-wide one this step names rather than sends the user into
                    'label' => 'label.guided_step_page_health_run',
                    'description' => 'description.guided_step_page_health_run',
                    'narration' => 'narration.guided_step_page_health_run',
                ],
            ],
        ];
    }

    // Reworking a page that is already online, without ever showing a half-finished version to a visitor
    private function pageRevisionProject(): array
    {
        return [
            'slug' => 'site-page-revision',
            'label' => 'label.guided_project_page_revision',
            'description' => 'description.guided_project_page_revision',
            'translation_domain' => 'site',
            'order' => 2050,
            'role' => $this->configService->get('site-role-editor'),
            'steps' => [
                [
                    'label' => 'label.guided_step_page_revision_open',
                    'description' => 'description.guided_step_page_revision_open',
                    'narration' => 'narration.guided_step_page_revision_open',
                    'url' => $this->indexUrl(PageCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_page_revision_duplicate',
                    'description' => 'description.guided_step_page_revision_duplicate',
                    'narration' => 'narration.guided_step_page_revision_duplicate',
                    'highlight' => '.action-duplicate',
                ],
                [
                    'label' => 'label.guided_step_page_revision_rework',
                    'description' => 'description.guided_step_page_revision_rework',
                    'narration' => 'narration.guided_step_page_revision_rework',
                    'highlight' => self::BLOCK_COLLECTION,
                ],
                [
                    'label' => 'label.guided_step_page_revision_save',
                    'narration' => 'narration.guided_step_page_revision_save',
                    // The preview shows the copy as saved, and the replacement is a link leaving the form: saving without leaving is what keeps both of them on the rework
                    'highlight' => '.action-saveAndContinue',
                ],
                [
                    'label' => 'label.guided_step_page_revision_preview',
                    'description' => 'description.guided_step_page_revision_preview',
                    'narration' => 'narration.guided_step_page_revision_preview',
                    'highlight' => '.action-preview',
                ],
                [
                    'label' => 'label.guided_step_page_revision_replace',
                    'description' => 'description.guided_step_page_revision_replace',
                    'narration' => 'narration.guided_step_page_revision_replace',
                    'highlight' => '.action-publishAsReplacement',
                ],
                [
                    'label' => 'label.guided_step_page_revision_done',
                    'description' => 'description.guided_step_page_revision_done',
                    'narration' => 'narration.guided_step_page_revision_done',
                ],
            ],
        ];
    }

    // Deleting a page is never final here, and knowing that is what lets an editor delete one at all
    private function trashProject(): array
    {
        return [
            'slug' => 'site-trash',
            'label' => 'label.guided_project_trash',
            'description' => 'description.guided_project_trash',
            'translation_domain' => 'site',
            'order' => 2060,
            // Deleting only moves a page to the trash, which an editor may do - emptying it or pulling a page back out is "site-role-admin" (see PageCrudController::restore()/deletePermanently()), so the whole parcours takes that role rather than ending on an access-denied page
            'role' => $this->configService->get('site-role-admin'),
            'steps' => [
                [
                    'label' => 'label.guided_step_trash_open',
                    'description' => 'description.guided_step_trash_open',
                    'narration' => 'narration.guided_step_trash_open',
                    'url' => $this->indexUrl(PageCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_trash_delete',
                    'description' => 'description.guided_step_trash_delete',
                    'narration' => 'narration.guided_step_trash_delete',
                    'highlight' => '.action-delete',
                ],
                [
                    'label' => 'label.guided_step_trash_open_trash',
                    'description' => 'description.guided_step_trash_open_trash',
                    'narration' => 'narration.guided_step_trash_open_trash',
                    // The one button toggling between the pages and the trash, see PageCrudController::trashAction()
                    'highlight' => '.action-trash',
                ],
                [
                    'label' => 'label.guided_step_trash_restore',
                    'description' => 'description.guided_step_trash_restore',
                    'narration' => 'narration.guided_step_trash_restore',
                    'highlight' => '.action-restore',
                ],
                [
                    'label' => 'label.guided_step_trash_delete_permanently',
                    'description' => 'description.guided_step_trash_delete_permanently',
                    'narration' => 'narration.guided_step_trash_delete_permanently',
                    'highlight' => '.action-deletePermanently',
                ],
                [
                    'label' => 'label.guided_step_trash_back',
                    'description' => 'description.guided_step_trash_back',
                    'narration' => 'narration.guided_step_trash_back',
                ],
            ],
        ];
    }

    // Moving pages to another site, or keeping a copy of them off the server, without touching the database
    private function contentExportProject(): array
    {
        return [
            'slug' => 'site-content-export',
            'label' => 'label.guided_project_content_export',
            'description' => 'description.guided_project_content_export',
            'translation_domain' => 'site',
            'order' => 2070,
            // Same role the "exportSelection" batch action is given, see PageCrudController::configureActions()
            'role' => $this->configService->get('site-role-admin'),
            'steps' => [
                [
                    'label' => 'label.guided_step_content_export_open',
                    'description' => 'description.guided_step_content_export_open',
                    'narration' => 'narration.guided_step_content_export_open',
                    'url' => $this->indexUrl(PageCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_content_export_select',
                    'description' => 'description.guided_step_content_export_select',
                    'narration' => 'narration.guided_step_content_export_select',
                    // EasyAdmin's own "check them all" box, in the index header - the batch actions stay hidden until at least one row is checked, so this step comes before the export button below
                    'highlight' => '#form-batch-checkbox-all',
                ],
                [
                    'label' => 'label.guided_step_content_export_run',
                    'description' => 'description.guided_step_content_export_run',
                    'narration' => 'narration.guided_step_content_export_run',
                    'highlight' => '.action-exportSelection',
                ],
                [
                    // The zip is re-uploaded from ConfigBundle's own import screen, a stricter one this parcours does not walk into (see its README) - the step names it rather than sending the user there
                    'label' => 'label.guided_step_content_export_import',
                    'description' => 'description.guided_step_content_export_import',
                    'narration' => 'narration.guided_step_content_export_import',
                ],
                [
                    // The other export, a global one this time: the pages as a table, in the format the reader needs. An ActionGroup carries no default class, so PageCrudController states this one itself
                    'label' => 'label.guided_step_content_export_formats',
                    'description' => 'description.guided_step_content_export_formats',
                    'narration' => 'narration.guided_step_content_export_formats',
                    'highlight' => '.action-export',
                ],
            ],
        ];
    }

    // A published page nobody can reach from the navbar is a page nobody reads
    private function pageMenuProject(): array
    {
        return [
            'slug' => 'site-page-menu',
            'label' => 'label.guided_project_page_menu',
            'description' => 'description.guided_project_page_menu',
            'translation_domain' => 'site',
            'order' => 2080,
            'role' => $this->configService->get('site-role-editor'),
            'steps' => [
                [
                    'label' => 'label.guided_step_page_menu_open',
                    'description' => 'description.guided_step_page_menu_open',
                    'narration' => 'narration.guided_step_page_menu_open',
                    'url' => $this->indexUrl(MenuCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_page_menu_create',
                    'description' => 'description.guided_step_page_menu_create',
                    'narration' => 'narration.guided_step_page_menu_create',
                    // One create button per location not created yet, so the value is what tells the navbar's apart - and nothing is highlighted on a site already holding it, which is what the step's own description says to do
                    'highlight' => sprintf('button[name="location"][value="%s"]', Menu::LOCATION_NAVBAR),
                ],
                [
                    'label' => 'label.guided_step_page_menu_edit',
                    'description' => 'description.guided_step_page_menu_edit',
                    'narration' => 'narration.guided_step_page_menu_edit',
                    // The row marker menu_crud_index.html.twig writes, the index carrying no default sort: ".action-edit" alone would take the first row, whichever menu was created first
                    'highlight' => sprintf('[data-menu-location="%s"] .action-edit', Menu::LOCATION_NAVBAR),
                ],
                [
                    'label' => 'label.guided_step_page_menu_add_link',
                    'description' => 'description.guided_step_page_menu_add_link',
                    'narration' => 'narration.guided_step_page_menu_add_link',
                    'highlight' => self::BLOCK_COLLECTION,
                ],
                [
                    'label' => 'label.guided_step_page_menu_target',
                    'description' => 'description.guided_step_page_menu_target',
                    'narration' => 'narration.guided_step_page_menu_target',
                ],
                [
                    'label' => 'label.guided_step_page_menu_visibility',
                    'description' => 'description.guided_step_page_menu_visibility',
                    'narration' => 'narration.guided_step_page_menu_visibility',
                ],
                [
                    'label' => 'label.guided_step_page_menu_dropdown',
                    'description' => 'description.guided_step_page_menu_dropdown',
                    'narration' => 'narration.guided_step_page_menu_dropdown',
                    'highlight' => '[data-kind-row]',
                ],
                [
                    'label' => 'label.guided_step_page_menu_save',
                    'narration' => 'narration.guided_step_page_menu_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_page_menu_check',
                    'description' => 'description.guided_step_page_menu_check',
                    'narration' => 'narration.guided_step_page_menu_check',
                ],
                [
                    'label' => 'label.guided_step_page_menu_brand',
                    'description' => 'description.guided_step_page_menu_brand',
                    'narration' => 'narration.guided_step_page_menu_brand',
                    // Back on the same screen, for the location under the site's name: what a site says under its own name is blocks of this menu, and used to be the "site-tagline" setting. Same button as the navbar step above - nothing is highlighted on a site already holding the row, which is what the step's description says
                    'highlight' => sprintf('button[name="location"][value="%s"]', Menu::LOCATION_NAVBAR_BRAND),
                ],
                [
                    'label' => 'label.guided_step_page_menu_brand_edit',
                    'description' => 'description.guided_step_page_menu_brand_edit',
                    'narration' => 'narration.guided_step_page_menu_brand_edit',
                    'highlight' => sprintf('[data-menu-location="%s"] .action-edit', Menu::LOCATION_NAVBAR_BRAND),
                ],
                [
                    'label' => 'label.guided_step_page_menu_brand_write',
                    'description' => 'description.guided_step_page_menu_brand_write',
                    'narration' => 'narration.guided_step_page_menu_brand_write',
                    'highlight' => self::BLOCK_COLLECTION,
                ],
                [
                    'label' => 'label.guided_step_page_menu_brand_save',
                    'narration' => 'narration.guided_step_page_menu_brand_save',
                    'highlight' => '.action-saveAndReturn',
                ],
            ],
        ];
    }

    // A menu says its own labels again in each language from a screen of its own, an item taking its label from the page it points at being translated with that page
    private function menuTranslationProject(): array
    {
        return [
            'slug' => 'site-menu-translation',
            'label' => 'label.guided_project_menu_translation',
            'description' => 'description.guided_project_menu_translation',
            'translation_domain' => 'site',
            'order' => 2085,
            'role' => $this->configService->get('site-role-editor'),
            'steps' => [
                [
                    'label' => 'label.guided_step_menu_translation_open',
                    'description' => 'description.guided_step_menu_translation_open',
                    'narration' => 'narration.guided_step_menu_translation_open',
                    'url' => $this->indexUrl(MenuCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_menu_translation_action',
                    'description' => 'description.guided_step_menu_translation_action',
                    'narration' => 'narration.guided_step_menu_translation_action',
                    // Only shown where the site declares more than one language, which is what the step's description says
                    'highlight' => '.action-translate',
                ],
                [
                    'label' => 'label.guided_step_menu_translation_locale',
                    'description' => 'description.guided_step_menu_translation_locale',
                    'narration' => 'narration.guided_step_menu_translation_locale',
                    // The pill bar of translation.html.twig, which carries this marker for want of a class of its own
                    'highlight' => '[data-site-content-locales]',
                ],
                [
                    'label' => 'label.guided_step_menu_translation_write',
                    'description' => 'description.guided_step_menu_translation_write',
                    'narration' => 'narration.guided_step_menu_translation_write',
                    'highlight' => 'textarea.form-control',
                ],
                [
                    'label' => 'label.guided_step_menu_translation_save',
                    'narration' => 'narration.guided_step_menu_translation_save',
                    // The screen is a form of its own, not an EasyAdmin CRUD, so there is no ".action-saveAndReturn" here - the marker translation.html.twig puts on its button, the layout carrying other forms
                    'highlight' => '[data-menu-translation-submit]',
                ],
            ],
        ];
    }

    // The footer is the one menu laid out from its own edit screen, its items spread over as many lines as it needs
    private function footerProject(): array
    {
        return [
            'slug' => 'site-footer',
            'label' => 'label.guided_project_footer',
            'description' => 'description.guided_project_footer',
            'translation_domain' => 'site',
            'order' => 2090,
            'role' => $this->configService->get('site-role-editor'),
            'steps' => [
                [
                    'label' => 'label.guided_step_footer_open',
                    'description' => 'description.guided_step_footer_open',
                    'narration' => 'narration.guided_step_footer_open',
                    'url' => $this->indexUrl(MenuCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_footer_create',
                    'description' => 'description.guided_step_footer_create',
                    'narration' => 'narration.guided_step_footer_create',
                    // Same button as the navbar step above, for the footer's own location - nothing is highlighted on a site already holding the row, which is what the step's description says to do
                    'highlight' => sprintf('button[name="location"][value="%s"]', Menu::LOCATION_FOOTER),
                ],
                [
                    'label' => 'label.guided_step_footer_edit',
                    'description' => 'description.guided_step_footer_edit',
                    'narration' => 'narration.guided_step_footer_edit',
                    // The row marker menu_crud_index.html.twig writes: ".action-edit" alone exists once per row and querySelector would take the first one, the navbar's in general
                    'highlight' => sprintf('[data-menu-location="%s"] .action-edit', Menu::LOCATION_FOOTER),
                ],
                [
                    'label' => 'label.guided_step_footer_items',
                    'description' => 'description.guided_step_footer_items',
                    'narration' => 'narration.guided_step_footer_items',
                    'highlight' => self::BLOCK_COLLECTION,
                ],
                [
                    'label' => 'label.guided_step_footer_group',
                    'description' => 'description.guided_step_footer_group',
                    'narration' => 'narration.guided_step_footer_group',
                ],
                [
                    'label' => 'label.guided_step_footer_style',
                    'description' => 'description.guided_step_footer_style',
                    'narration' => 'narration.guided_step_footer_style',
                    // Offered on the footer alone, see MenuCrudController::configureFields()
                    'highlight' => '#Menu_style',
                ],
                [
                    'label' => 'label.guided_step_footer_save',
                    'narration' => 'narration.guided_step_footer_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_footer_check',
                    'description' => 'description.guided_step_footer_check',
                    'narration' => 'narration.guided_step_footer_check',
                ],
                [
                    'label' => 'label.guided_step_footer_shortcuts',
                    'description' => 'description.guided_step_footer_shortcuts',
                    'narration' => 'narration.guided_step_footer_shortcuts',
                    // Both shortcuts live on the public site, out of the back-office the tour runs in, so there is nothing to highlight
                ],
            ],
        ];
    }

    // Every e-mail the site sends carries a header and a footer of its own, built like the site's menus but apart from them
    private function emailMenusProject(): array
    {
        return [
            'slug' => 'site-email-menus',
            'label' => 'label.guided_project_email_menus',
            'description' => 'description.guided_project_email_menus',
            'translation_domain' => 'site',
            'order' => 2095,
            'role' => $this->configService->get('site-role-editor'),
            'steps' => [
                [
                    'label' => 'label.guided_step_email_menus_open',
                    'description' => 'description.guided_step_email_menus_open',
                    'narration' => 'narration.guided_step_email_menus_open',
                    'url' => $this->indexUrl(MenuCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_email_menus_header_create',
                    'description' => 'description.guided_step_email_menus_header_create',
                    'narration' => 'narration.guided_step_email_menus_header_create',
                    // Same button as the navbar and footer steps, for the e-mail header's own location - nothing is highlighted on a site already holding the row
                    'highlight' => sprintf('button[name="location"][value="%s"]', Menu::LOCATION_EMAIL_HEADER),
                ],
                [
                    'label' => 'label.guided_step_email_menus_header_edit',
                    'description' => 'description.guided_step_email_menus_header_edit',
                    'narration' => 'narration.guided_step_email_menus_header_edit',
                    'highlight' => sprintf('[data-menu-location="%s"] .action-edit', Menu::LOCATION_EMAIL_HEADER),
                ],
                [
                    'label' => 'label.guided_step_email_menus_header_items',
                    'description' => 'description.guided_step_email_menus_header_items',
                    'narration' => 'narration.guided_step_email_menus_header_items',
                    'highlight' => self::BLOCK_COLLECTION,
                ],
                [
                    'label' => 'label.guided_step_email_menus_header_save',
                    'narration' => 'narration.guided_step_email_menus_header_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_email_menus_footer_create',
                    'description' => 'description.guided_step_email_menus_footer_create',
                    'narration' => 'narration.guided_step_email_menus_footer_create',
                    'highlight' => sprintf('button[name="location"][value="%s"]', Menu::LOCATION_EMAIL_FOOTER),
                ],
                [
                    'label' => 'label.guided_step_email_menus_footer_edit',
                    'description' => 'description.guided_step_email_menus_footer_edit',
                    'narration' => 'narration.guided_step_email_menus_footer_edit',
                    'highlight' => sprintf('[data-menu-location="%s"] .action-edit', Menu::LOCATION_EMAIL_FOOTER),
                ],
                [
                    'label' => 'label.guided_step_email_menus_footer_items',
                    'description' => 'description.guided_step_email_menus_footer_items',
                    'narration' => 'narration.guided_step_email_menus_footer_items',
                    'highlight' => self::BLOCK_COLLECTION,
                ],
                [
                    'label' => 'label.guided_step_email_menus_footer_save',
                    'narration' => 'narration.guided_step_email_menus_footer_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_email_menus_legal',
                    'description' => 'description.guided_step_email_menus_legal',
                    'narration' => 'narration.guided_step_email_menus_legal',
                    // What the law asks of an e-mail footer is printed by emails/fullLayout.html.twig from the settings, under this menu - there is nothing on this screen to highlight
                ],
            ],
        ];
    }

    private function indexUrl(string $controllerFqcn): string
    {
        return $this->adminUrlGenerator
            ->unsetAll()
            ->setController($controllerFqcn)
            ->setAction(Action::INDEX)
            ->generateUrl();
    }
}

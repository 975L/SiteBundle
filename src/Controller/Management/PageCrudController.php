<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Controller\Management;

use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ConfigBundle\Controller\Management\Trait\TrashBatchDeleteTrait;
use c975L\ConfigBundle\Management\ContentLocaleScreen;
use c975L\ConfigBundle\Management\ContentQualityAnalyzer;
use c975L\ConfigBundle\Management\EasyAdminActionHelper;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\Export\ContentExporter;
use c975L\ConfigBundle\Service\Export\ExportFormat;
use c975L\ConfigBundle\Service\Export\TableExporter;
use c975L\ConfigBundle\Service\SiteLocales;
use c975L\SiteBundle\Entity\Page;
use c975L\SiteBundle\Form\Type\PageHealthCheckPanelType;
use c975L\SiteBundle\Form\Type\PageQrCodeType;
use c975L\SiteBundle\Management\PageExportProvider;
use c975L\SiteBundle\Management\PageImportProvider;
use c975L\SiteBundle\Management\SiteBlockOwnerResolver;
use c975L\SiteBundle\Repository\PageRepository;
use c975L\SiteBundle\Service\PagePublicUrlResolver;
use c975L\SiteBundle\Service\PageSlugs;
use c975L\SiteBundle\Service\PageTranslator;
use c975L\SiteBundle\Service\PageTrash;
use c975L\SiteBundle\Service\SiteReportTargetProvider;
use c975L\UiBundle\Contract\SocialContentStatusProviderInterface;
use c975L\UiBundle\Controller\Management\Trait\SocialStatusCrudTrait;
use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Entity\Media;
use c975L\UiBundle\Entity\Translation;
use c975L\UiBundle\Field\OgImageField;
use c975L\UiBundle\Field\ReportStateField;
use c975L\UiBundle\Form\BlockType;
use c975L\UiBundle\Form\MediaTranslationType;
use c975L\UiBundle\Form\Util\CollectionReconciler;
use c975L\UiBundle\Form\Util\SubmissionIntegrity;
use c975L\UiBundle\Model\QrCodeOptions;
use c975L\UiBundle\Service\BlockMoveRowAttrBuilder;
use c975L\UiBundle\Service\MediaTranslator;
use c975L\UiBundle\Service\QrCodeGenerator;
use c975L\UiBundle\Service\TranslationCopier;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FilterCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\ActionGroup;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\EA;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldInterface;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Dto\BatchActionDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\SlugField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Provider\AdminContextProvider;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Intl\Locales;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatorInterface;
use Vich\UploaderBundle\FileAbstraction\ReplacingFile;

use function Symfony\Component\Translation\t;

class PageCrudController extends AbstractCrudController
{
    // Brings index(), which fills the social badges - an index() declared here would have to call it
    use SocialStatusCrudTrait;

    // Overrides batchDelete(): from the trash, the admin role checked before the first row and a single message for the whole selection
    use TrashBatchDeleteTrait;

    // Trash actions are GETs, so their token travels in the url, since a confirmation modal cannot stop forged requests
    public const RESTORE_CSRF_TOKEN = 'page_restore';
    public const DELETE_PERMANENTLY_CSRF_TOKEN = 'page_delete_permanently';

    // The same for the two GET actions an editor reaches on a page: a copy saved at once, and a swap that replaces a page online
    public const DUPLICATE_CSRF_TOKEN = 'page_duplicate';
    public const PUBLISH_AS_REPLACEMENT_CSRF_TOKEN = 'page_publish_as_replacement';

    // The fixed ids of the form tabs, the same in every locale so the guided tours and links can point at them
    public const string TAB_DATA = 'tab-data';
    public const string TAB_HEALTH_CHECK = 'tab-health-check';

    // Page::$title is VARCHAR(100): a copy's title is cut so its " (copy)" suffix still fits
    private const int TITLE_LENGTH = 100;

    // The query parameter the language selector writes, and the one thing telling an edit screen it writes a translation
    public const string CONTENT_LOCALE_PARAM = ContentLocaleScreen::PARAM;

    // The hidden field carrying the page's version the edit screen was opened on (see guardStaleVersion)
    public const string OPENED_VERSION_FIELD = 'openedVersion';

    // The share image as a language screen offers it, unmapped like the page's two texts (see translationFields)
    public const string OG_IMAGE_TRANSLATION_FIELD = 'ogImageTranslation';

    // The proof the language screen really rendered the share image, on BlockType's MEDIA_TRANSLATIONS_RENDERED pattern: a submission without it would read as an alternative text emptied on purpose
    public const string OG_IMAGE_TRANSLATION_RENDERED = 'ogImageTranslationRendered';

    public function __construct(
        private readonly Security $security,
        private readonly ConfigServiceInterface $configService,
        private readonly AdminUrlGenerator $adminUrlGenerator,
        private readonly TranslatorInterface $translator,
        private readonly PageTrash $pageTrash,
        private readonly PageRepository $pageRepository,
        private readonly AdminContextProvider $adminContextProvider,
        private readonly RequestStack $requestStack,
        private readonly Connection $connection,
        private readonly TableExporter $tableExporter,
        private readonly ContentExporter $contentExporter,
        private readonly PageExportProvider $pageExportProvider,
        private readonly BlockMoveRowAttrBuilder $blockMoveRowAttrBuilder,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
        private readonly PageTranslator $pageTranslator,
        private readonly SiteLocales $siteLocales,
        // Appended rather than slotted in beside PageTranslator: every construction of this controller is positional
        private readonly PagePublicUrlResolver $pagePublicUrlResolver,
        private readonly TranslationCopier $translationCopier,
        private readonly ContentLocaleScreen $contentLocaleScreen,
        private readonly PageSlugs $pageSlugs,
        private readonly ?SocialContentStatusProviderInterface $socialStatuses = null,
        // Optional and last for the same reason: a construction that leaves it out offers no share image on the language screens
        private readonly ?MediaTranslator $mediaTranslator = null,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Page::class;
    }

    // Missing "blocks" normalized to [] after removing the last; bodies cut by max_input_vars are refused, else blocks would be deleted
    #[\Override]
    public function createEditFormBuilder(EntityDto $entityDto, KeyValueStore $formOptions, AdminContext $context): FormBuilderInterface
    {
        $formBuilder = parent::createEditFormBuilder($entityDto, $formOptions, $context);
        $contentLocale = $this->contentLocale();

        // The version the screen was opened on, sent back with the save (see guardStaleVersion)
        $page = $entityDto->getInstance();
        if ($page instanceof Page) {
            $formBuilder->add(self::OPENED_VERSION_FIELD, HiddenType::class, ['mapped' => false, 'data' => $page->getVersion()]);
        }

        $formBuilder->addEventListener(FormEvents::PRE_SUBMIT, fn (FormEvent $event) => $this->guardStaleVersion($event));
        $formBuilder->addEventListener(FormEvents::PRE_SUBMIT, fn (FormEvent $event) => $this->guardSubmittedBlocks($event, $contentLocale));

        // The page's own two texts, handed over the way a block's are: written on the flush that saves the page, never before it, so a refused submission writes nothing (see ContentLocaleScreen::stageOnSubmit)
        $this->contentLocaleScreen->stageOnSubmit(
            $formBuilder,
            $contentLocale,
            [...PageTranslator::FIELDS, self::OG_IMAGE_TRANSLATION_FIELD, self::OG_IMAGE_TRANSLATION_RENDERED],
            function (object $page, array $values) use ($contentLocale): void {
                if ($page instanceof Page && null !== $contentLocale) {
                    $this->pageTranslator->stage($page, $contentLocale, $values);
                    $this->stageOgImageTranslation($page, $contentLocale, $values);
                }
            }
        );

        return $formBuilder;
    }

    // Refuses a save if the page version moved since the screen opened, re-rendering so the editor can copy their text first
    private function guardStaleVersion(FormEvent $event): void
    {
        $data = $event->getData();
        $page = $event->getForm()->getData();
        if (!is_array($data) || !isset($data[self::OPENED_VERSION_FIELD]) || !$page instanceof Page) {
            return;
        }

        if ((string) $page->getVersion() !== (string) $data[self::OPENED_VERSION_FIELD]) {
            $event->getForm()->addError(new FormError($this->translator->trans('text.page_modified_elsewhere', [], 'site')));
        }
    }

    // What the note above createEditFormBuilder() guards against, in the one place a test can reach it
    private function guardSubmittedBlocks(FormEvent $event, ?string $contentLocale): void
    {
        $data = $event->getData();
        if (!is_array($data)) {
            return;
        }

        // Read once and passed on, so the limit the check ran against is the one the message names
        $limit = (int) ini_get('max_input_vars');
        if (SubmissionIntegrity::isTruncated($this->requestStack->getCurrentRequest()?->request->all() ?? [], $limit)) {
            // Added in PRE_SUBMIT, before validation, so it survives to the rendered form; the whole submission is invalid from here and nothing is written
            $event->getForm()->addError(new FormError($this->translator->trans('text.page_submission_truncated', ['%limit%' => $limit], 'site')));

            return;
        }

        // Language screens can't add or remove, so an absent key must not be read as removal or it would delete blocks
        $page = $event->getForm()->getData();
        if (null === $contentLocale && $page instanceof Page) {
            CollectionReconciler::pruneRemoved(
                $page->getBlocks(),
                $data['blocks'] ?? [],
                static fn (Block $block) => $page->removeBlock($block)
            );
        }

        if (!isset($data['blocks'])) {
            $data['blocks'] = [];
            $event->setData($data);
        }
    }

    // Same page in another language: texts and blocks, all unmapped since they belong to the translation table, not the original
    /** @return iterable<FieldInterface> */
    private function translationFields(Page $page, string $locale): iterable
    {
        $values = $this->pageTranslator->promptValues($page, $locale);

        yield TextField::new('title')
            ->setLabel(t('label.title', [], 'site'))
            ->setRequired(false)
            ->setFormTypeOption('mapped', false)
            ->setFormTypeOption('data', $values['title']);

        yield TextareaField::new('summarySocialNetwork')
            ->setLabel(t('label.summary_social_network', [], 'site'))
            ->setRequired(false)
            ->setFormTypeOption('mapped', false)
            ->setFormTypeOption('data', $values['summarySocialNetwork'])
            // Opt-in marker read by the block form theme, which is what puts Donovan under a plain textarea
            ->setFormTypeOption('attr', ['data-ai-rephrase' => true]);

        // Share image alt text and own picture per language, only once the page has an image
        $ogImage = $page->getOgImage();
        if (null !== $ogImage && null !== $this->mediaTranslator) {
            yield Field::new(self::OG_IMAGE_TRANSLATION_FIELD)
                ->setLabel(t('label.og_image', [], 'site'))
                ->setFormType(MediaTranslationType::class)
                ->setFormTypeOptions([
                    'mapped' => false,
                    'required' => false,
                    'data' => $this->mediaTranslator->promptValues($ogImage, $locale),
                    'media' => $ogImage,
                    'translated_file' => $this->mediaTranslator->translatedFile($ogImage, $locale),
                    'og_image' => true,
                ]);

            yield Field::new(self::OG_IMAGE_TRANSLATION_RENDERED)
                ->setLabel(false)
                ->setFormType(HiddenType::class)
                ->setFormTypeOptions(['mapped' => false, 'data' => '1']);
        }

        // No add or delete, as removing a block from a language screen would remove it from every language
        yield CollectionField::new('blocks')
            ->setLabel(t('label.blocks', [], 'ui'))
            ->setColumns('col-12')
            ->setEntryType(BlockType::class)
            ->allowAdd(false)
            ->allowDelete(false)
            ->setFormTypeOption('by_reference', false)
            ->setFormTypeOption('entry_options.context', 'page')
            ->setFormTypeOption('entry_options.translation_locale', $locale)
            // Marker on the row: EasyAdmin writes no id on a collection, and SiteGuidedProjectProvider's "site-page-translation" parcours needs something to point at
            ->setFormTypeOption('row_attr', ['data-page-translation-blocks' => '1']);

        // Last field: the url this language is read at ("/xx/..."), for opening on a phone by QR code
        yield Field::new('qrcode', false)
            ->setFormType(PageQrCodeType::class)
            ->setFormTypeOption('row_attr', ['data-page-qrcode' => '1'])
            ->setFormTypeOption('content_locale', $locale);
    }

    // Hands the share image's texts and file over to be stored on the flush that saves the page, the way a block's medias are (see BlockType::stageMediaTranslations)
    /** @param array<string, mixed> $values what the language screen sent, the share image's field an array once it was rendered */
    private function stageOgImageTranslation(Page $page, string $locale, array $values): void
    {
        // Nothing rendered, nothing written (see OG_IMAGE_TRANSLATION_RENDERED)
        $ogImage = $page->getOgImage();
        $submitted = $values[self::OG_IMAGE_TRANSLATION_FIELD] ?? null;
        if (null === ($values[self::OG_IMAGE_TRANSLATION_RENDERED] ?? null) || !\is_array($submitted) || null === $ogImage || null === $this->mediaTranslator) {
            return;
        }

        $this->mediaTranslator->stageSubmitted($ogImage, $locale, $submitted);
    }

    // The type SocialBundle files the pages under (see UiBundle's SocialStatusCrudTrait)
    private function socialSourceType(): string
    {
        return 'page';
    }

    // The domain the social column's keys are shipped in
    private function socialTranslationDomain(): string
    {
        return 'site';
    }

    // The trash holds nothing a post could announce
    private function socialStatusColumnShown(): bool
    {
        return !$this->isTrash();
    }

    // Language being written when not the original, read from the url the language selector links to and only declared ones
    private function contentLocale(): ?string
    {
        return $this->contentLocaleScreen->locale($this->pageTranslator->getTranslatableLocales());
    }

    #[\Override]
    public function configureFields(string $pageName): iterable
    {
        // The "home" page's slug is fixed, it also serves as the site root (see redirect in PageController)
        $entity = $this->adminContextProvider->getContext()?->getEntity()?->getInstance();
        $page = $entity instanceof Page ? $entity : null;
        $isHomePage = null !== $page && 'home' === $page->getSlug();

        // Language screen carries the same fields in the same order, language-specific ones per language, the rest once for all
        $contentLocale = Crud::PAGE_EDIT === $pageName ? $this->contentLocale() : null;

        // Each field is defined once and assembled below: a multilingual site reads them in two groups, a single-language one in the order it always had
        $head = $this->headFields();
        $tail = $this->tailFields($contentLocale);

        // A language screen: the common group, then what that language alone says, then that language's own bilan
        if (null !== $contentLocale && null !== $page) {
            return [
                ...$head,
                ...$this->allLanguagesFields($isHomePage),
                $this->thisLanguageFieldset($contentLocale),
                ...$this->translationFields($page, $contentLocale),
                ...$tail,
            ];
        }

        // One language, nothing to tell apart: the screen keeps the order it always had, and no group appears where every field acts on the only language there is
        if (!$this->pageTranslator->isActive()) {
            return [
                ...$head,
                $this->titleField($isHomePage || Crud::PAGE_NEW === $pageName),
                $this->slugField($isHomePage),
                $this->isTitleDisplayedField(),
                $this->summaryField(),
                ...$this->publicationFields(),
                ...$this->sitemapFields(),
                $this->blocksField($page),
                ...$this->dateFields(),
                $this->qrCodeField(),
                ...$tail,
            ];
        }

        // Fields a language cannot change come first and are painted apart, with the page's own language named
        return [
            ...$head,
            ...$this->allLanguagesFields($isHomePage),

            $this->thisLanguageFieldset($this->siteLocales->getDefaultLocale()),
            $this->titleField($isHomePage || Crud::PAGE_NEW === $pageName),
            $this->summaryField(),
            $this->blocksField($page),
            // Last of its group on both screens, the language screen carrying the same order with its own url in the code (see translationFields)
            $this->qrCodeField(),

            ...$tail,
        ];
    }

    // The fields opening every screen: the index id, then the data tab
    /** @return list<FieldInterface> */
    private function headFields(): array
    {
        return [
            IdField::new('id')
                ->onlyOnIndex(),

            FormField::addTab(t('label.tab_data', [], 'site'))
                ->setTabId(self::TAB_DATA)
                ->hideOnIndex(),
        ];
    }

    // Health check, edit only as a check must exist; the screen's language travels with it, each url having its own bilan
    /** @return list<FieldInterface> */
    private function tailFields(?string $contentLocale): array
    {
        return [
            ...$this->socialStatusFields(),

            FormField::addTab(t('label.tab_health_check', [], 'site'))
                ->setTabId(self::TAB_HEALTH_CHECK)
                ->hideOnIndex()
                ->onlyWhenUpdating(),
            Field::new('healthCheck', false)
                ->setFormType(PageHealthCheckPanelType::class)
                ->setFormTypeOption('content_locale', $contentLocale)
                ->onlyWhenUpdating(),
        ];
    }

    // The same group on every screen, mapped on all, since it belongs to the page and writing it affects every language
    /** @return list<FieldInterface> */
    private function allLanguagesFields(bool $isHomePage): array
    {
        return [
            FormField::addFieldset(t('label.fieldset_all_languages', [], 'site'))
                ->setHelp(t('label.fieldset_all_languages_help', [], 'site'))
                // Painted apart by the back-office stylesheet, so an editor sees at a glance which fields reach beyond the language on screen (see sass/management/_form-fields.scss)
                ->setCssClass('fieldset-all-languages'),
            $this->slugField($isHomePage),
            $this->isTitleDisplayedField(),
            ...$this->publicationFields(),
            ...$this->sitemapFields(),
            ...$this->dateFields(),
        ];
    }

    // The title, confirmed with the user as its change also changes the slug; not needed on a new page nor on the home page
    private function titleField(bool $isUnconfirmed): FieldInterface
    {
        return TextField::new('title')
            ->setLabel(t('label.title', [], 'site'))
            ->setRequired(true)
            ->setFormTypeOption('attr', $isUnconfirmed ? [] : [
                'data-controller' => 'title-confirm',
                'data-action' => 'focus->title-confirm#confirm click->title-confirm#confirm',
                'data-title-confirm-message-value' => $this->translator->trans('confirm.title_change', [], 'site'),
            ]);
    }

    // The slug, locked on the home page
    private function slugField(bool $isHomePage): FieldInterface
    {
        return SlugField::new('slug')
            ->setLabel(t('label.slug', [], 'site'))
            ->setTargetFieldName('title')
            ->setRequired(true)
            ->setHelp(t('label.slug_help', [], 'site'))
            ->setFormTypeOption('disabled', $isHomePage);
    }

    // Unchecking drops the layout's <h1> for pages opened by a block carrying one, keeping the title elsewhere
    private function isTitleDisplayedField(): FieldInterface
    {
        return BooleanField::new('isTitleDisplayed')
            ->setLabel(t('label.is_title_displayed', [], 'site'))
            ->setHelp(t('label.is_title_displayed_help', [], 'site'))
            ->hideOnIndex();
    }

    // Opts this textarea into UiBundle's rephrase button, off by default there for non-prose values
    private function summaryField(): FieldInterface
    {
        return TextareaField::new('summarySocialNetwork')
            // In the 'config' domain: the health check names this very field back to the reader (see ContentQualityAnalyzer::DESCRIPTION_FIELD_LABEL), and one label read from two bundles is kept in one place
            ->setLabel(t('label.summary_social_network', [], 'config'))
            ->setHelp(t('label.summary_social_network_help', [], 'site'))
            ->setFormTypeOption('attr', ['data-ai-rephrase' => 'true'])
            ->hideOnIndex();
    }

    // Published, kept for members, indexable and open to reports, the first three hidden on the trash index
    /** @return list<FieldInterface> */
    private function publicationFields(): array
    {
        $isPublishedField = BooleanField::new('isPublished')
            ->setLabel(t('label.is_published', [], 'site'))
            // Index ajax switches via "publication-switch" keep "isIndexable" consistent with unpublishing; attributes set on the <td> as EasyAdmin renders them
            ->setHtmlAttribute('data-controller', 'publication-switch');

        // Members only: anonymous visitors go to login and the page leaves the sitemap; new pages default to "site-pages-members-only"
        $isMembersOnlyField = BooleanField::new('isMembersOnly')
            ->setLabel(t('label.is_members_only', [], 'site'))
            ->setHelp(t('label.is_members_only_help', [], 'site'));

        // Unchecking drops from sitemap and locks fields read-only (keeping values), mirroring Page::unreferenceWhenUnpublished() on the row
        $isIndexableField = BooleanField::new('isIndexable')
            ->setLabel(t('label.is_indexable', [], 'site'))
            ->setHelp(t('label.is_indexable_help', [], 'site'))
            ->setFormTypeOption('row_attr', ['data-controller' => 'sitemap-fields']);

        // Trashed pages are unpublished and never referenced, so hidden as the switch would stay clickable over a value the server resets
        if ($this->isTrash()) {
            $isPublishedField->hideOnIndex();
            $isMembersOnlyField->hideOnIndex();
            $isIndexableField->hideOnIndex();
        }

        return [
            $isPublishedField,
            $isMembersOnlyField,
            $isIndexableField,
            // Whether visitors may report a problem on this page, as the pages' setting or on its own (see SiteReportTargetProvider)
            ReportStateField::new(SiteReportTargetProvider::PAGE),
        ];
    }

    // The sitemap's change frequency and priority, then the image shared on social networks
    /** @return list<FieldInterface> */
    private function sitemapFields(): array
    {
        return [
            ChoiceField::new('changeFrequency')
                ->setLabel(t('label.change_frequency', [], 'site'))
                ->setHelp(t('label.change_frequency_help', [], 'site'))
                ->setTranslatableChoices([
                    'always' => t('label.always', [], 'site'),
                    'hourly' => t('label.hourly', [], 'site'),
                    'daily' => t('label.daily', [], 'site'),
                    'weekly' => t('label.weekly', [], 'site'),
                    'monthly' => t('label.monthly', [], 'site'),
                    'yearly' => t('label.yearly', [], 'site'),
                    'never' => t('label.never', [], 'site'),
                ])
                ->renderAsNativeWidget()
                ->setRequired(false)
                ->hideOnIndex(),

            IntegerField::new('priority')
                ->setLabel(t('label.priority', [], 'site'))
                ->setHelp(t('label.priority_help', [], 'site'))
                ->setFormTypeOption('attr', ['min' => 0, 'max' => 10])
                ->setRequired(false)
                ->hideOnIndex(),

            // OgImageField carries the upload widget and the write-screens-only rule with it
            OgImageField::new('ogImage')
                ->setLabel(t('label.og_image', [], 'site'))
                ->setHelp(t('label.og_image_help', [], 'site')),
        ];
    }

    // Blocks row_attr markers read by ea-sortable.js, to drag a saved Block into a container on this page
    private function blocksField(?Page $page): FieldInterface
    {
        return CollectionField::new('blocks')
            ->setLabel(t('label.blocks', [], 'ui'))
            // Full row for the block editor, since CollectionField's default width shrinks further with each nested block level
            ->setColumns('col-12')
            ->setEntryType(BlockType::class)
            ->allowAdd()
            ->allowDelete()
            ->setFormTypeOption('by_reference', false)
            ->setFormTypeOption('entry_options.context', 'page')
            ->setFormTypeOption('row_attr', $this->blockMoveRowAttrBuilder->build(SiteBlockOwnerResolver::TYPE_PAGE, $page?->getId()))
            ->hideOnIndex();
    }

    // The creation and modification dates, shown on the detail page only
    /** @return list<FieldInterface> */
    private function dateFields(): array
    {
        return [
            DateTimeField::new('creation')
                ->setLabel(t('label.creation', [], 'site'))
                ->setFormTypeOption('disabled', 'disabled')
                ->onlyOnDetail(),

            DateTimeField::new('modification')
                ->setLabel(t('label.modification', [], 'site'))
                ->setFormTypeOption('disabled', 'disabled')
                ->onlyOnDetail(),
        ];
    }

    // QR code needs a saved id; the row marker is what SiteGuidedProjectProvider's "site-page-health" points at
    private function qrCodeField(): FieldInterface
    {
        return Field::new('qrcode', false)
            ->setFormType(PageQrCodeType::class)
            ->setFormTypeOption('row_attr', ['data-page-qrcode' => '1'])
            ->onlyWhenUpdating();
    }

    // The group holding what only the language on screen says, named in that language's own words: "Dans cette langue (english)" says which of the lookalike screens an editor is on
    private function thisLanguageFieldset(string $locale): FieldInterface
    {
        return FormField::addFieldset(t('label.fieldset_this_language', ['%language%' => Locales::getName($locale, $locale)], 'site'))
            ->setHelp(t('label.fieldset_this_language_help', [], 'site'));
    }

    #[\Override]
    public function configureActions(Actions $actions): Actions
    {
        $role = $this->configService->get('site-role-editor');

        $this->addPublishAsReplacementGroup($actions, $role);

        // Exports checked pages with Blocks as a zip for ConfigBundle's ContentImportController, restricted to site-role-admin
        $actions->add(Crud::PAGE_INDEX, Action::new('exportSelection', t('action.export_selection', [], 'site'), 'fa fa-file-export')
            ->createAsBatchAction()
            ->linkToCrudAction('exportSelection'));
        $actions->setPermission('exportSelection', $this->configService->get('site-role-admin'));

        $this->applyActionPermissions($this->tuneIndexActions($this->addPageActions($actions)), $role);

        // The batch "Delete" runs deleteEntity() below, which trashes from the pages and removes for good from the trash - worded for each, the one of the trash posting back to the trash
        return EasyAdminActionHelper::trashBatchDelete($actions, $this->isTrash(), $this->adminUrlGenerator);
    }

    // Whether the index is showing the trash rather than the pages - read by the fields, the actions and the query alike
    private function isTrash(): bool
    {
        return (bool) $this->requestStack->getCurrentRequest()?->query->get('trash');
    }

    // Toggles between "go to trash" and "back to pages", depending on where we currently are
    private function trashAction(): Action
    {
        $action = $this->isTrash()
            ? Action::new('trash', t('label.pages', [], 'site'), 'fa fa-file')
                ->linkToUrl(fn () => $this->adminUrlGenerator
                    ->setController(self::class)
                    ->setAction(Action::INDEX)
                    ->unset('trash')
                    ->generateUrl())
            : Action::new('trash', t('action.trash', [], 'site'), 'fa fa-trash-alt')
                ->linkToUrl(fn () => $this->adminUrlGenerator
                    ->setController(self::class)
                    ->setAction(Action::INDEX)
                    ->set('trash', 1)
                    ->generateUrl());

        return $action
            ->createAsGlobalAction();
    }

    // Publishes this page in place of another, one sub-action per page with the id in the link; edit only, not added when no other page
    private function addPublishAsReplacementGroup(Actions $actions, string $role): void
    {
        $subActions = [];
        foreach ($this->replaceableTargets() as $target) {
            $targetId = $target->getId();
            $subActionName = 'publishAsReplacement_' . $targetId;

            // EasyAdmin prints the label of a sub-action raw
            $subActions[] = Action::new($subActionName, htmlspecialchars((string) $target->getTitle()))
                ->linkToUrl(fn (Page $page) => $this->adminUrlGenerator
                    ->setController(self::class)
                    ->setAction('publishAsReplacement')
                    ->setEntityId($page->getId())
                    ->set('replaces', $targetId)
                    ->set('token', $this->csrfTokenManager->getToken(self::PUBLISH_AS_REPLACEMENT_CSRF_TOKEN)->getValue())
                    ->generateUrl())
                ->displayIf(static fn (Page $page): bool => $page->getId() !== $targetId)
                ->askConfirmation($this->translator->trans('confirm.publish_as_replacement', ['%title%' => $target->getTitle()], 'site'));
            $actions->setPermission($subActionName, $role);
        }

        if ([] === $subActions) {
            return;
        }

        $actions->add(Crud::PAGE_EDIT, array_reduce(
            $subActions,
            static fn (ActionGroup $group, Action $subAction): ActionGroup => $group->addAction($subAction),
            ActionGroup::new('publishAsReplacement', t('action.publish_as_replacement', [], 'site'), 'fa fa-exchange-alt')
                // Neither the home page, whose slug no copy can take over, nor a page already online, which has nothing left to replace
                ->displayIf(static fn (Page $page): bool => !$page->isDeleted() && 'home' !== $page->getSlug() && !$page->isPublished())
                // ActionFactory overwrites the group's cssClass with "btn", so addCssClass() keeps ".action-publishAsReplacement" for the guided step
                ->addCssClass('action-publishAsReplacement')
                ->asWarningActionGroup()
        ));
    }

    // Edit screen only, skipping a full page query and one closure per page on every other render. Read off the request attribute: the AdminContext is only attached after configureActions() runs
    private function replaceableTargets(): array
    {
        if (Crud::PAGE_EDIT !== $this->requestStack->getCurrentRequest()?->attributes->get(EA::CRUD_ACTION)) {
            return [];
        }

        return $this->pageRepository->createQueryBuilder('p')
            ->andWhere('p.isDeleted = :deleted')
            ->setParameter('deleted', false)
            ->getQuery()
            ->getResult();
    }

    // Every action this CRUD adds on top of EasyAdmin's own built-in ones, and where each of them shows
    private function addPageActions(Actions $actions): Actions
    {
        // Permanent removal from trash only, confirmed with EasyAdmin's modal and built as a url so the csrf token travels
        $deletePermanentlyAction = Action::new('deletePermanently', t('action.delete_permanently', [], 'config'), 'fa fa-trash')
            ->linkToUrl(fn (Page $page): string => $this->trashActionUrl('deletePermanently', $page, self::DELETE_PERMANENTLY_CSRF_TOKEN))
            ->displayIf(static fn (Page $page): bool => $page->isDeleted())
            ->askConfirmation(self::titledConfirmation('confirm.delete_permanently'))
            ->asDangerAction();

        // Restores a page out of the trash, only shown once already in the trash
        $restoreAction = Action::new('restore', t('action.restore', [], 'site'), 'fa fa-trash-restore')
            ->linkToUrl(fn (Page $page): string => $this->trashActionUrl('restore', $page, self::RESTORE_CSRF_TOKEN))
            ->displayIf(static fn (Page $page): bool => $page->isDeleted());

        // Opens the published page in a new tab, separate from preview so each keeps its own icon
        $viewOnSiteAction = Action::new('viewOnSite', t('action.view_on_site', [], 'site'), 'fa fa-external-link-alt')
            ->linkToUrl(fn (Page $page) => $this->pagePath($page))
            ->setHtmlAttributes(['target' => '_blank'])
            ->displayIf(static fn (Page $page): bool => $page->isPublished() && !$page->isDeleted());

        // Opens an admin-only preview of an unpublished page (works even though it isn't public yet), in a new tab
        $previewAction = Action::new('preview', t('action.preview', [], 'site'), 'fa fa-eye')
            ->linkToUrl(fn (Page $page) => $this->pagePath($page))
            ->setHtmlAttributes(['target' => '_blank'])
            ->displayIf(static fn (Page $page): bool => !$page->isPublished() && !$page->isDeleted());

        // Same edit screen in another language with page fields filled in it, only shown when the site declares several languages
        $translateAction = EasyAdminActionHelper::toIconOnly(
            $this->contentLocaleScreen->action('translate', t('action.translate', [], 'site'), 'fa fa-language', $this->pageTranslator->getTranslatableLocales())
                ->displayIf(fn (Page $page): bool => $this->pageTranslator->isActive() && !$page->isDeleted()),
            $this->translator->trans('action.translate', [], 'site'),
        );

        // Duplicates the page and all its content (blocks, medias) into a new, unpublished page - saved immediately (see duplicate()), not deferred to a form submit like block duplication is
        $duplicateAction = Action::new('duplicate', t('action.duplicate', [], 'site'), 'fa fa-copy')
            ->linkToUrl(fn (Page $page): string => $this->adminUrlGenerator
                ->setController(self::class)
                ->setAction('duplicate')
                ->setEntityId($page->getId())
                ->set('token', $this->csrfTokenManager->getToken(self::DUPLICATE_CSRF_TOKEN)->getValue())
                ->generateUrl())
            ->displayIf(static fn (Page $page): bool => !$page->isDeleted())
            ->askConfirmation(self::titledConfirmation('confirm.duplicate'));

        // ActionFactory overwrites the group's cssClass with "btn", so addCssClass() keeps ".action-export" for the guided step
        $exportGroup = ActionGroup::new('export', t('label.export', [], 'site'), 'fa fa-download')
            ->createAsGlobalActionGroup()
            ->addCssClass('action-export')
            ->addAction(Action::new('exportSql', 'SQL')->linkToCrudAction('exportSql'))
            ->addAction(Action::new('exportCsv', 'CSV')->linkToCrudAction('exportCsv'))
            ->addAction(Action::new('exportJson', 'JSON')->linkToCrudAction('exportJson'))
        ;

        // Lets the admin back out of a create/edit without saving
        $cancelAction = EasyAdminActionHelper::cancel($this->translator->trans('action.cancel', [], 'EasyAdminBundle'));

        return $actions
            ->add(Crud::PAGE_INDEX, $this->trashAction())
            ->add(Crud::PAGE_INDEX, $restoreAction)
            ->add(Crud::PAGE_INDEX, $deletePermanentlyAction)
            ->add(Crud::PAGE_INDEX, $viewOnSiteAction)
            ->add(Crud::PAGE_INDEX, $previewAction)
            ->add(Crud::PAGE_INDEX, $duplicateAction)
            ->add(Crud::PAGE_INDEX, $translateAction)
            ->add(Crud::PAGE_INDEX, $exportGroup)
            ->add(Crud::PAGE_DETAIL, $restoreAction)
            ->add(Crud::PAGE_DETAIL, $deletePermanentlyAction)
            ->add(Crud::PAGE_DETAIL, $viewOnSiteAction)
            ->add(Crud::PAGE_DETAIL, $previewAction)
            ->add(Crud::PAGE_DETAIL, $duplicateAction)
            ->add(Crud::PAGE_EDIT, $viewOnSiteAction)
            ->add(Crud::PAGE_EDIT, $previewAction)
            ->add(Crud::PAGE_EDIT, $duplicateAction)
            ->add(Crud::PAGE_NEW, $cancelAction)
            ->add(Crud::PAGE_EDIT, $cancelAction)
        ;
    }

    // The index's own row actions are icon-only (see EasyAdminActionHelper), and "delete" reads as "move to trash" everywhere, since that's all it does here
    private function tuneIndexActions(Actions $actions): Actions
    {
        // The bundle's own row actions, each titled by its label
        foreach (['viewOnSite' => ['action.view_on_site', 'site'], 'preview' => ['action.preview', 'site'], 'duplicate' => ['action.duplicate', 'site'], 'restore' => ['action.restore', 'site'], 'deletePermanently' => ['action.delete_permanently', 'config']] as $name => [$key, $domain]) {
            $actions->update(Crud::PAGE_INDEX, $name, fn (Action $action) => EasyAdminActionHelper::toIconOnly(
                $action,
                $this->translator->trans($key, [], $domain),
            ));
        }

        return $actions
            // "exportSelection" leads the list as naming only it keeps batch order; reorder() disables priority and naming delete would throw
            ->reorder(Crud::PAGE_INDEX, ['exportSelection', Action::EDIT, 'viewOnSite', 'preview', 'duplicate'])
            ->reorder(Crud::PAGE_EDIT, ['viewOnSite', 'preview', 'duplicate'])
            ->reorder(Crud::PAGE_DETAIL, ['viewOnSite', 'preview', 'duplicate'])
            ->update(Crud::PAGE_INDEX, Action::DELETE, fn (Action $action) => EasyAdminActionHelper::toIconOnly(
                $action
                    ->setIcon('fa fa-box-archive')
                    ->askConfirmation(self::titledConfirmation('confirm.move_to_trash'))
                    ->displayIf(static fn (Page $page): bool => !$page->isDeleted()),
                $this->translator->trans('action.move_to_trash', [], 'config'),
            ))
            ->update(Crud::PAGE_DETAIL, Action::DELETE, static fn (Action $action): Action => $action
                ->setLabel(t('action.move_to_trash', [], 'config'))
                ->setIcon('fa fa-box-archive')
                ->askConfirmation(self::titledConfirmation('confirm.move_to_trash'))
                ->displayIf(static fn (Page $page): bool => !$page->isDeleted()))
            ->update(Crud::PAGE_INDEX, Action::EDIT, fn (Action $action) => EasyAdminActionHelper::toIconOnly(
                $action->displayIf(static fn (Page $page): bool => !$page->isDeleted()),
                $this->translator->trans('action.edit', [], 'EasyAdminBundle'),
            ))
            ->update(Crud::PAGE_DETAIL, Action::EDIT, static fn (Action $action): Action => $action->displayIf(static fn (Page $page): bool => !$page->isDeleted()))
        ;
    }

    // Everything a page CRUD can do sits behind the same "site-role-editor" role - only "exportSelection" (see configureActions()), the two trash actions and the three table exports below are stricter
    private function applyActionPermissions(Actions $actions, string $role): Actions
    {
        // Editors may trash but not restore or delete permanently, so those buttons are hidden rather than leading to their 403
        $adminRole = $this->configService->get('site-role-admin');

        return $actions
            ->setPermission(Action::INDEX, $role)
            ->setPermission(Action::NEW, $role)
            ->setPermission(Action::EDIT, $role)
            ->setPermission(Action::DELETE, $role)
            ->setPermission(Action::DETAIL, $role)
            ->setPermission('trash', $role)
            ->setPermission('restore', $adminRole)
            ->setPermission('deletePermanently', $adminRole)
            // Batch empty of the trash is admin only, display-level, the real guard being TrashBatchDeleteTrait and deleteEntity()
            ->setPermission(Action::BATCH_DELETE, $this->isTrash() ? $adminRole : $role)
            ->setPermission('viewOnSite', $role)
            ->setPermission('preview', $role)
            ->setPermission('duplicate', $role)
            ->setPermission('publishAsReplacement', $role)
            ->setPermission('qrcode', $role)
            ->setPermission('exportSql', $adminRole)
            ->setPermission('exportCsv', $adminRole)
            ->setPermission('exportJson', $adminRole)
        ;
    }

    // Only lists non-deleted pages by default, or deleted ones when viewing the trash
    #[\Override]
    public function createIndexQueryBuilder(
        SearchDto $searchDto,
        EntityDto $entityDto,
        FieldCollection $fields,
        FilterCollection $filters,
    ): QueryBuilder {
        return parent::createIndexQueryBuilder($searchDto, $entityDto, $fields, $filters)
            ->andWhere('entity.isDeleted = :isDeleted')
            ->setParameter('isDeleted', $this->isTrash())
        ;
    }

    #[\Override]
    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->showEntityActionsInlined()
            // Named in the editor's own language: with no label, EasyAdmin falls back on the class name and prints "Page", "Créer Page"
            ->setEntityLabelInSingular(t('label.page', [], 'site'))
            ->setEntityLabelInPlural(t('label.pages', [], 'site'))
            // The trash is the same screen as the pages, and says which of the two is shown rather than printing "Pages" over both
            ->setPageTitle(Crud::PAGE_INDEX, t($this->isTrash() ? 'action.trash' : 'label.pages', [], 'site'))
            // The page's own title, and the language written in, so that several tabs open on the back office can be told apart
            ->setPageTitle(Crud::PAGE_EDIT, $this->editPageTitle(...))
            ->setEntityPermission($this->configService->get('site-role-editor'))
            ->overrideTemplate('crud/index', '@c975LSite/management/page_crud_index.html.twig')
            ->overrideTemplate('crud/edit', '@c975LSite/management/page_crud_edit.html.twig')
            ->overrideTemplate('crud/new', '@c975LSite/management/page_crud_new.html.twig')
            ->addFormTheme('@c975LSite/management/page_crud_form_theme.html.twig')
        ;
    }

    // A confirmation naming the row it acts on, EasyAdmin handing the closure that row - one saved without a title is named by its id
    private static function titledConfirmation(string $key): \Closure
    {
        return static function (Page $page) use ($key): TranslatableMessage {
            $title = (string) $page->getTitle();

            return t($key, ['%title%' => '' !== $title ? $title : '#' . $page->getId()], 'site');
        };
    }

    // "Modifier « Accueil »", "Modifier « Accueil » (EN)" on a language screen, the page's own words escaped since EasyAdmin prints a page title raw
    private function editPageTitle(Page $page): TranslatableMessage
    {
        $title = htmlspecialchars((string) $page->getTitle());
        $contentLocale = $this->contentLocale();
        if (null !== $contentLocale) {
            $title .= ' (' . strtoupper($contentLocale) . ')';
        }

        return t('label.page_edit', ['%title%' => $title], 'site');
    }

    #[\Override]
    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add('title')
            ->add('slug')
            // Tells the content holders a screen reads (see components/Page/Blocks.html.twig), unpublished for good, from the pages visitors read
            ->add('isPublished')
            ->add('creation')
        ;
    }

    // Move to trash marks deleted and unpublished, keeping blocks; permanent removal is the trash's admin-only batch "Delete"
    #[\Override]
    public function deleteEntity(EntityManagerInterface $entityManager, mixed $page): void
    {
        // Decided by the screen the delete came from, never by the row alone: a replayed trashing of a page already there, or a stale trash selection holding one restored meanwhile, is left alone
        if ($page->isDeleted() !== $this->isTrash()) {
            return;
        }

        // From the trash, at the admin role like its row button - TrashBatchDeleteTrait checked it before the first row and says once what went, this holds EasyAdmin's single delete to the same bar
        if ($page->isDeleted()) {
            $this->denyAccessUnlessGranted((string) $this->configService->get('site-role-admin'));
            $this->pageTrash->purge($entityManager, $page);

            return;
        }

        $this->pageTrash->trash($entityManager, $page);
    }

    // The url of a trash row button, its csrf token in the query string - the action is a GET, which an <img> on a third-party page would otherwise fire on a logged-in admin
    private function trashActionUrl(string $action, Page $page, string $tokenId): string
    {
        return $this->adminUrlGenerator
            ->setController(self::class)
            ->setAction($action)
            ->setEntityId($page->getId())
            ->set('trash', 1)
            ->set('token', $this->csrfTokenManager->getToken($tokenId)->getValue())
            ->generateUrl();
    }

    // The trash listing both actions come back to, whether they ran or were refused
    private function trashIndexUrl(): string
    {
        return $this->adminUrlGenerator
            ->setController(self::class)
            ->setAction(Action::INDEX)
            ->set('trash', 1)
            ->generateUrl();
    }

    // Permanently removes the page and its blocks - only reachable once already in the trash
    #[AdminRoute('/{entityId}/delete-permanently')]
    public function deletePermanently(AdminContext $context, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted($this->configService->get('site-role-admin'));

        if (!$this->isCsrfTokenValid(self::DELETE_PERMANENTLY_CSRF_TOKEN, $request->query->getString('token'))) {
            return $this->redirect($this->trashIndexUrl());
        }

        $this->pageTrash->purge($entityManager, $context->getEntity()->getInstance());

        $this->addFlash('success', $this->translator->trans('flash.page_deleted_permanently', [], 'site'));

        return $this->redirect($this->trashIndexUrl());
    }

    // Restores from trash, reclaiming the real slug if archived by publishAsReplacement() and free, else warning to rename
    #[AdminRoute('/{entityId}/restore')]
    public function restore(AdminContext $context, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted($this->configService->get('site-role-admin'));

        if (!$this->isCsrfTokenValid(self::RESTORE_CSRF_TOKEN, $request->query->getString('token'))) {
            return $this->redirect($this->trashIndexUrl());
        }

        $page = $context->getEntity()->getInstance();

        // Back on its archived slug when still free, the admin told otherwise (see PageTrash::restore)
        $archivedSlug = $page->getArchivedSlug();
        if (!$this->pageTrash->restore($entityManager, $page)) {
            $this->addFlash('warning', $this->translator->trans('flash.page_restored_slug_taken', ['%slug%' => $archivedSlug], 'site'));
        }

        $this->addFlash('success', $this->translator->trans('flash.page_restored', [], 'site'));

        return $this->redirect($this->trashIndexUrl());
    }

    // Duplicates the page with all its content (blocks, medias, og-image) into a new page, unpublished and saved immediately - redirects straight to editing the copy
    #[AdminRoute('/{entityId}/duplicate')]
    public function duplicate(AdminContext $context, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted($this->configService->get('site-role-editor'));

        // A GET, so the token alone tells a click on the button from a request forged elsewhere
        if (!$this->isCsrfTokenValid(self::DUPLICATE_CSRF_TOKEN, $request->query->getString('token'))) {
            return $this->redirect($this->adminUrlGenerator->setController(self::class)->setAction(Action::INDEX)->generateUrl());
        }

        $copy = $this->clonePage($context->getEntity()->getInstance());

        $entityManager->persist($copy);
        $entityManager->flush();

        $this->addFlash('success', $this->translator->trans('flash.page_duplicated', [], 'site'));

        return $this->redirect(
            $this->adminUrlGenerator
                ->setController(self::class)
                ->setAction(Action::EDIT)
                ->setEntityId($copy->getId())
                ->generateUrl()
        );
    }

    // Builds (but does not persist) a clone of a page and all its content (blocks, medias, og-image), unpublished - used by duplicate()
    private function clonePage(Page $source): Page
    {
        $user = $this->currentUser();
        $now = new \DateTimeImmutable();
        $suffix = $this->translator->trans('label.copy_suffix', [], 'site');

        $titleSuffix = ' (' . $suffix . ')';
        $copy = new Page()
            ->setTitle(mb_substr($source->getTitle(), 0, self::TITLE_LENGTH - mb_strlen($titleSuffix)) . $titleSuffix)
            ->setSlug($this->pageSlugs->unique($source->getSlug() . '-' . $suffix, null))
            ->setSummarySocialNetwork($source->getSummarySocialNetwork())
            ->setPriority($source->getPriority())
            ->setChangeFrequency($source->getChangeFrequency())
            // Copies payload but not isIndexable, since the unpublished copy would be unreferenced at its first flush
            ->setOptions($source->getOptions())
            ->setIsMembersOnly($source->isMembersOnly())
            ->setIsPublished(false)
            ->setCreation($now)
            ->setModification($now);
        if (null !== $user) {
            $copy->setUser($user);
        }

        if (null !== $source->getOgImage()) {
            $copy->setOgImage($this->cloneMedia($source->getOgImage(), $user));
        }

        foreach ($source->getBlocks() as $block) {
            $copy->addBlock($this->cloneBlock($block, $user));
        }

        // What it says in the site's other languages goes with it, written once the copy is saved (see TranslationCopier)
        $this->translationCopier->copy(PageTranslator::OWNER, $source, $copy);

        return $copy;
    }

    // Swaps this page in for the replaced one by id: two flushes in one transaction so the live slug is never doubled nor lost, original trashed
    #[AdminRoute('/{entityId}/publish-as-replacement')]
    public function publishAsReplacement(AdminContext $context, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted($this->configService->get('site-role-editor'));

        $copy = $context->getEntity()->getInstance();

        // A GET swapping a page online: the token alone tells a click on the button from a request forged elsewhere
        if (!$this->isCsrfTokenValid(self::PUBLISH_AS_REPLACEMENT_CSRF_TOKEN, $request->query->getString('token'))) {
            return $this->redirect($this->adminUrlGenerator->setController(self::class)->setAction(Action::EDIT)->setEntityId($copy->getId())->generateUrl());
        }

        $original = $this->replacementTarget($copy, $request);
        if (null === $original) {
            return $this->redirect(
                $this->adminUrlGenerator
                    ->setController(self::class)
                    ->setAction(Action::EDIT)
                    ->setEntityId($copy->getId())
                    ->generateUrl()
            );
        }

        $originalSlug = $original->getSlug();
        // Read before the swap, as the first flush unpublishes the original and resets its isIndexable to false
        $originalIsIndexable = $original->isIndexable();

        $entityManager->wrapInTransaction(function () use ($entityManager, $original, $copy, $originalSlug, $originalIsIndexable): void {
            $original
                ->setArchivedSlug($originalSlug)
                ->setSlug($this->pageSlugs->unique($originalSlug . '-archived', $original))
                ->setIsPublished(false)
                ->setIsDeleted(true)
                ->setModification(new \DateTimeImmutable());
            $entityManager->flush();

            $copy
                ->setSlug($originalSlug)
                ->setIsPublished(true)
                // Re-references the copy with the slug, after creation unreferenced it, else an indexed url would silently turn noindex
                ->setIsIndexable($originalIsIndexable)
                ->setReplaces(null)
                ->setModification(new \DateTimeImmutable());
            $entityManager->flush();
        });

        $this->addFlash('success', $this->translator->trans('flash.page_replaced', [], 'site'));

        return $this->redirect(
            $this->adminUrlGenerator
                ->setController(self::class)
                ->setAction(Action::EDIT)
                ->setEntityId($copy->getId())
                ->generateUrl()
        );
    }

    // Page to take over, or null after flashing why: home page, trashed or published copies are refused even via a stale link
    private function replacementTarget(Page $copy, Request $request): ?Page
    {
        if ('home' === $copy->getSlug() || $copy->isDeleted() || $copy->isPublished()) {
            $this->addFlash('danger', $this->translator->trans('flash.page_cannot_replace', [], 'site'));

            return null;
        }

        $originalId = $request->query->getInt('replaces') ?: $copy->getReplaces();
        $original = null !== $originalId ? $this->pageRepository->find($originalId) : null;

        // Rejects a target already archived (mangled slug) and a page replacing itself, which would leave it published and deleted at once
        if (null === $original || null !== $original->getArchivedSlug() || $original->getId() === $copy->getId()) {
            $this->addFlash('danger', $this->translator->trans('flash.page_to_replace_not_found', [], 'site'));

            return null;
        }

        return $original;
    }

    // Clones a block (kind, data, animation, position, hidden), its medias and its slots - used when duplicating a page
    private function cloneBlock(Block $source, ?UserInterface $user): Block
    {
        $copy = new Block()
            ->setKind($source->getKind())
            ->setPosition($source->getPosition())
            ->setData($source->getData())
            ->setAnimation($source->getAnimation())
            ->setHidden($source->isHidden())
            ->setShowFrom($source->getShowFrom())
            ->setShowUntil($source->getShowUntil());
        if (null !== $user) {
            $copy->setUser($user);
        }

        foreach ($source->getMedias() as $media) {
            $copy->addMedia($this->cloneMedia($media, $user));
        }

        // Recursive: a container block (columns...) holds its content in child blocks, themselves possibly containers
        foreach ($source->getSlots() as $slot) {
            $copy->addSlot($this->cloneBlock($slot, $user));
        }

        // What it says in the site's other languages goes with it, written once the copy is saved (see TranslationCopier)
        $this->translationCopier->copy(Translation::OWNER_BLOCK, $source, $copy);

        return $copy;
    }

    // Clones a media with its file using Vich's ReplacingFile, a plain File being silently ignored; the source file is left untouched
    private function cloneMedia(Media $source, ?UserInterface $user): Media
    {
        $copy = new Media()
            ->setRole($source->getRole())
            ->setAlt($source->getAlt())
            ->setLabel($source->getLabel())
            ->setWidth($source->getWidth())
            ->setHeight($source->getHeight())
            ->setCssClasses($source->getCssClasses())
            ->setAbove($source->isAbove())
            ->setCredits($source->getCredits())
            ->setRightsReserved($source->isRightsReserved())
            ->setPosition($source->getPosition());
        if (null !== $user) {
            $copy->setUser($user);
        }

        $filename = $source->getFilename();
        if (null !== $filename) {
            $path = $this->getParameter('kernel.project_dir') . '/public/' . $filename;
            if (is_file($path)) {
                $copy->setFile(new ReplacingFile($path));
            }
        }

        // What it says in the site's other languages goes with it, written once the copy is saved (see TranslationCopier)
        $this->translationCopier->copy(Translation::OWNER_MEDIA, $source, $copy);

        return $copy;
    }

    // New page from a zone missing its page gets the slug prefilled, left unpublished as content holders are read through zones
    #[\Override]
    public function createEntity(string $entityFqcn): Page
    {
        $page = new Page()->setIsMembersOnly($this->configService->getBool($this->configService->get('site-pages-members-only')));
        $slug = $this->requestStack->getCurrentRequest()?->query->get('slug');
        if (\is_string($slug) && '' !== $slug) {
            $page->setSlug($slug);
            $this->pageSlugs->normalize($page);
        }

        return $page;
    }

    // New page - Builds a unique slug from a base string (slugified), appending -2, -3... on collision, then takes its urls back from any redirect left on them
    #[\Override]
    public function persistEntity(EntityManagerInterface $entityManager, mixed $page): void
    {
        $this->pageSlugs->prepareNew($entityManager, $page);
        $page->setCreation(new \DateTimeImmutable());
        $page->setModification(new \DateTimeImmutable());
        $this->setUser($page);

        parent::persistEntity($entityManager, $page);
    }

    // Updated page - Resyncs the slug when the title changes, then creates a redirect from the old slug when it changes on an already published page
    #[\Override]
    public function updateEntity(EntityManagerInterface $entityManager, mixed $page): void
    {
        $this->pageSlugs->prepareUpdate($entityManager, $page);

        $page->setModification(new \DateTimeImmutable());
        $this->setUser($page);

        parent::updateEntity($entityManager, $page);
    }

    // The page's own url for the sharing-debugger note under the form (see page_crud_edit.html.twig), a published page alone carrying one a social network can read
    #[\Override]
    public function configureResponseParameters(KeyValueStore $responseParameters): KeyValueStore
    {
        if (Crud::PAGE_EDIT === $responseParameters->get('pageName')) {
            $page = $responseParameters->get('entity')?->getInstance();

            if ($page instanceof Page && $page->isPublished()) {
                $responseParameters->set('page_public_path', $this->pagePath($page));
            }

            // The language tabs above the form, shared with every other screen that has a language of its own (see ContentLocaleScreen)
            if ($page instanceof Page && null !== $page->getId()) {
                $this->contentLocaleScreen->addParameters($responseParameters, self::class, $page->getId(), $this->pageTranslator->getTranslatableLocales(), $this->contentLocale());
            }
        }

        return $responseParameters;
    }

    // Public path: preview link if unpublished, else home or slug with language prefix; previews have no localised route
    private function pagePath(Page $page, ?string $locale = null): string
    {
        return $page->isPublished()
            ? $this->pagePublicUrlResolver->resolvePath($page, $locale)
            : $this->generateUrl('page_preview', ['page' => $page->getSlug()]);
    }

    // Absolute, public-facing URL of the page (site-url + its path), used for the QR code
    private function buildPageUrl(Page $page, ?string $locale = null): string
    {
        return rtrim((string) $this->configService->get('site-url'), '/') . $this->pagePath($page, $locale);
    }

    // Defines the user for the page
    private function setUser(Page $page): void
    {
        if (null !== $user = $this->currentUser()) {
            $page->setUser($user);
        }
    }

    // Security only guarantees its own UserInterface, the c975L entities relate to the one the application's User entity implements through the scaffold
    private function currentUser(): ?UserInterface
    {
        $user = $this->security->getUser();

        return $user instanceof UserInterface ? $user : null;
    }

    // The QR code pointing to the page, shown in the edit view (see page_crud_edit.html.twig) - drawn once, then read from the cache (see QrCodeGenerator)
    #[AdminRoute('/{entityId}/qrcode')]
    public function qrcode(AdminContext $context, QrCodeGenerator $qrCodeGenerator): Response
    {
        $this->denyAccessUnlessGranted($this->configService->get('site-role-editor'));

        $page = $context->getEntity()->getInstance();

        // A page deleted since the screen was drawn leaves nothing to point the code at
        if (!$page instanceof Page) {
            throw $this->createNotFoundException();
        }

        // The language the screen was opened on, when it is not the one the page was written in (see contentLocale)
        $image = $qrCodeGenerator->generate($this->buildPageUrl($page, $this->contentLocale()), new QrCodeOptions(size: 250, margin: 10));

        return $qrCodeGenerator->response($image, $context->getRequest());
    }

    #[AdminRoute]
    public function exportSql(AdminContext $context): Response
    {
        $this->denyAccessUnlessGranted($this->configService->get('site-role-admin'));

        return $this->tableExporter->export(ExportFormat::Sql, 'site_page', $this->fetchExportRows());
    }

    #[AdminRoute]
    public function exportCsv(AdminContext $context): Response
    {
        $this->denyAccessUnlessGranted($this->configService->get('site-role-admin'));

        return $this->tableExporter->export(ExportFormat::Csv, 'site_page', $this->fetchExportRows());
    }

    #[AdminRoute]
    public function exportJson(AdminContext $context): Response
    {
        $this->denyAccessUnlessGranted($this->configService->get('site-role-admin'));

        return $this->tableExporter->export(ExportFormat::Json, 'site_page', $this->fetchExportRows());
    }

    private function fetchExportRows(): array
    {
        return $this->connection->fetchAllAssociative('SELECT * FROM `site_page` ORDER BY `id`');
    }

    // Exports checked pages with blocks and Media as a zip for PageImportProvider, so ids need not match; restricted to site-role-admin
    #[AdminRoute]
    public function exportSelection(AdminContext $context, BatchActionDto $batchActionDto): Response
    {
        $this->denyAccessUnlessGranted($this->configService->get('site-role-admin'));

        if (Page::class !== $batchActionDto->getEntityFqcn()) {
            throw new BadRequestHttpException();
        }

        if (!$this->isCsrfTokenValid('ea-batch-action-exportSelection-' . $batchActionDto->getEntityFqcn(), $batchActionDto->getCsrfToken())) {
            return $this->redirect($this->adminUrlGenerator->setController(self::class)->setAction(Action::INDEX)->generateUrl());
        }

        $pages = $this->pageRepository->findBy(['id' => $batchActionDto->getEntityIds()]);
        $data = $this->pageExportProvider->serialize($pages);

        return $this->contentExporter->export(PageImportProvider::KIND, $data['items'], $data['files']);
    }
}

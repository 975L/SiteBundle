<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Controller\Management;

use c975L\ConfigBundle\Management\ContentLocaleScreen;
use c975L\ConfigBundle\Management\EasyAdminActionHelper;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\SiteBundle\Entity\CollectionGroup;
use c975L\SiteBundle\Entity\CollectionItem;
use c975L\SiteBundle\Repository\CollectionGroupRepository;
use c975L\SiteBundle\Repository\CollectionItemRepository;
use c975L\SiteBundle\Service\CollectionItemSlugs;
use c975L\SiteBundle\Service\CollectionItemTranslator;
use c975L\UiBundle\Form\VichImageOptions;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldInterface;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\SlugField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Intl\Locales;
use Symfony\Contracts\Translation\TranslatorInterface;
use Vich\UploaderBundle\Form\Type\VichImageType;

use function Symfony\Component\Translation\t;

// Generic title/description/image/link item in a CollectionGroup, exposed one source per group to UiBundle's "collection" block
class CollectionItemCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly TranslatorInterface $translator,
        private readonly CollectionItemSlugs $collectionItemSlugs,
        private readonly CollectionItemRepository $collectionItemRepository,
        private readonly CollectionGroupRepository $collectionGroupRepository,
        private readonly AdminUrlGenerator $adminUrlGenerator,
        private readonly RequestStack $requestStack,
        private readonly ContentLocaleScreen $contentLocaleScreen,
        private readonly CollectionItemTranslator $collectionItemTranslator,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return CollectionItem::class;
    }

    // Items only ever make sense scoped to one collection - without a resolvable ?collectionGroup=<id>, bounces back to CollectionCrudController's own list instead of showing an ambiguous/empty grid
    #[\Override]
    public function index(AdminContext $context): KeyValueStore | Response
    {
        if (null === $this->currentCollectionGroup()) {
            return $this->redirectToCollectionsList();
        }

        return parent::index($context);
    }

    // Same guard as index() - reachable directly (e.g. a stale bookmark) without ever having browsed into a collection first
    #[\Override]
    public function new(AdminContext $context): KeyValueStore | Response
    {
        if (null === $this->currentCollectionGroup()) {
            return $this->redirectToCollectionsList();
        }

        return parent::new($context);
    }

    // An admin url of this very screen, carrying the collection everything here is scoped by
    private function scopedUrl(string $action): string
    {
        return $this->adminUrlGenerator
            ->setController(self::class)
            ->setAction($action)
            ->set('collectionGroup', $this->currentCollectionGroup()?->getId())
            ->generateUrl();
    }

    private function redirectToCollectionsList(): Response
    {
        return $this->redirect($this->adminUrlGenerator
            ->setController(CollectionCrudController::class)
            ->setAction(Action::INDEX)
            ->generateUrl());
    }

    #[\Override]
    public function createIndexQueryBuilder(...$args): QueryBuilder
    {
        $qb = parent::createIndexQueryBuilder(...$args)
            ->addOrderBy('entity.position', \SortDirection::Ascending)
        ;

        $collectionGroup = $this->currentCollectionGroup();
        if (null !== $collectionGroup) {
            $qb->andWhere('entity.collectionGroup = :collectionGroup')->setParameter('collectionGroup', $collectionGroup);
        }

        return $qb;
    }

    #[\Override]
    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular(t('label.collection_item', [], 'site'))
            ->setEntityLabelInPlural(t('label.collection_items', [], 'site'))
            ->setEntityPermission($this->configService->get('site-role-editor'))
            ->setDefaultSort(['position' => 'ASC'])
            ->showEntityActionsInlined()
            ->overrideTemplate('crud/index', '@c975LSite/management/collection_item_crud_index.html.twig')
            ->overrideTemplate('crud/edit', '@c975LSite/management/collection_item_crud_edit.html.twig')
            ->overrideTemplate('crud/new', '@c975LSite/management/collection_item_crud_new.html.twig')
            // Drag reorder sees only the current page, filtered to one collection, 100 being a safety margin
            ->setPaginatorPageSize(100)
        ;
    }

    #[\Override]
    public function configureActions(Actions $actions): Actions
    {
        $role = $this->configService->get('site-role-editor');

        // Back to CollectionCrudController's own list - mirroring PageCrudController's own trash toggle
        $backToCollectionsAction = Action::new('collections', t('label.collections', [], 'site'), 'fas fa-layer-group')
            ->linkToUrl(fn () => $this->adminUrlGenerator
                ->setController(CollectionCrudController::class)
                ->setAction(Action::INDEX)
                ->generateUrl())
            ->createAsGlobalAction()
        ;

        // Lets the admin back out of a create/edit without saving, to the index of the collection it has to carry (see $scoped below)
        $cancelAction = EasyAdminActionHelper::cancel($this->translator->trans('action.cancel', [], 'EasyAdminBundle'))
            ->linkToUrl(fn (): string => $this->scopedUrl(Action::INDEX));

        // The very same edit screen, opened on another language - shown only where the site declares more than one
        $translateAction = EasyAdminActionHelper::toIconOnly(
            $this->contentLocaleScreen->action('translate', t('action.translate', [], 'site'), 'fa fa-language', $this->collectionItemTranslator->getTranslatableLocales())
                ->displayIf(fn (): bool => $this->collectionItemTranslator->isActive()),
            $this->translator->trans('action.translate', [], 'site'),
        );

        // EasyAdmin's own Edit and Delete as icons on the list, their label kept as the title
        EasyAdminActionHelper::iconOnlyDefaults($actions, $this->translator);

        return $actions
            ->add(Crud::PAGE_INDEX, $backToCollectionsAction)
            ->add(Crud::PAGE_INDEX, $translateAction)
            ->add(Crud::PAGE_NEW, $cancelAction)
            ->add(Crud::PAGE_EDIT, $cancelAction)
            // EasyAdmin's url generator drops "?collectionGroup=", so "Nouveau" had no collection and bounced back to the list
            ->update(Crud::PAGE_INDEX, Action::NEW, fn (Action $action) => $action->linkToUrl(
                fn (): string => $this->scopedUrl(Action::NEW),
            ))
            ->setPermission(Action::INDEX, $role)
            ->setPermission('collections', $role)
            ->setPermission('translate', $role)
            ->setPermission(Action::NEW, $role)
            ->setPermission(Action::EDIT, $role)
            ->setPermission(Action::DELETE, $role)
            // Detail adds no information beyond what edit already shows
            ->disable(Action::DETAIL)
        ;
    }

    // Persists drag order for one collection, rechecking submitted ids against the submitted group rather than trusting them
    #[AdminRoute(path: '/reorder', options: ['methods' => ['POST']])]
    public function reorder(Request $request, EntityManagerInterface $entityManager): JsonResponse
    {
        $this->denyAccessUnlessGranted($this->configService->get('site-role-editor'));

        $payload = json_decode($request->getContent(), true) ?? [];
        if (!$this->isCsrfTokenValid('collection_item_reorder', $payload['_token'] ?? null)) {
            throw $this->createAccessDeniedException();
        }

        $ids = array_map(intval(...), (array) ($payload['ids'] ?? []));
        $itemsById = $this->itemsScopedToCollection($ids, (int) ($payload['group'] ?? 0));

        $positions = [];
        foreach (array_values($ids) as $position => $id) {
            if (isset($itemsById[$id])) {
                $itemsById[$id]->setPosition($position);
                $positions[$id] = $position;
            }
        }

        $entityManager->flush();

        // What was persisted, so the index shows the new numbers without a reload
        return new JsonResponse(['positions' => $positions]);
    }

    // The submitted items keyed by id - an id belonging to another collection is refused outright rather than silently reordered
    private function itemsScopedToCollection(array $ids, int $collectionGroupId): array
    {
        $itemsById = [];
        foreach ($this->collectionItemRepository->findBy(['id' => $ids]) as $item) {
            if ($item->getCollectionGroup()?->getId() !== $collectionGroupId) {
                throw $this->createAccessDeniedException();
            }
            $itemsById[$item->getId()] = $item;
        }

        return $itemsById;
    }

    #[\Override]
    public function configureFields(string $pageName): iterable
    {
        // Same edit screen in another language, holding only what that language says (image, link, slug and place are shared)
        $contentLocale = Crud::PAGE_EDIT === $pageName ? $this->contentLocale() : null;
        $item = null !== $contentLocale ? $this->getContext()?->getEntity()->getInstance() : null;
        if (null !== $contentLocale && $item instanceof CollectionItem) {
            return $this->translationFields($item, $contentLocale);
        }

        return [
            IdField::new('id')->onlyOnIndex(),

            TextField::new('title')
                ->setLabel(t('label.title', [], 'ui')),

            SlugField::new('slug')
                ->setLabel(t('label.slug', [], 'site'))
                ->setTargetFieldName('title')
                ->setRequired(true)
                ->setHelp(t('label.collection_item_slug_help', [], 'site')),

            // Opts this textarea into UiBundle's rephrase button, off by default there for non-prose values
            TextareaField::new('description')
                ->setLabel(t('label.description', [], 'ui'))
                ->setFormTypeOption('attr', ['data-ai-rephrase' => 'true'])
                ->hideOnIndex(),

            TextField::new('url')
                ->setLabel(t('label.url', [], 'ui'))
                ->hideOnIndex(),

            IntegerField::new('position')
                ->setLabel(t('label.position', [], 'site'))
                ->setFormTypeOption('attr', ['class' => 'ui-sort-position']),

            Field::new('file')
                ->setLabel(t('label.image', [], 'site'))
                ->setFormType(VichImageType::class)
                ->setFormTypeOptions(VichImageOptions::default())
                ->onlyOnForms(),

            TextField::new('filename')
                ->setLabel(t('label.image', [], 'site'))
                ->onlyOnIndex(),
        ];
    }

    // New items take their collection from context, set here since EasyAdmin validates createEntity()'s result before persisting
    #[\Override]
    public function createEntity(string $entityFqcn): CollectionItem
    {
        $collectionItem = new CollectionItem();
        $collectionItem->setCollectionGroup($this->currentCollectionGroup());

        return $collectionItem;
    }

    #[\Override]
    public function persistEntity(EntityManagerInterface $entityManager, mixed $collectionItem): void
    {
        $this->collectionItemSlugs->apply($collectionItem);

        parent::persistEntity($entityManager, $collectionItem);
    }

    // Updated item - re-slugifies (see CollectionItemSlugs) in case the slug was hand-edited into something colliding within its own collection
    #[\Override]
    public function updateEntity(EntityManagerInterface $entityManager, mixed $collectionItem): void
    {
        $this->collectionItemSlugs->apply($collectionItem);

        parent::updateEntity($entityManager, $collectionItem);
    }

    // The language this item is being written in, when it is not the one the site was written in (see ContentLocaleScreen)
    private function contentLocale(): ?string
    {
        return $this->contentLocaleScreen->locale($this->collectionItemTranslator->getTranslatableLocales());
    }

    // What a language screen offers: the item's title and description, unmapped - what is written here belongs to the translation table, and mapped back it would overwrite the text the item was written in
    /** @return list<FieldInterface> */
    private function translationFields(CollectionItem $item, string $locale): array
    {
        $values = $this->collectionItemTranslator->promptValues($item, $locale);

        return [
            FormField::addFieldset(t('label.fieldset_this_language', ['%language%' => Locales::getName($locale, $locale)], 'site'))
                ->setHelp(t('label.fieldset_this_language_help', [], 'site')),
            TextField::new('title')
                ->setLabel(t('label.title', [], 'ui'))
                ->setRequired(false)
                ->setFormTypeOption('mapped', false)
                ->setFormTypeOption('data', $values['title']),
            TextareaField::new('description')
                ->setLabel(t('label.description', [], 'ui'))
                ->setRequired(false)
                ->setFormTypeOption('mapped', false)
                ->setFormTypeOption('data', $values['description'])
                ->setFormTypeOption('attr', ['data-ai-rephrase' => 'true']),
        ];
    }

    // What the language tabs at the top of the edit screen need, and nothing at all where the site declares a single language
    #[\Override]
    public function configureResponseParameters(KeyValueStore $responseParameters): KeyValueStore
    {
        $responseParameters = parent::configureResponseParameters($responseParameters);

        $item = $responseParameters->get('entity')?->getInstance();
        if (Crud::PAGE_EDIT === $responseParameters->get('pageName') && $item instanceof CollectionItem && null !== $item->getId() && $this->collectionItemTranslator->isActive()) {
            $this->contentLocaleScreen->addParameters($responseParameters, self::class, $item->getId(), $this->collectionItemTranslator->getTranslatableLocales(), $this->contentLocale());
        }

        return $responseParameters;
    }

    // What a language screen wrote, handed over to be stored on the flush that saves the item and never before it (see ContentLocaleScreen::stageOnSubmit)
    #[\Override]
    public function createEditFormBuilder(EntityDto $entityDto, KeyValueStore $formOptions, AdminContext $context): FormBuilderInterface
    {
        $formBuilder = parent::createEditFormBuilder($entityDto, $formOptions, $context);
        $contentLocale = $this->contentLocale();

        $this->contentLocaleScreen->stageOnSubmit(
            $formBuilder,
            $contentLocale,
            CollectionItemTranslator::FIELDS,
            function (object $entity, array $values) use ($contentLocale): void {
                if ($entity instanceof CollectionItem && null !== $contentLocale) {
                    $this->collectionItemTranslator->stage($entity, $contentLocale, $values);
                }
            }
        );

        return $formBuilder;
    }

    private function currentCollectionGroup(): ?CollectionGroup
    {
        $id = $this->requestStack->getCurrentRequest()?->query->get('collectionGroup');

        return is_numeric($id) ? $this->collectionGroupRepository->find((int) $id) : null;
    }
}

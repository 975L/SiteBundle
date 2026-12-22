<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Tests\Controller\Management;

use c975L\ConfigBundle\Entity\Redirect;
use c975L\ConfigBundle\Management\ContentLocaleScreen;
use c975L\ConfigBundle\Repository\RedirectRepository;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\Export\ContentExporter;
use c975L\ConfigBundle\Service\Export\ExportFormat;
use c975L\ConfigBundle\Service\Export\TableExporter;
use c975L\ConfigBundle\Service\SiteLocales;
use c975L\SiteBundle\Controller\Management\PageCrudController;
use c975L\SiteBundle\Entity\Page;
use c975L\SiteBundle\Form\Type\PageHealthCheckPanelType;
use c975L\SiteBundle\Form\Type\PageQrCodeType;
use c975L\SiteBundle\Management\PageExportProvider;
use c975L\SiteBundle\Repository\PageRepository;
use c975L\SiteBundle\Service\PagePublicUrlResolver;
use c975L\SiteBundle\Service\PageSlugs;
use c975L\SiteBundle\Service\PageTranslator;
use c975L\SiteBundle\Service\PageTrash;
use c975L\UiBundle\Contract\SocialContentStatusProviderInterface;
use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Entity\Media;
use c975L\UiBundle\Entity\Translation;
use c975L\UiBundle\Management\BlockDataExporter;
use c975L\UiBundle\Service\BlockMoveRowAttrBuilder;
use c975L\UiBundle\Service\ContentTranslator;
use c975L\UiBundle\Service\MediaTranslator;
use c975L\UiBundle\Service\QrCodeGenerator;
use c975L\UiBundle\Service\TranslationCopier;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\UnitOfWork;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FilterCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\EA;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Context\CrudContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Orm\EntityRepositoryInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Provider\AdminContextProviderInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Registry\AdminControllerRegistryInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Router\AdminRouteGeneratorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\BatchActionDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use EasyCorp\Bundle\EasyAdminBundle\Provider\AdminContextProvider;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Adapter\TagAwareAdapter;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

// App\Entity\User (the type Page::setUser() actually requires) belongs to the consuming application, not to this standalone bundle checkout - so Security::getUser() is always stubbed to null here, covering the "nobody logged in" branch only, same limitation as UiBundle's BlockUserListenerTest
class PageCrudControllerTest extends TestCase
{
    private function createContainer(array $services): Container
    {
        $container = new Container();
        foreach ($services as $id => $service) {
            $container->set($id, $service);
        }

        return $container;
    }

    private function createAuthorizationChecker(bool $granted): AuthorizationCheckerInterface
    {
        $checker = $this->createStub(AuthorizationCheckerInterface::class);
        $checker->method('isGranted')->willReturn($granted);

        return $checker;
    }

    // addFlash() needs a session-backed request_stack service
    private function createRequestStackWithSession(): RequestStack
    {
        $session = new Session(new MockArraySessionStorage());
        $request = new Request();
        $request->setSession($session);

        $requestStack = new RequestStack([$request]);

        return $requestStack;
    }

    // AdminUrlGenerator is final - can't be mocked, so it's built for real with stubbed interface collaborators, matching how the framework itself wires it
    private function createAdminUrlGenerator(string $generatedUrl = '/management/pages'): AdminUrlGenerator
    {
        $adminControllers = $this->createStub(AdminControllerRegistryInterface::class);
        $adminControllers->method('getDashboardCount')->willReturn(1);
        $adminControllers->method('getFirstDashboard')->willReturn('App\\Controller\\Management\\DashboardController');
        $adminControllers->method('getFirstDashboardRoute')->willReturn('admin');

        $routeGenerator = $this->createStub(AdminRouteGeneratorInterface::class);
        $routeGenerator->method('findRouteName')->willReturn('admin');

        $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willReturn($generatedUrl);

        return new AdminUrlGenerator(
            $this->createStub(AdminContextProviderInterface::class),
            $urlGenerator,
            $adminControllers,
            $routeGenerator,
            new ArrayAdapter(),
        );
    }

    // AdminContextProvider is final too, but trivial enough (just reads a request attribute) to build for real instead - avoids needing to mock it
    private function createAdminContextProvider(?AdminContext $context = null): AdminContextProvider
    {
        $requestStack = new RequestStack();
        if (null !== $context) {
            $request = new Request();
            $request->attributes->set('easyadmin_context', $context);
            $requestStack->push($request);
        }

        return new AdminContextProvider($requestStack);
    }

    // A test passes only the collaborators it asserts on, keyed by constructor parameter name; the rest are stubbed
    private function createController(array $services = []): PageCrudController
    {
        $services += $this->createControllerServices($services);

        // The real ones, on the very repositories and languages the test hands over, so the slugs and redirects they write are those the test asserts on
        $pageSlugs = new PageSlugs($services['pageRepository'], $services['redirectRepository'], $services['slugger'], $services['siteLocales'], $services['pageTranslator']);

        return new PageCrudController(
            $services['security'],
            $services['configService'],
            $services['adminUrlGenerator'],
            $services['translator'],
            new PageTrash($pageSlugs, $services['redirectRepository'], $services['pageRepository']),
            $services['pageRepository'],
            $services['adminContextProvider'],
            $services['requestStack'],
            $services['connection'],
            $services['tableExporter'],
            $services['contentExporter'],
            $services['pageExportProvider'],
            $services['blockMoveRowAttrBuilder'],
            $services['csrfTokenManager'],
            $services['pageTranslator'],
            $services['siteLocales'],
            $services['pagePublicUrlResolver'],
            $services['translationCopier'],
            // Built on the very request stack, url generator and languages the test hands over, so a screen opened on a language reads it off the same request
            $services['contentLocaleScreen'] ?? new ContentLocaleScreen($services['requestStack'], $services['adminUrlGenerator'], $services['siteLocales']),
            $pageSlugs,
            // Null as on a site without SocialBundle, but in the tests about the social column
            $services['socialStatuses'] ?? null,
            // Null as on a construction that leaves it out, but in the tests about the share image of a language
            $services['mediaTranslator'] ?? null,
        );
    }

    // Default collaborators; the page repository is read from the overrides first, so an overridden one also backs the export provider
    // What the page and each of its blocks say in the site's other languages go with its copy, written once it is saved (see TranslationCopier)
    public function testTheCopyOfAPageCarriesItsTranslations(): void
    {
        $copied = [];
        $translationCopier = $this->createStub(TranslationCopier::class);
        $translationCopier->method('copy')->willReturnCallback(static function (string $ownerType) use (&$copied): void {
            $copied[] = $ownerType;
        });

        $page = new Page()->setTitle('Nos ateliers')->setSlug('nos-ateliers');
        $page->addBlock(new Block()->setKind('text'));

        $this->invokePrivate($this->createController(['translationCopier' => $translationCopier]), 'clonePage', [$page]);

        $this->assertSame([Translation::OWNER_BLOCK, PageTranslator::OWNER], $copied);
    }

    private function createControllerServices(array $services): array
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);

        $pageRepository = $services['pageRepository'] ?? $this->createStub(PageRepository::class);

        return [
            'security' => $this->createStub(Security::class),
            'configService' => $this->createConfigService(),
            'adminUrlGenerator' => $this->createAdminUrlGenerator(),
            'translator' => $translator,
            'redirectRepository' => $this->createStub(RedirectRepository::class),
            'pageRepository' => $pageRepository,
            'adminContextProvider' => $this->createAdminContextProvider(),
            'requestStack' => new RequestStack(),
            'slugger' => new AsciiSlugger(),
            'connection' => $this->createStub(Connection::class),
            'tableExporter' => $this->createStub(TableExporter::class),
            'contentExporter' => $this->createStub(ContentExporter::class),
            'pageExportProvider' => new PageExportProvider($pageRepository, new BlockDataExporter(sys_get_temp_dir())),
            'blockMoveRowAttrBuilder' => $this->createBlockMoveRowAttrBuilder(),
            'csrfTokenManager' => $this->createCsrfTokenManager(true),
            // A site declaring a single language, which is what every one of these tests describes: the "Translate" action never shows
            'pageTranslator' => $services['pageTranslator'] ?? $this->createStub(PageTranslator::class),
            // The site declares a single language in every test but the ones about the language selector
            'siteLocales' => $services['siteLocales'] ?? new SiteLocales([], 'fr'),
            // What the QR code points at, the language screen asking it for that language's own url
            'pagePublicUrlResolver' => $services['pagePublicUrlResolver'] ?? $this->createStub(PagePublicUrlResolver::class),
            // What a duplicated page says in the site's other languages, carried over to its copy
            'translationCopier' => $services['translationCopier'] ?? $this->createStub(TranslationCopier::class),
        ];
    }

    private function createConfigService(): ConfigServiceInterface
    {
        $service = $this->createStub(ConfigServiceInterface::class);
        $service->method('get')->willReturn('ROLE_EDITOR');

        return $service;
    }

    private function invokePrivate(PageCrudController $controller, string $method, array $args = []): mixed
    {
        return new \ReflectionMethod($controller, $method)->invoke($controller, ...$args);
    }

    private function createAdminContext(?Page $page): AdminContext
    {
        $entityDto = new EntityDto(Page::class, new ClassMetadata(Page::class), null, $page);

        return AdminContext::forTesting(crudContext: CrudContext::forTesting(entityDto: $entityDto));
    }

    // --- persistEntity ------------------------------------------------------------------------------

    // A real builder over stubs: what these tests assert is the row_attr a field ends up carrying, not the builder's own wiring (covered by UiBundle)
    private function createBlockMoveRowAttrBuilder(string $url = '/admin/ui/block/move', string $token = 'token123'): BlockMoveRowAttrBuilder
    {
        $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willReturn($url);

        $csrfTokenManager = $this->createStub(CsrfTokenManagerInterface::class);
        $csrfTokenManager->method('getToken')->willReturn(new CsrfToken(BlockMoveRowAttrBuilder::ROUTE, $token));

        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);

        return new BlockMoveRowAttrBuilder($urlGenerator, $csrfTokenManager, $translator);
    }

    public function testPersistEntitySetsDatesSlugifiesAndDelegatesToParent(): void
    {
        $controller = $this->createController();
        $page = new Page()->setTitle('New Page')->setSlug('Néw Pägé!');

        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->expects($this->once())->method('persist')->with($page);
        $manager->expects($this->once())->method('flush');

        $controller->persistEntity($manager, $page);

        $this->assertNotNull($page->getCreation());
        $this->assertNotNull($page->getModification());
        $this->assertSame('new-page', $page->getSlug());
    }

    public function testPersistEntityLeavesUserNullWhenNobodyIsLoggedIn(): void
    {
        $controller = $this->createController();
        $page = new Page()->setTitle('New Page')->setSlug('new-page');

        $controller->persistEntity($this->createStub(EntityManagerInterface::class), $page);

        $this->assertNull($page->getUser());
    }

    // --- updateEntity --------------------------------------------------------------------------------

    private function createManagerWithOriginalData(array $originalData): EntityManagerInterface
    {
        $unitOfWork = $this->createStub(UnitOfWork::class);
        $unitOfWork->method('getOriginalEntityData')->willReturn($originalData);

        $manager = $this->createStub(EntityManagerInterface::class);
        $manager->method('getUnitOfWork')->willReturn($unitOfWork);

        return $manager;
    }

    public function testUpdateEntitySetsModificationDateAndDelegatesToParent(): void
    {
        $page = new Page()->setTitle('Same Title')->setSlug('same-title');

        $unitOfWork = $this->createStub(UnitOfWork::class);
        $unitOfWork->method('getOriginalEntityData')->willReturn(['slug' => 'same-title', 'title' => 'Same Title']);

        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->method('getUnitOfWork')->willReturn($unitOfWork);
        $manager->expects($this->once())->method('persist')->with($page);
        $manager->expects($this->once())->method('flush');

        $this->createController()->updateEntity($manager, $page);

        $this->assertNotNull($page->getModification());
    }

    // Resyncs the slug from the new title, mirroring SlugField's own JS behavior server-side (see the "title-confirm" Stimulus controller referenced in configureFields)
    public function testUpdateEntityResyncsSlugWhenTitleChanges(): void
    {
        $page = new Page()->setTitle('Renamed Page')->setSlug('old-title');

        $manager = $this->createManagerWithOriginalData(['slug' => 'old-title', 'title' => 'Old Title']);

        $this->createController()->updateEntity($manager, $page);

        $this->assertSame('renamed-page', $page->getSlug());
    }

    // The home page's slug is fixed regardless of title changes (see isHomePage in configureFields)
    public function testUpdateEntityDoesNotResyncSlugForHomePage(): void
    {
        $page = new Page()->setTitle('Renamed Home')->setSlug('home');

        $manager = $this->createManagerWithOriginalData(['slug' => 'home', 'title' => 'Old Home Title']);

        $this->createController()->updateEntity($manager, $page);

        $this->assertSame('home', $page->getSlug());
    }

    public function testUpdateEntityCreatesARedirectWhenSlugChanges(): void
    {
        $page = new Page()->setTitle('Same Title')->setSlug('new-slug')->setIsPublished(true);

        $manager = $this->createManagerWithOriginalData(['slug' => 'old-slug', 'title' => 'Same Title', 'isPublished' => true]);
        // parent::updateEntity() also persists the Page itself - capture every persisted entity rather than asserting a single call, since a Redirect is persisted in addition to it
        $persisted = [];
        $manager->method('persist')->willReturnCallback(function (object $entity) use (&$persisted): void {
            $persisted[] = $entity;
        });

        $redirectRepository = $this->createStub(RedirectRepository::class);
        $redirectRepository->method('findOneByFromPath')->willReturn(null);
        $redirectRepository->method('findByToUrl')->willReturn([]);

        $this->createController(['redirectRepository' => $redirectRepository])->updateEntity($manager, $page);

        $redirects = array_values(array_filter($persisted, static fn (object $e): bool => $e instanceof Redirect));
        $this->assertCount(1, $redirects);
        $this->assertSame('/pages/old-slug', $redirects[0]->getFromPath());
        $this->assertSame('/pages/new-slug', $redirects[0]->getToUrl());
    }

    // An unpublished page, typically a fresh duplicate, leaves no url behind to redirect from
    public function testUpdateEntityDoesNotCreateARedirectWhenPageWasNotPublished(): void
    {
        $page = new Page()->setTitle('Renamed Page')->setSlug('old-page-copy');

        $manager = $this->createManagerWithOriginalData(['slug' => 'old-page-copy', 'title' => 'Old Page (copy)', 'isPublished' => false]);
        $persisted = [];
        $manager->method('persist')->willReturnCallback(function (object $entity) use (&$persisted): void {
            $persisted[] = $entity;
        });

        $this->createController()->updateEntity($manager, $page);

        $this->assertSame('renamed-page', $page->getSlug());
        $this->assertCount(1, $persisted);
        $this->assertInstanceOf(Page::class, $persisted[0]);
    }

    // Renamed and published in one save: the state before the save is what counts
    public function testUpdateEntityDoesNotCreateARedirectWhenPageIsRenamedAndPublishedAtOnce(): void
    {
        $page = new Page()->setTitle('Renamed Page')->setSlug('old-page-copy')->setIsPublished(true);

        $manager = $this->createManagerWithOriginalData(['slug' => 'old-page-copy', 'title' => 'Old Page (copy)', 'isPublished' => false]);
        $persisted = [];
        $manager->method('persist')->willReturnCallback(function (object $entity) use (&$persisted): void {
            $persisted[] = $entity;
        });

        $this->createController()->updateEntity($manager, $page);

        $this->assertCount(1, $persisted);
        $this->assertInstanceOf(Page::class, $persisted[0]);
    }

    public function testUpdateEntityDoesNotCreateARedirectWhenSlugIsUnchanged(): void
    {
        $page = new Page()->setTitle('Same Title')->setSlug('same-slug');

        $manager = $this->createManagerWithOriginalData(['slug' => 'same-slug', 'title' => 'Same Title']);
        $persisted = [];
        $manager->method('persist')->willReturnCallback(function (object $entity) use (&$persisted): void {
            $persisted[] = $entity;
        });

        $this->createController()->updateEntity($manager, $page);

        // Only the Page itself (via parent::updateEntity()), no Redirect
        $this->assertCount(1, $persisted);
        $this->assertInstanceOf(Page::class, $persisted[0]);
    }

    public function testUpdateEntityLeavesUserNullWhenNobodyIsLoggedIn(): void
    {
        $page = new Page()->setTitle('Same Title')->setSlug('same-title');
        $manager = $this->createManagerWithOriginalData(['slug' => 'same-title', 'title' => 'Same Title']);

        $this->createController()->updateEntity($manager, $page);

        $this->assertNull($page->getUser());
    }

    // --- deleteEntity (move to trash) -----------------------------------------------------------------

    public function testDeleteEntityMovesPageToTrashWithoutRemovingIt(): void
    {
        $page = new Page()->setTitle('Old Page')->setSlug('old-page')->setIsPublished(true);

        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->expects($this->never())->method('remove');
        $manager->expects($this->once())->method('flush');

        $this->createController()->deleteEntity($manager, $page);

        $this->assertTrue($page->isDeleted());
        $this->assertFalse($page->isPublished());
        $this->assertNotNull($page->getModification());
    }

    // A page in the trash must never stay referenced: the sitemap, llms.txt and the crawlers would keep pointing at a url that now answers 410. Carried by the unpublishing above, which Page::unreferenceWhenUnpublished() turns into an unreferencing at that very flush - played here as Doctrine would
    public function testDeleteEntityUnreferencesTheTrashedPage(): void
    {
        $page = new Page()->setTitle('Old Page')->setSlug('old-page')->setIsPublished(true)->setIsIndexable(true);

        $manager = $this->createStub(EntityManagerInterface::class);

        $this->createController()->deleteEntity($manager, $page);
        $page->unreferenceWhenUnpublished();

        $this->assertFalse($page->isIndexable());
    }

    // From the trash, the batch "Delete" removes a page for good and leaves a 410 at its url - the message for the whole selection is TrashBatchDeleteTrait's, said once rather than per row
    public function testDeleteEntityRemovesATrashedPageForGoodFromTheTrash(): void
    {
        $page = new Page()->setTitle('Old Page')->setSlug('old-page')->setIsDeleted(true);

        $persisted = null;
        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->expects($this->once())->method('remove')->with($page);
        $manager->method('persist')->willReturnCallback(static function (object $entity) use (&$persisted): void {
            $persisted = $entity;
        });

        $requestStack = $this->createRequestStackWithSession();
        $requestStack->getCurrentRequest()?->query->set('trash', 1);
        $controller = $this->createController(['requestStack' => $requestStack]);
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'request_stack' => $requestStack,
        ]));
        $controller->deleteEntity($manager, $page);

        $this->assertInstanceOf(Redirect::class, $persisted);
        $this->assertSame('/pages/old-page', $persisted->getFromPath());
        $this->assertTrue($persisted->isGone());
        $this->assertSame([], $requestStack->getSession()->getFlashBag()->get('success'));
    }

    // Removing for good is "site-role-admin", EasyAdmin's single delete held to the bar of the row button - the batch is refused before its first row by TrashBatchDeleteTrait
    public function testDeleteEntityDeniesAnEditorRemovingATrashedPage(): void
    {
        $page = new Page()->setTitle('Old Page')->setSlug('old-page')->setIsDeleted(true);

        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->expects($this->never())->method('remove');
        $manager->expects($this->never())->method('flush');

        $controller = $this->createController(['requestStack' => new RequestStack([new Request(['trash' => 1])])]);
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(false),
        ]));

        try {
            $controller->deleteEntity($manager, $page);
            $this->fail('An editor removed a page for good');
        } catch (AccessDeniedException) {
            $this->assertTrue($page->isDeleted());
        }
    }

    // Decided by the screen, not the row: a replayed trashing of a page already in the trash, or a stale trash selection holding one restored meanwhile, touches nothing
    public function testDeleteEntityLeavesAPageNotOnTheScreenItCameFrom(): void
    {
        foreach ([[[], true], [['trash' => 1], false]] as [$query, $deleted]) {
            $page = new Page()->setTitle('Old Page')->setSlug('old-page')->setIsDeleted($deleted)->setIsPublished(!$deleted);

            $manager = $this->createMock(EntityManagerInterface::class);
            $manager->expects($this->never())->method('remove');
            $manager->expects($this->never())->method('flush');

            $this->createController(['requestStack' => new RequestStack([new Request($query)])])->deleteEntity($manager, $page);

            $this->assertSame($deleted, $page->isDeleted());
            $this->assertSame(!$deleted, $page->isPublished());
        }
    }

    // The batch "Delete" says what it does on each screen: moving to the trash from the pages, removing for good from the trash, where only an admin is shown it
    public function testConfigureActionsWordsTheBatchDeleteForEachScreen(): void
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnCallback(static fn (string $key): string => 'site-role-admin' === $key ? 'ROLE_ADMIN' : 'ROLE_EDITOR');

        foreach ([[[], 'action.move_to_trash', 'ROLE_EDITOR'], [['trash' => 1], 'action.delete_permanently', 'ROLE_ADMIN']] as [$query, $label, $role]) {
            $dto = $this->createController([
                'configService' => $configService,
                'requestStack' => new RequestStack([new Request($query)]),
            ])->configureActions(
                Actions::new()
                    ->add(Crud::PAGE_INDEX, Action::BATCH_DELETE)
                    ->add(Crud::PAGE_INDEX, Action::EDIT)
                    ->add(Crud::PAGE_INDEX, Action::DELETE)
                    ->add(Crud::PAGE_DETAIL, Action::EDIT)
                    ->add(Crud::PAGE_DETAIL, Action::DELETE)
            )->getAsDto(Crud::PAGE_INDEX);

            $batchDelete = $dto->getAction(Crud::PAGE_INDEX, Action::BATCH_DELETE);
            $this->assertInstanceOf(TranslatableInterface::class, $batchDelete?->getLabel());
            $this->assertSame($label, $batchDelete->getLabel()->getMessage());
            $this->assertSame($role, $dto->getActionPermissions()[Action::BATCH_DELETE]);
        }
    }

    // The trash is the pages' own index, and its title says which of the two is shown
    public function testTheTrashIsTitledAsSuch(): void
    {
        foreach ([[[], 'label.pages'], [['trash' => 1], 'action.trash']] as [$query, $key]) {
            $title = $this->createController(['requestStack' => new RequestStack([new Request($query)])])
                ->configureCrud(Crud::new())->getAsDto()->getCustomPageTitle(Crud::PAGE_INDEX);

            $this->assertInstanceOf(TranslatableMessage::class, $title);
            $this->assertSame($key, $title->getMessage());
        }
    }

    // A GET swapping a page online, or saving a copy: nothing but the token tells a click on the button from a request an <img> fired on a logged-in editor
    public function testDuplicateCopiesNothingWhenCsrfTokenIsInvalid(): void
    {
        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->expects($this->never())->method('persist');
        $manager->expects($this->never())->method('flush');

        $controller = $this->createController();
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'security.csrf.token_manager' => $this->createCsrfTokenManager(false),
        ]));

        $response = $controller->duplicate($this->createAdminContext(new Page()->setTitle('Original')->setSlug('original')), new Request(), $manager);

        $this->assertSame(302, $response->getStatusCode());
    }

    public function testPublishAsReplacementSwapsNothingWhenCsrfTokenIsInvalid(): void
    {
        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->expects($this->never())->method('flush');

        $copy = new Page()->setTitle('Copy')->setSlug('copy');
        $controller = $this->createController();
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'security.csrf.token_manager' => $this->createCsrfTokenManager(false),
        ]));

        $response = $controller->publishAsReplacement($this->createAdminContext($copy), new Request(['replaces' => '7']), $manager);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertFalse($copy->isPublished());
    }

    // What a click does: the url the button really carries reaches the action through EasyAdmin's router, with a token the action accepts
    public function testTheDuplicateButtonReachesItsAction(): void
    {
        $flow = new RealAdminFlow(PageCrudController::class);
        $source = $this->pageWithId('Original', 'original', 7);
        $pageRepository = $this->createStub(PageRepository::class);
        $pageRepository->method('findOneBy')->willReturn(null);

        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->expects($this->once())->method('persist')->willReturnCallback(static function (Page $copy): void {
            new \ReflectionProperty(Page::class, 'id')->setValue($copy, 8);
        });

        $controller = $this->controllerOn($flow, $pageRepository);
        $action = $controller->configureActions($this->defaultActions())->getAsDto(Crud::PAGE_INDEX)->getAction(Crud::PAGE_INDEX, 'duplicate');
        $url = ($action->getUrl())($source);

        $this->assertSame('duplicate', $flow->routeOf($url)[EA::CRUD_ACTION] ?? null);
        $this->assertSame('7', $flow->routeOf($url)[EA::ENTITY_ID] ?? null);

        $this->assertSame(302, $controller->duplicate($this->createAdminContext($source), Request::create($url), $manager)->getStatusCode());
    }

    public function testThePublishAsReplacementButtonReachesItsAction(): void
    {
        $flow = new RealAdminFlow(PageCrudController::class);
        $flow->requestStack->getCurrentRequest()->attributes->set(EA::CRUD_ACTION, Crud::PAGE_EDIT);
        $copy = $this->pageWithId('Copy', 'copy', 7);
        $original = $this->pageWithId('Home', 'home', 99)->setIsPublished(true);

        $queryBuilder = $this->createStub(QueryBuilder::class);
        $queryBuilder->method('andWhere')->willReturnSelf();
        $queryBuilder->method('setParameter')->willReturnSelf();
        $query = $this->createStub(Query::class);
        $query->method('getResult')->willReturn([$original]);
        $queryBuilder->method('getQuery')->willReturn($query);
        $pageRepository = $this->createStub(PageRepository::class);
        $pageRepository->method('createQueryBuilder')->willReturn($queryBuilder);
        $pageRepository->method('find')->willReturn($original);

        $manager = $this->createStub(EntityManagerInterface::class);
        $manager->method('wrapInTransaction')->willReturnCallback(static fn (callable $work): mixed => $work());

        $controller = $this->controllerOn($flow, $pageRepository);
        $group = $controller->configureActions($this->defaultActions())->getAsDto(Crud::PAGE_EDIT)->getActions()['publishAsReplacement'];
        $url = ($group->getActions()[0]->getUrl())($copy);

        $this->assertSame('publishAsReplacement', $flow->routeOf($url)[EA::CRUD_ACTION] ?? null);

        $controller->publishAsReplacement($this->createAdminContext($copy), Request::create($url), $manager);

        $this->assertTrue($copy->isPublished());
        $this->assertSame('home', $copy->getSlug());
    }

    // Each action's token opens that action alone
    public function testATokenOfTheOtherActionIsRefused(): void
    {
        $flow = new RealAdminFlow(PageCrudController::class);
        $copy = $this->pageWithId('Copy', 'copy', 7);
        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->expects($this->never())->method('flush');

        $this->controllerOn($flow, $this->createStub(PageRepository::class))->publishAsReplacement(
            $this->createAdminContext($copy),
            new Request(['replaces' => '99', 'token' => $flow->csrfTokenManager->getToken(PageCrudController::DUPLICATE_CSRF_TOKEN)->getValue()]),
            $manager,
        );

        $this->assertFalse($copy->isPublished());
    }

    private function pageWithId(string $title, string $slug, int $id): Page
    {
        $page = new Page()->setTitle($title)->setSlug($slug);
        new \ReflectionProperty(Page::class, 'id')->setValue($page, $id);

        return $page;
    }

    private function controllerOn(RealAdminFlow $flow, PageRepository $pageRepository): PageCrudController
    {
        $controller = $this->createController([
            'adminUrlGenerator' => $flow->urlGenerator,
            'csrfTokenManager' => $flow->csrfTokenManager,
            'requestStack' => $flow->requestStack,
            'pageRepository' => $pageRepository,
        ]);
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'security.csrf.token_manager' => $flow->csrfTokenManager,
            'request_stack' => $flow->requestStack,
        ]));

        return $controller;
    }

    // What EasyAdmin's runtime hands configureActions() before it runs
    private function defaultActions(): Actions
    {
        return Actions::new()
            ->add(Crud::PAGE_INDEX, Action::EDIT)
            ->add(Crud::PAGE_INDEX, Action::DELETE)
            ->add(Crud::PAGE_DETAIL, Action::EDIT)
            ->add(Crud::PAGE_DETAIL, Action::DELETE);
    }

    // --- duplicate -------------------------------------------------------------------------------------

    public function testDuplicateDeniesAccessBelowEditor(): void
    {
        $this->expectException(AccessDeniedException::class);

        $controller = $this->createController();
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(false),
        ]));

        $controller->duplicate($this->createAdminContext(new Page()), new Request(), $this->createStub(EntityManagerInterface::class));
    }

    public function testDuplicateClonesPageTitleSlugAndContent(): void
    {
        $source = new Page()
            ->setTitle('Original')
            ->setSlug('original')
            ->setSummarySocialNetwork('summary')
            ->setPriority(5)
            ->setChangeFrequency('weekly')
            ->setIsPublished(true);

        $block = new Block()->setKind('article')->setPosition(0)->setData(['title' => 'Hello'])->setAnimation('fade');
        $source->addBlock($block);

        $pageRepository = $this->createStub(PageRepository::class);
        $pageRepository->method('findOneBy')->willReturn(null);

        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->expects($this->once())->method('persist')->with($this->isInstanceOf(Page::class));
        $manager->expects($this->once())->method('flush');

        $controller = $this->createController(['pageRepository' => $pageRepository]);
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'security.csrf.token_manager' => $this->createCsrfTokenManager(true),
            'request_stack' => $this->createRequestStackWithSession(),
        ]));

        $response = $controller->duplicate($this->createAdminContext($source), new Request(['token' => 'token']), $manager);

        $this->assertSame(302, $response->getStatusCode());
    }

    public function testDuplicateNeverPublishesTheCopy(): void
    {
        $source = new Page()->setTitle('Original')->setSlug('original')->setIsPublished(true);

        $pageRepository = $this->createStub(PageRepository::class);
        $pageRepository->method('findOneBy')->willReturn(null);

        $capturedCopy = null;
        $manager = $this->createStub(EntityManagerInterface::class);
        $manager->method('persist')->willReturnCallback(function (object $entity) use (&$capturedCopy): void {
            $capturedCopy = $entity;
        });

        $controller = $this->createController(['pageRepository' => $pageRepository]);
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'security.csrf.token_manager' => $this->createCsrfTokenManager(true),
            'request_stack' => $this->createRequestStackWithSession(),
        ]));

        $controller->duplicate($this->createAdminContext($source), new Request(['token' => 'token']), $manager);

        $this->assertInstanceOf(Page::class, $capturedCopy);
        $this->assertFalse($capturedCopy->isPublished());
    }

    public function testDuplicateClonesEachBlockWithItsOwnMedias(): void
    {
        $source = new Page()->setTitle('Original')->setSlug('original');
        $media = new Media()->setAlt('alt text')->setLabel('caption');
        $block = new Block()->setKind('article')->setData(['title' => 'x']);
        $block->addMedia($media);
        $source->addBlock($block);

        $pageRepository = $this->createStub(PageRepository::class);
        $pageRepository->method('findOneBy')->willReturn(null);

        $capturedCopy = null;
        $manager = $this->createStub(EntityManagerInterface::class);
        $manager->method('persist')->willReturnCallback(function (object $entity) use (&$capturedCopy): void {
            $capturedCopy = $entity;
        });

        $controller = $this->createController(['pageRepository' => $pageRepository]);
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'security.csrf.token_manager' => $this->createCsrfTokenManager(true),
            'request_stack' => $this->createRequestStackWithSession(),
        ]));

        $controller->duplicate($this->createAdminContext($source), new Request(['token' => 'token']), $manager);

        $copiedBlock = $capturedCopy->getBlocks()->first();
        $this->assertNotSame($block, $copiedBlock);
        $this->assertSame('article', $copiedBlock->getKind());
        $copiedMedia = $copiedBlock->getMedias()->first();
        $this->assertNotSame($media, $copiedMedia);
        $this->assertSame('alt text', $copiedMedia->getAlt());
    }

    // A block hidden on the original stays hidden on the copy, with the dates it is shown between: duplicating a page is meant to hand back the same page, not to republish what the editor had put aside
    public function testDuplicateKeepsABlockHidden(): void
    {
        $source = new Page()->setTitle('Original')->setSlug('original');
        $source->addBlock(new Block()->setKind('article')->setHidden(true)->setShowFrom(new \DateTimeImmutable('2026-12-25 08:00'))->setShowUntil(new \DateTimeImmutable('2027-01-06 00:00')));

        $pageRepository = $this->createStub(PageRepository::class);
        $pageRepository->method('findOneBy')->willReturn(null);

        $capturedCopy = null;
        $manager = $this->createStub(EntityManagerInterface::class);
        $manager->method('persist')->willReturnCallback(function (object $entity) use (&$capturedCopy): void {
            $capturedCopy = $entity;
        });

        $controller = $this->createController(['pageRepository' => $pageRepository]);
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'security.csrf.token_manager' => $this->createCsrfTokenManager(true),
            'request_stack' => $this->createRequestStackWithSession(),
        ]));

        $controller->duplicate($this->createAdminContext($source), new Request(['token' => 'token']), $manager);

        $copy = $capturedCopy->getBlocks()->first();
        $this->assertTrue($copy->isHidden());
        $this->assertEquals([new \DateTimeImmutable('2026-12-25 08:00'), new \DateTimeImmutable('2027-01-06 00:00')], [$copy->getShowFrom(), $copy->getShowUntil()]);
    }

    // A container block (columns...) holds its content in child blocks, nested to any depth - the copy must carry the whole tree, not just the container
    public function testDuplicateClonesNestedSlotsAndTheirContent(): void
    {
        $source = new Page()->setTitle('Original')->setSlug('original');
        $inner = new Block()->setKind('article')->setData(['title' => 'inner']);
        $column = new Block()->setKind('column')->setData(['width' => '6']);
        $column->addSlot($inner);
        $container = new Block()->setKind('columns');
        $container->addSlot($column);
        $source->addBlock($container);

        $pageRepository = $this->createStub(PageRepository::class);
        $pageRepository->method('findOneBy')->willReturn(null);

        $capturedCopy = null;
        $manager = $this->createStub(EntityManagerInterface::class);
        $manager->method('persist')->willReturnCallback(function (object $entity) use (&$capturedCopy): void {
            $capturedCopy = $entity;
        });

        $controller = $this->createController(['pageRepository' => $pageRepository]);
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'security.csrf.token_manager' => $this->createCsrfTokenManager(true),
            'request_stack' => $this->createRequestStackWithSession(),
        ]));

        $controller->duplicate($this->createAdminContext($source), new Request(['token' => 'token']), $manager);

        $copiedContainer = $capturedCopy->getBlocks()->first();
        $copiedColumn = $copiedContainer->getSlots()->first();
        $this->assertNotSame($column, $copiedColumn);
        $this->assertSame('column', $copiedColumn->getKind());
        $this->assertSame(['width' => '6'], $copiedColumn->getData());
        $this->assertSame($copiedContainer, $copiedColumn->getParentBlock());

        $copiedInner = $copiedColumn->getSlots()->first();
        $this->assertNotSame($inner, $copiedInner);
        $this->assertSame(['title' => 'inner'], $copiedInner->getData());
        $this->assertSame($copiedColumn, $copiedInner->getParentBlock());
    }

    // --- publishAsReplacement ------------------------------------------------------------------------

    public function testPublishAsReplacementDeniesAccessBelowEditor(): void
    {
        $this->expectException(AccessDeniedException::class);

        $controller = $this->createController();
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(false),
        ]));

        $controller->publishAsReplacement(
            $this->createAdminContext(new Page()),
            new Request(),
            $this->createStub(EntityManagerInterface::class)
        );
    }

    // The original is looked up by id (not slug, since a concurrent draft's own publishAsReplacement() may have since changed it), its slug is archived first (own flush) so the unique constraint on slug is never violated, then the copy takes it over, gets published, and "replaces" is cleared
    public function testPublishAsReplacementSwapsSlugsPublishesCopyAndTrashesOriginal(): void
    {
        $original = new Page()->setTitle('Home')->setSlug('home')->setIsPublished(true);
        new \ReflectionProperty(Page::class, 'id')->setValue($original, 7);
        $copy = new Page()->setTitle('Home (copy)')->setSlug('home-copy')->setReplaces(7);

        $pageRepository = $this->createStub(PageRepository::class);
        $pageRepository->method('find')->willReturn($original);
        $pageRepository->method('findOneBy')->willReturnMap([
            [['slug' => 'home-archived'], null, null],
        ]);

        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->expects($this->exactly(2))->method('flush');
        $manager->method('wrapInTransaction')->willReturnCallback(
            static fn (callable $func) => $func()
        );

        $controller = $this->createController(['pageRepository' => $pageRepository]);
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'security.csrf.token_manager' => $this->createCsrfTokenManager(true),
            'request_stack' => $this->createRequestStackWithSession(),
        ]));

        $response = $controller->publishAsReplacement($this->createAdminContext($copy), new Request(['token' => 'token']), $manager);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('home-archived', $original->getSlug());
        $this->assertTrue($original->isDeleted());
        $this->assertFalse($original->isPublished());
        $this->assertSame('home', $copy->getSlug());
        $this->assertTrue($copy->isPublished());
        $this->assertNull($copy->getReplaces());
    }

    // The copy takes the original's referencing state over along with its slug, so an indexed url doesn't silently turn noindex the day the page behind it is replaced. The value has to be read before the swap: the first flush unpublishes the original and Page::unreferenceWhenUnpublished() drops its own isIndexable right there - the callback below plays that PreFlush rule on each flush, as Doctrine would
    public function testPublishAsReplacementCarriesOverIsIndexableFromTheOriginal(): void
    {
        $original = new Page()->setTitle('Home')->setSlug('home')->setIsPublished(true)->setIsIndexable(true);
        new \ReflectionProperty(Page::class, 'id')->setValue($original, 7);
        $copy = new Page()->setTitle('Home (copy)')->setSlug('home-copy')->setReplaces(7)->setIsIndexable(false);

        $pageRepository = $this->createStub(PageRepository::class);
        $pageRepository->method('find')->willReturn($original);
        $pageRepository->method('findOneBy')->willReturn(null);

        $manager = $this->createStub(EntityManagerInterface::class);
        $manager->method('flush')->willReturnCallback(static function () use ($original, $copy): void {
            $original->unreferenceWhenUnpublished();
            $copy->unreferenceWhenUnpublished();
        });
        $manager->method('wrapInTransaction')->willReturnCallback(
            static fn (callable $func) => $func()
        );

        $controller = $this->createController(['pageRepository' => $pageRepository]);
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'security.csrf.token_manager' => $this->createCsrfTokenManager(true),
            'request_stack' => $this->createRequestStackWithSession(),
        ]));

        $controller->publishAsReplacement($this->createAdminContext($copy), new Request(['token' => 'token']), $manager);

        $this->assertTrue($copy->isIndexable());
        $this->assertFalse($original->isIndexable());
    }

    // The original may already be gone (deleted/renamed since the copy was created) - aborts safely, flashes an error, never touches the copy
    public function testPublishAsReplacementFlashesErrorWhenOriginalNotFound(): void
    {
        $copy = new Page()->setTitle('Draft')->setSlug('draft')->setReplaces(999);

        $pageRepository = $this->createStub(PageRepository::class);
        $pageRepository->method('find')->willReturn(null);

        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->expects($this->never())->method('flush');

        $controller = $this->createController(['pageRepository' => $pageRepository]);
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'security.csrf.token_manager' => $this->createCsrfTokenManager(true),
            'request_stack' => $this->createRequestStackWithSession(),
        ]));

        $response = $controller->publishAsReplacement($this->createAdminContext($copy), new Request(['token' => 'token']), $manager);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertFalse($copy->isPublished());
    }

    // A page can't replace itself - only reachable via a crafted/stale "?replaces=<own id>" URL (the dropdown's own displayIf() already hides this option) - without this guard, $original and $copy resolve to the same entity and the two-flush swap would leave it both published and deleted at once
    public function testPublishAsReplacementFlashesErrorWhenTargetIsItself(): void
    {
        $page = new Page()->setTitle('Home')->setSlug('home')->setIsPublished(true);
        new \ReflectionProperty(Page::class, 'id')->setValue($page, 7);

        $pageRepository = $this->createStub(PageRepository::class);
        $pageRepository->method('find')->willReturn($page);

        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->expects($this->never())->method('flush');

        $controller = $this->createController(['pageRepository' => $pageRepository]);
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'security.csrf.token_manager' => $this->createCsrfTokenManager(true),
            'request_stack' => $this->createRequestStackWithSession(),
        ]));

        $request = new Request(['replaces' => '7', 'token' => 'token']);
        $response = $controller->publishAsReplacement($this->createAdminContext($page), $request, $manager);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertTrue($page->isPublished());
        $this->assertFalse($page->isDeleted());
    }

    // Two drafts created (via duplicate()) from the same original before either is published: the first publish archives the original (non-null archivedSlug, mangled slug). The second draft's own publishAsReplacement() must not take over that mangled slug - it's treated the same as "original not found" instead of silently publishing under a garbage URL
    public function testPublishAsReplacementFlashesErrorWhenOriginalAlreadyArchivedByAnotherDraft(): void
    {
        $original = new Page()->setTitle('Home')->setSlug('home-archived')->setArchivedSlug('home');
        new \ReflectionProperty(Page::class, 'id')->setValue($original, 7);
        $copy = new Page()->setTitle('Home (copy 2)')->setSlug('home-copy-2')->setReplaces(7);

        $pageRepository = $this->createStub(PageRepository::class);
        $pageRepository->method('find')->willReturn($original);

        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->expects($this->never())->method('flush');

        $controller = $this->createController(['pageRepository' => $pageRepository]);
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'security.csrf.token_manager' => $this->createCsrfTokenManager(true),
            'request_stack' => $this->createRequestStackWithSession(),
        ]));

        $response = $controller->publishAsReplacement($this->createAdminContext($copy), new Request(['token' => 'token']), $manager);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertFalse($copy->isPublished());
        $this->assertSame('home-copy-2', $copy->getSlug());
    }

    // --- pagePath / buildPageUrl (private) ---------------------------------------------------------------

    public function testPagePathPointsToPreviewWhenUnpublished(): void
    {
        $router = $this->createStub(UrlGeneratorInterface::class);
        $router->method('generate')->willReturnCallback(
            static fn (string $route, array $params = []) => $route . ':' . ($params['page'] ?? '')
        );

        $controller = $this->createController();
        $controller->setContainer($this->createContainer(['router' => $router]));

        $page = new Page()->setTitle('x')->setSlug('draft-page')->setIsPublished(false);

        $this->assertSame('page_preview:draft-page', $this->invokePrivate($controller, 'pagePath', [$page]));
    }

    // The path of a published page is the resolver's business, home slug and localised route included - said in one place rather than here as well
    public function testPagePathOfAPublishedPageIsTheOneTheResolverBuilds(): void
    {
        $controller = $this->createController(['pagePublicUrlResolver' => $this->createPublicUrlResolver()]);

        $page = new Page()->setTitle('x')->setSlug('about')->setIsPublished(true);

        $this->assertSame('/about', $this->invokePrivate($controller, 'pagePath', [$page]));
    }

    // A language screen asks for that language's own url, which is what its QR code points at
    public function testPagePathTakesTheLanguageItIsAskedFor(): void
    {
        $controller = $this->createController(['pagePublicUrlResolver' => $this->createPublicUrlResolver()]);

        $page = new Page()->setTitle('x')->setSlug('about')->setIsPublished(true);

        $this->assertSame('/es/about', $this->invokePrivate($controller, 'pagePath', [$page, 'es']));
    }

    // A preview has no localised route of its own: it is the page as it stands, shown before it is published
    public function testPagePathOfAnUnpublishedPageIsItsPreview(): void
    {
        $router = $this->createStub(UrlGeneratorInterface::class);
        $router->method('generate')->willReturnCallback(
            static fn (string $route, array $params = []) => $route . ':' . ($params['page'] ?? '')
        );

        $controller = $this->createController();
        $controller->setContainer($this->createContainer(['router' => $router]));

        $page = new Page()->setTitle('x')->setSlug('about')->setIsPublished(false);

        $this->assertSame('page_preview:about', $this->invokePrivate($controller, 'pagePath', [$page]));
    }

    public function testBuildPageUrlCombinesSiteUrlAndPagePath(): void
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturn('https://example.com/');

        $controller = $this->createController([
            'configService' => $configService,
            'pagePublicUrlResolver' => $this->createPublicUrlResolver(),
        ]);

        $page = new Page()->setTitle('x')->setSlug('about')->setIsPublished(true);

        $this->assertSame('https://example.com/about', $this->invokePrivate($controller, 'buildPageUrl', [$page]));
        $this->assertSame('https://example.com/es/about', $this->invokePrivate($controller, 'buildPageUrl', [$page, 'es']));
    }

    // The resolver as the controller reads it: a path, prefixed by the language when it is not the one the site is written in
    private function createPublicUrlResolver(): PagePublicUrlResolver
    {
        $resolver = $this->createStub(PagePublicUrlResolver::class);
        $resolver->method('resolvePath')->willReturnCallback(
            static fn (Page $page, ?string $locale = null): string => (null === $locale ? '' : '/' . $locale) . '/' . $page->getSlug()
        );

        return $resolver;
    }

    // --- configureResponseParameters ---------------------------------------------------------------------

    private function createResponseParameters(string $pageName, ?Page $page = null): KeyValueStore
    {
        return KeyValueStore::new([
            'pageName' => $pageName,
            'entity' => null === $page ? null : new EntityDto(Page::class, new ClassMetadata(Page::class), null, $page),
        ]);
    }

    private function createRouterStub(): UrlGeneratorInterface
    {
        $router = $this->createStub(UrlGeneratorInterface::class);
        $router->method('generate')->willReturnCallback(
            static fn (string $route, array $params = []) => '/' . ($params['page'] ?? $route)
        );

        return $router;
    }

    public function testConfigureResponseParametersHandsTheEditScreenThePublicPathOfAPublishedPage(): void
    {
        $controller = $this->createController(['pagePublicUrlResolver' => $this->createPublicUrlResolver()]);
        $controller->setContainer($this->createContainer(['router' => $this->createRouterStub()]));

        $page = new Page()->setTitle('x')->setSlug('about')->setIsPublished(true);
        $parameters = $controller->configureResponseParameters($this->createResponseParameters(Crud::PAGE_EDIT, $page));

        $this->assertSame('/about', $parameters->get('page_public_path'));
    }

    // A preview url is reachable by an editor alone, so the note pointing a social network at it is not offered
    public function testConfigureResponseParametersLeavesThePublicPathUnsetForAnUnpublishedPage(): void
    {
        $controller = $this->createController();
        $controller->setContainer($this->createContainer(['router' => $this->createRouterStub()]));

        $page = new Page()->setTitle('x')->setSlug('draft-page')->setIsPublished(false);
        $parameters = $controller->configureResponseParameters($this->createResponseParameters(Crud::PAGE_EDIT, $page));

        $this->assertNull($parameters->get('page_public_path'));
    }

    // A page being created has no url yet, and no screen but the edit one carries the note
    public function testConfigureResponseParametersLeavesThePublicPathUnsetOutsideTheEditScreen(): void
    {
        $controller = $this->createController();
        $controller->setContainer($this->createContainer(['router' => $this->createRouterStub()]));

        $page = new Page()->setTitle('x')->setSlug('about')->setIsPublished(true);
        $parameters = $controller->configureResponseParameters($this->createResponseParameters(Crud::PAGE_NEW, $page));

        $this->assertNull($parameters->get('page_public_path'));
    }

    // --- fetchExportRows (private) -----------------------------------------------------------------------

    public function testFetchExportRowsQueriesTheSitePageTable(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects($this->once())
            ->method('fetchAllAssociative')
            ->with($this->stringContains('FROM `site_page`'))
            ->willReturn([['slug' => 'about']]);

        $controller = $this->createController(['connection' => $connection]);

        $this->assertSame([['slug' => 'about']], $this->invokePrivate($controller, 'fetchExportRows'));
    }

    // A site without SocialBundle has no social column at all
    public function testTheSocialColumnIsLeftOutWithoutSocialBundle(): void
    {
        $this->assertSame([], $this->invokePrivate($this->createController(), 'socialStatusFields'));
    }

    // The shared social column (see UiBundle's SocialStatusCrudTrait), asked about as "page" in this bundle's domain
    public function testTheSocialColumnIsThePagesOne(): void
    {
        $controller = $this->createController(['socialStatuses' => $this->createStub(SocialContentStatusProviderInterface::class)]);

        $label = $this->invokePrivate($controller, 'socialStatusFields')[0]->getAsDto()->getLabel();

        $this->assertSame('label.page_social', $label->getMessage());
        $this->assertSame('site', $label->getDomain());
        $this->assertSame('page', $this->invokePrivate($controller, 'socialSourceType'));
    }

    // The trash holds nothing a post could announce, so it has no social column
    public function testTheTrashHasNoSocialColumn(): void
    {
        $controller = $this->createController([
            'socialStatuses' => $this->createStub(SocialContentStatusProviderInterface::class),
            'requestStack' => new RequestStack([new Request(['trash' => 1])]),
        ]);

        $this->assertSame([], $this->invokePrivate($controller, 'socialStatusFields'));
    }

    // --- configureActions / configureFields / configureFilters / createIndexQueryBuilder ------------------

    // RequestStack simulating being on a given EasyAdmin CRUD page (INDEX/EDIT/DETAIL...) - the "publishAsReplacement" dropdown's own every-non-deleted-page query only ever runs on PAGE_EDIT (see configureActions(), which reads the crudAction request attribute directly since the AdminContext isn't attached to the request yet at that point). It's a route default merged into attributes by Symfony's router itself, not a query param
    private function createRequestStackOnPage(string $pageName): RequestStack
    {
        $request = new Request();
        $request->attributes->set(EA::CRUD_ACTION, $pageName);

        $requestStack = new RequestStack([$request]);

        return $requestStack;
    }

    public function testConfigureActionsBuildsWithoutError(): void
    {
        // A real EasyAdmin runtime pre-populates default actions (EDIT, DELETE...) before calling configureActions() - reorder()/update() below assume EDIT already exists on PAGE_INDEX
        $actions = $this->createController()->configureActions(
            Actions::new()
                ->add(Crud::PAGE_INDEX, Action::EDIT)
                ->add(Crud::PAGE_INDEX, Action::DELETE)
                ->add(Crud::PAGE_DETAIL, Action::EDIT)
                ->add(Crud::PAGE_DETAIL, Action::DELETE)
        );

        $this->assertInstanceOf(Actions::class, $actions);
    }

    // A Cancel action lets the admin back out of a create/edit without saving, and "Export selection" is a batch action on the index gated by site-role-admin
    public function testConfigureActionsAddsCancelOnNewAndEditAndExportSelectionOnIndex(): void
    {
        $actions = $this->createController()->configureActions(
            Actions::new()
                ->add(Crud::PAGE_INDEX, Action::EDIT)
                ->add(Crud::PAGE_INDEX, Action::DELETE)
                ->add(Crud::PAGE_DETAIL, Action::EDIT)
                ->add(Crud::PAGE_DETAIL, Action::DELETE)
        );

        $this->assertNotNull($actions->getAsDto(Crud::PAGE_NEW)->getAction(Crud::PAGE_NEW, 'cancel'));
        $this->assertNotNull($actions->getAsDto(Crud::PAGE_EDIT)->getAction(Crud::PAGE_EDIT, 'cancel'));
        $this->assertNotNull($actions->getAsDto(Crud::PAGE_INDEX)->getAction(Crud::PAGE_INDEX, 'exportSelection'));
    }

    // Every row action of the list is an icon, its label kept as the title
    public function testConfigureActionsTurnsTheRowActionsIntoIcons(): void
    {
        $index = $this->createController()->configureActions(
            Actions::new()
                ->add(Crud::PAGE_INDEX, Action::EDIT)
                ->add(Crud::PAGE_INDEX, Action::DELETE)
                ->add(Crud::PAGE_DETAIL, Action::EDIT)
                ->add(Crud::PAGE_DETAIL, Action::DELETE)
        )->getAsDto(Crud::PAGE_INDEX);

        foreach ([Action::EDIT, Action::DELETE, 'viewOnSite', 'preview', 'duplicate', 'restore', 'deletePermanently', 'translate'] as $name) {
            $action = $index->getAction(Crud::PAGE_INDEX, $name);
            $this->assertFalse($action?->getLabel(), $name);
            $this->assertArrayHasKey('title', $action->getHtmlAttributes(), $name);
        }
    }

    // tuneIndexActions()'s own reorder() turns EasyAdmin's automatic ordering off for the whole page, and the batch bar then falls back to the order actions were added in - which puts the dashboard's "batchDelete" ahead of the export, delete reading first
    public function testConfigureActionsPutsTheExportAheadOfDeleteInTheBatchBar(): void
    {
        $actions = $this->createController()->configureActions(
            Actions::new()
                ->add(Crud::PAGE_INDEX, Action::BATCH_DELETE)
                ->add(Crud::PAGE_INDEX, Action::EDIT)
                ->add(Crud::PAGE_INDEX, Action::DELETE)
                ->add(Crud::PAGE_DETAIL, Action::EDIT)
                ->add(Crud::PAGE_DETAIL, Action::DELETE)
        );

        $names = array_keys($actions->getAsDto(Crud::PAGE_INDEX)->getActions()->all());

        $this->assertContains('exportSelection', $names);
        $this->assertContains(Action::BATCH_DELETE, $names);
        $this->assertLessThan(array_search(Action::BATCH_DELETE, $names, true), array_search('exportSelection', $names, true));
    }

    // Deleting a page only moves it to the trash, which an editor may do - pulling one back out or removing it for good is what restore()/deletePermanently() deny below site-role-admin, and a button leading to their own 403 is a button not to draw
    public function testConfigureActionsGivesTheTwoTrashActionsTheAdminBarTheirOwnMethodsState(): void
    {
        // One value per key: the stub answering the same thing everywhere would let an action ask for the wrong role unnoticed
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnCallback(static fn (string $key): string => match ($key) {
            'site-role-editor' => 'ROLE_EDITOR',
            'site-role-admin' => 'ROLE_ADMIN',
            default => throw new \InvalidArgumentException(sprintf('Unexpected config key "%s"', $key)),
        });

        $permissions = $this->createController(['configService' => $configService])->configureActions(
            Actions::new()
                ->add(Crud::PAGE_INDEX, Action::EDIT)
                ->add(Crud::PAGE_INDEX, Action::DELETE)
                ->add(Crud::PAGE_DETAIL, Action::EDIT)
                ->add(Crud::PAGE_DETAIL, Action::DELETE)
        )->getAsDto(Crud::PAGE_INDEX)->getActionPermissions();

        $this->assertSame('ROLE_ADMIN', $permissions['restore']);
        $this->assertSame('ROLE_ADMIN', $permissions['deletePermanently']);
        $this->assertSame('ROLE_ADMIN', $permissions['exportSelection']);
        // The three table exports state that same bar themselves (see exportSql()/exportCsv()/exportJson()), so an editor must be shown no button leading to their 403
        $this->assertSame('ROLE_ADMIN', $permissions['exportSql']);
        $this->assertSame('ROLE_ADMIN', $permissions['exportCsv']);
        $this->assertSame('ROLE_ADMIN', $permissions['exportJson']);
        $this->assertSame('ROLE_EDITOR', $permissions['trash'], 'Moving a page to the trash and going there is the editor\'s own');
        $this->assertSame('ROLE_EDITOR', $permissions[Action::DELETE]);
    }

    // Deleting a page only moves it to the trash (see deleteEntity()), so it must carry its own confirmation message: left at the default "true", EasyAdmin's ActionFactory would show its delete_modal.content, telling the admin the action cannot be undone
    public function testConfigureActionsGivesDeleteATrashConfirmationRatherThanEasyAdminsIrreversibleOne(): void
    {
        $actions = $this->createController()->configureActions(
            Actions::new()
                ->add(Crud::PAGE_INDEX, Action::EDIT)
                ->add(Crud::PAGE_INDEX, Action::DELETE)
                ->add(Crud::PAGE_DETAIL, Action::EDIT)
                ->add(Crud::PAGE_DETAIL, Action::DELETE)
        );

        foreach ([Crud::PAGE_INDEX, Crud::PAGE_DETAIL] as $pageName) {
            $confirmation = $actions->getAsDto($pageName)->getAction($pageName, Action::DELETE)->getConfirmationMessage();

            $this->assertInstanceOf(\Closure::class, $confirmation, sprintf('The delete action on "%s" still uses EasyAdmin default confirmation.', $pageName));
            $message = $confirmation(new Page()->setTitle('item-1'));
            $this->assertInstanceOf(TranslatableInterface::class, $message);
            $this->assertSame('confirm.move_to_trash', $message->getMessage());
            $this->assertSame(['%title%' => 'item-1'], $message->getParameters());
        }
    }

    // Not on the edit screen: the "publishAsReplacement" dropdown is never shown there (only added to Crud::PAGE_EDIT, see configureActions()), so its every-non-deleted-page query must not even run
    public function testConfigureActionsSkipsPublishAsReplacementQueryWhenNotOnEditPage(): void
    {
        $pageRepository = $this->createMock(PageRepository::class);
        $pageRepository->expects($this->never())->method('createQueryBuilder');

        $actions = $this->createController([
            'pageRepository' => $pageRepository,
            'requestStack' => $this->createRequestStackOnPage(Crud::PAGE_INDEX),
        ])->configureActions(
            Actions::new()
                ->add(Crud::PAGE_INDEX, Action::EDIT)
                ->add(Crud::PAGE_INDEX, Action::DELETE)
                ->add(Crud::PAGE_DETAIL, Action::EDIT)
                ->add(Crud::PAGE_DETAIL, Action::DELETE)
        );

        $this->assertInstanceOf(Actions::class, $actions);
    }

    // On the edit screen, but no other page to offer as a target: the dropdown is built from pageRepository's own query (see configureActions()), which must come back an empty array, not PHPUnit's default null-for-mixed-return-type - otherwise the group would end up with zero actions, which EasyAdmin's ActionGroup rejects
    public function testConfigureActionsBuildsWithoutErrorOnEditPageWithNoOtherPage(): void
    {
        $queryBuilder = $this->createStub(QueryBuilder::class);
        $queryBuilder->method('andWhere')->willReturnSelf();
        $queryBuilder->method('setParameter')->willReturnSelf();
        $query = $this->createStub(Query::class);
        $query->method('getResult')->willReturn([]);
        $queryBuilder->method('getQuery')->willReturn($query);
        $pageRepository = $this->createStub(PageRepository::class);
        $pageRepository->method('createQueryBuilder')->willReturn($queryBuilder);

        $actions = $this->createController([
            'pageRepository' => $pageRepository,
            'requestStack' => $this->createRequestStackOnPage(Crud::PAGE_EDIT),
        ])->configureActions(
            Actions::new()
                ->add(Crud::PAGE_INDEX, Action::EDIT)
                ->add(Crud::PAGE_INDEX, Action::DELETE)
                ->add(Crud::PAGE_DETAIL, Action::EDIT)
                ->add(Crud::PAGE_DETAIL, Action::DELETE)
        );

        $this->assertInstanceOf(Actions::class, $actions);
    }

    // On the edit screen, with at least one other page to offer - covers the group actually being built and added, instead of skipped
    public function testConfigureActionsBuildsWithoutErrorWhenAnotherPageExists(): void
    {
        $other = new Page()->setTitle('Other')->setSlug('other');
        new \ReflectionProperty(Page::class, 'id')->setValue($other, 99);

        $queryBuilder = $this->createStub(QueryBuilder::class);
        $queryBuilder->method('andWhere')->willReturnSelf();
        $queryBuilder->method('setParameter')->willReturnSelf();
        $query = $this->createStub(Query::class);
        $query->method('getResult')->willReturn([$other]);
        $queryBuilder->method('getQuery')->willReturn($query);
        $pageRepository = $this->createStub(PageRepository::class);
        $pageRepository->method('createQueryBuilder')->willReturn($queryBuilder);

        $actions = $this->createController([
            'pageRepository' => $pageRepository,
            'requestStack' => $this->createRequestStackOnPage(Crud::PAGE_EDIT),
        ])->configureActions(
            Actions::new()
                ->add(Crud::PAGE_INDEX, Action::EDIT)
                ->add(Crud::PAGE_INDEX, Action::DELETE)
                ->add(Crud::PAGE_DETAIL, Action::EDIT)
                ->add(Crud::PAGE_DETAIL, Action::DELETE)
        );

        $this->assertInstanceOf(Actions::class, $actions);
    }

    // ActionFactory only gives an ActionDto its default "action-<name>" class, so the group has to state its own - SiteGuidedProjectProvider's revision parcours highlights ".action-publishAsReplacement"
    public function testPublishAsReplacementGroupCarriesItsOwnCssClass(): void
    {
        $other = new Page()->setTitle('Other')->setSlug('other');
        new \ReflectionProperty(Page::class, 'id')->setValue($other, 99);

        $queryBuilder = $this->createStub(QueryBuilder::class);
        $queryBuilder->method('andWhere')->willReturnSelf();
        $queryBuilder->method('setParameter')->willReturnSelf();
        $query = $this->createStub(Query::class);
        $query->method('getResult')->willReturn([$other]);
        $queryBuilder->method('getQuery')->willReturn($query);
        $pageRepository = $this->createStub(PageRepository::class);
        $pageRepository->method('createQueryBuilder')->willReturn($queryBuilder);

        $actions = $this->createController([
            'pageRepository' => $pageRepository,
            'requestStack' => $this->createRequestStackOnPage(Crud::PAGE_EDIT),
        ])->configureActions(
            Actions::new()
                ->add(Crud::PAGE_INDEX, Action::EDIT)
                ->add(Crud::PAGE_INDEX, Action::DELETE)
                ->add(Crud::PAGE_DETAIL, Action::EDIT)
                ->add(Crud::PAGE_DETAIL, Action::DELETE)
        );

        $group = $actions->getAsDto(Crud::PAGE_EDIT)->getActions()['publishAsReplacement'] ?? null;

        $this->assertNotNull($group, 'The publishAsReplacement group is no longer added to the edit screen.');

        // Read on the added class, not on cssClass, which ActionFactory overwrites with "btn" before the group is rendered
        $this->assertSame('action-publishAsReplacement', $group->getAddedCssClass());
    }

    public function testConfigureFiltersBuildsWithoutError(): void
    {
        $filters = $this->createController()->configureFilters(Filters::new());

        $this->assertInstanceOf(Filters::class, $filters);
    }

    // A content zone missing its page links to the new page screen with the slug it reads, which has to come prefilled and slugified the way a saved one is
    public function testCreateEntityPrefillsTheSlugAContentZoneAsksFor(): void
    {
        $requestStack = new RequestStack([Request::create('/management/page/new', 'GET', ['slug' => 'Shortcut Preview'])]);

        $page = $this->createController(['requestStack' => $requestStack])->createEntity(Page::class);

        $this->assertSame('shortcut-preview', $page->getSlug());
        $this->assertFalse($page->isPublished());
    }

    public function testCreateEntityLeavesTheSlugEmptyOtherwise(): void
    {
        $this->assertNull($this->createController()->createEntity(Page::class)->getSlug());
    }

    public function testConfigureFieldsReturnsFieldsWhenThereIsNoAdminContext(): void
    {
        $fields = iterator_to_array($this->createController()->configureFields('index'));

        $this->assertNotEmpty($fields);
    }

    private function findFieldByProperty(iterable $fields, string $property): mixed
    {
        foreach ($fields as $field) {
            if ($property === $field->getAsDto()->getProperty()) {
                return $field;
            }
        }

        return null;
    }

    // The "title-confirm" Stimulus controller (UiBundle's assets/js/title-confirm.js) reuses EasyAdmin's confirmation modal, which isn't rendered on the "new" crud page (only edit/index/detail) - and there's no existing slug to preserve yet anyway, so the field must stay plain there
    public function testConfigureFieldsDoesNotAddTitleConfirmAttributesOnNewPage(): void
    {
        $fields = $this->createController()->configureFields(Crud::PAGE_NEW);
        $title = $this->findFieldByProperty($fields, 'title');

        $this->assertArrayNotHasKey('data-controller', $title->getAsDto()->getFormTypeOptions()['attr'] ?? []);
    }

    public function testConfigureFieldsAddsTitleConfirmAttributesOnEditPage(): void
    {
        $fields = $this->createController()->configureFields(Crud::PAGE_EDIT);
        $title = $this->findFieldByProperty($fields, 'title');

        $this->assertSame('title-confirm', $title->getAsDto()->getFormTypeOptions()['attr']['data-controller'] ?? null);
    }

    // "sitemap-fields" must sit on the row, not on the checkbox: EasyAdmin renders a BooleanField as a <twig:ea:Switch> component that only forwards id/name/value/checked/disabled/required/variant and silently drops "attr", so a data-controller set there never reaches the DOM and changeFrequency/priority stay enabled
    public function testConfigureFieldsAddsSitemapFieldsControllerOnIsIndexableRow(): void
    {
        $fields = $this->createController()->configureFields(Crud::PAGE_EDIT);
        $isIndexable = $this->findFieldByProperty($fields, 'isIndexable');

        $this->assertSame('sitemap-fields', $isIndexable->getAsDto()->getFormTypeOptions()['row_attr']['data-controller'] ?? null);
        $this->assertArrayNotHasKey('data-controller', $isIndexable->getAsDto()->getFormTypeOptions()['attr'] ?? []);
    }

    // Both switches toggle the entity through ajax on the index, where unpublishing also unreferences (see Page::unreferenceWhenUnpublished()) - "publication-switch" is what keeps the "isIndexable" one from showing a value the database no longer holds. Set as an html attribute: that's what EasyAdmin renders on the index <td>, form type options never reaching it
    public function testConfigureFieldsAddsPublicationSwitchControllerOnIsPublishedCell(): void
    {
        $fields = $this->createController()->configureFields(Crud::PAGE_INDEX);
        $isPublished = $this->findFieldByProperty($fields, 'isPublished');

        $this->assertSame('publication-switch', $isPublished->getAsDto()->getHtmlAttributes()['data-controller'] ?? null);
    }

    // No entity yet (new page) - blockMoveRowAttr() has nothing to key the move on, so the "blocks" field gets no row_attr at all rather than a partial/broken one
    public function testConfigureFieldsBlocksFieldHasNoRowAttrOnNewPage(): void
    {
        $fields = $this->createController()->configureFields(Crud::PAGE_NEW);
        $blocks = $this->findFieldByProperty($fields, 'blocks');

        $this->assertSame([], $blocks->getAsDto()->getFormTypeOptions()['row_attr'] ?? null);
    }

    // Editing an already-saved page - the "blocks" field's row_attr carries what UiBundle's ea-sortable.js/BlockMoveController needs to relocate a Block into/out of a container (see UiBundle's BlockMoveRowAttrBuilder)
    public function testConfigureFieldsBlocksFieldRowAttrCarriesBlockMoveDataOnEditPage(): void
    {
        $page = new Page()->setTitle('x')->setSlug('about');
        new \ReflectionProperty(Page::class, 'id')->setValue($page, 7);

        $router = $this->createStub(UrlGeneratorInterface::class);
        $router->method('generate')->willReturn('/admin/ui/block/move');

        $controller = $this->createController([
            'adminContextProvider' => $this->createAdminContextProvider($this->createAdminContext($page)),
            'blockMoveRowAttrBuilder' => $this->createBlockMoveRowAttrBuilder(),
        ]);
        $controller->setContainer($this->createContainer(['router' => $router]));

        $fields = $controller->configureFields(Crud::PAGE_EDIT);
        $rowAttr = $this->findFieldByProperty($fields, 'blocks')->getAsDto()->getFormTypeOptions()['row_attr'] ?? [];

        $this->assertSame('page', $rowAttr['data-ui-move-owner-type']);
        $this->assertSame(7, $rowAttr['data-ui-move-owner-id']);
        $this->assertSame('/admin/ui/block/move', $rowAttr['data-ui-move-url']);
        $this->assertSame('token123', $rowAttr['data-ui-move-csrf-token']);
    }

    // The anti-data-loss guard of the whole design: a language screen offers neither "+" nor bin, so an absent "blocks" key there is a submission that carried only translations - read as a removal, it would delete the page's blocks for good
    public function testALanguageScreenNeverReadsAMissingBlocksKeyAsARemoval(): void
    {
        $page = $this->pageWithOneBlock();

        $this->invokeSubmissionGuard($page, 'es');

        $this->assertCount(1, $page->getBlocks(), 'The block was removed by a submission that never offered to remove it.');
    }

    // The no-regression contract: on the ordinary screen, where the bin exists, a block left out of the submission is a block the editor removed
    public function testAnOrdinaryScreenStillReadsAMissingBlockAsARemoval(): void
    {
        $page = $this->pageWithOneBlock();

        $this->invokeSubmissionGuard($page, null);

        $this->assertCount(0, $page->getBlocks());
    }

    // Two tabs open on the same page: the one saved second carries the version it was opened on, older than the row's, and is refused rather than overwriting the first save
    public function testASaveFromAScreenOpenedOnAnOlderVersionIsRefused(): void
    {
        $this->assertCount(1, $this->invokeStaleVersionGuard('1')->getErrors());
    }

    // The no-regression contract: a screen saving the version it was opened on saves as before
    public function testASaveFromAScreenOpenedOnTheCurrentVersionIsAccepted(): void
    {
        $this->assertCount(0, $this->invokeStaleVersionGuard('2')->getErrors());
    }

    // Fires the PRE_SUBMIT version guard on a page whose row is at version 2, with the version the screen says it was opened on
    private function invokeStaleVersionGuard(string $openedVersion): FormInterface
    {
        $page = new Page()->setTitle('Nos ateliers')->setSlug('ateliers');
        new \ReflectionProperty(Page::class, 'version')->setValue($page, 2);

        $form = Forms::createFormFactory()->createBuilder(FormType::class, $page, ['data_class' => Page::class])->getForm();

        new \ReflectionMethod(PageCrudController::class, 'guardStaleVersion')
            ->invoke($this->createController(), new FormEvent($form, [PageCrudController::OPENED_VERSION_FIELD => $openedVersion]));

        return $form;
    }

    // Several back-office tabs are told apart by the page they edit: its title names the screen, and so the browser tab
    public function testTheEditScreenIsNamedAfterThePage(): void
    {
        $page = new Page()->setTitle('Nos ateliers');

        $title = $this->createController()->configureCrud(Crud::new())->getAsDto()->getCustomPageTitle(Crud::PAGE_EDIT, $page);

        $this->assertInstanceOf(TranslatableMessage::class, $title);
        $this->assertSame('label.page_edit', $title->getMessage());
        $this->assertSame('Nos ateliers', $title->getParameters()['%title%']);
    }

    // On a language screen the same page is open once per language, so the language is named too
    public function testALanguageScreenIsNamedAfterThePageAndItsLanguage(): void
    {
        $page = new Page()->setTitle('Nos ateliers');

        $pageTranslator = $this->createStub(PageTranslator::class);
        $pageTranslator->method('getTranslatableLocales')->willReturn(['es']);

        $controller = $this->createController([
            'requestStack' => new RequestStack([new Request([PageCrudController::CONTENT_LOCALE_PARAM => 'es'])]),
            'pageTranslator' => $pageTranslator,
            'siteLocales' => new SiteLocales(['fr', 'es'], 'fr'),
        ]);

        $title = $controller->configureCrud(Crud::new())->getAsDto()->getCustomPageTitle(Crud::PAGE_EDIT, $page);

        $this->assertInstanceOf(TranslatableMessage::class, $title);
        $this->assertSame('Nos ateliers (ES)', $title->getParameters()['%title%']);
    }

    private function pageWithOneBlock(): Page
    {
        $page = new Page()->setTitle('Nos ateliers')->setSlug('ateliers');
        new \ReflectionProperty(Page::class, 'id')->setValue($page, 12);

        $block = new Block();
        $block->setKind('text_section');
        new \ReflectionProperty(Block::class, 'id')->setValue($block, 34);
        $page->addBlock($block);

        return $page;
    }

    // Fires the PRE_SUBMIT guard with a submission carrying no "blocks" key at all, the way a truncated body or a translation-only screen does
    private function invokeSubmissionGuard(Page $page, ?string $contentLocale): void
    {
        $requestStack = new RequestStack([new Request()]);

        $controller = $this->createController(['requestStack' => $requestStack]);

        $form = $this->createStub(FormInterface::class);
        $form->method('getData')->willReturn($page);

        new \ReflectionMethod(PageCrudController::class, 'guardSubmittedBlocks')
            ->invoke($controller, new FormEvent($form, ['title' => 'Nos ateliers']), $contentLocale);
    }

    // A language screen carries the very same screen: the group acting on every language, then what that language alone says - and the code last, as on the screen the page was written on
    public function testConfigureFieldsOnALanguageScreenCarriesTheCommonGroupThenTheLanguageOne(): void
    {
        $fields = iterator_to_array($this->translationScreenFields());

        $this->assertSame(
            [
                'id', 'ea_form_tab',
                'ea_form_fieldset', 'slug', 'isTitleDisplayed', 'isPublished', 'isMembersOnly', 'isIndexable', 'reportState', 'changeFrequency', 'priority', 'ogImage', 'creation', 'modification',
                'ea_form_fieldset', 'title', 'summarySocialNetwork', 'blocks', 'qrcode',
                'ea_form_tab', 'healthCheck',
            ],
            array_map(static fn ($field) => $field->getAsDto()->getProperty(), $fields),
        );
    }

    // The whole point of reproducing it: the group is painted apart, so an editor sees before the first keystroke which fields reach beyond the language on screen
    public function testConfigureFieldsMarksTheCommonGroupForTheStylesheet(): void
    {
        $fields = iterator_to_array($this->translationScreenFields());

        $this->assertStringContainsString('fieldset-all-languages', $fields[2]->getAsDto()->getCssClass());
    }

    // A language screen carries a bilan of its own: that language is read at another url, so it is another page to a crawler, a validator and a performance report
    public function testConfigureFieldsOnALanguageScreenCarriesThatLanguagesOwnHealthCheck(): void
    {
        $healthCheck = $this->findFieldByProperty($this->translationScreenFields(), 'healthCheck');

        $this->assertNotNull($healthCheck);
        $this->assertSame('es', $healthCheck->getAsDto()->getFormTypeOptions()['content_locale']);
    }

    // The no-regression contract: on the screen the page was written on, the panel reads the url with no language in it
    public function testTheHealthCheckPanelOfTheWritingScreenAsksForNoLanguage(): void
    {
        $healthCheck = $this->findFieldByProperty($this->createController()->configureFields(Crud::PAGE_EDIT), 'healthCheck');

        $this->assertNull($healthCheck->getAsDto()->getFormTypeOptions()['content_locale']);
    }

    // Mapped, all of them: what the common group holds belongs to the row, so writing it from a language screen writes it for every language at once - the very thing that screen is now for
    public function testConfigureFieldsOnALanguageScreenMapsTheCommonGroupBackOntoThePage(): void
    {
        foreach ($this->translationScreenFields() as $field) {
            if (!in_array($field->getAsDto()->getProperty(), ['slug', 'isPublished', 'isIndexable', 'priority'], true)) {
                continue;
            }

            $this->assertNotFalse(
                $field->getAsDto()->getFormTypeOptions()['mapped'] ?? null,
                'A field of the common group left unmapped would not reach the page it is shared by.',
            );
        }
    }

    // Unmapped, the texts alone: what is written under "in this language" belongs to the translation table, and mapped back it would overwrite the text the site itself was written in
    public function testConfigureFieldsOnALanguageScreenMapsNoTextBackOntoThePage(): void
    {
        foreach ($this->translationScreenFields() as $field) {
            if (!in_array($field->getAsDto()->getProperty(), ['title', 'summarySocialNetwork'], true)) {
                continue;
            }

            $this->assertFalse(
                $field->getAsDto()->getFormTypeOptions()['mapped'],
                'A mapped field would overwrite the page in its own language.',
            );
        }
    }

    // The source text between brackets is both the thing to translate and the mark of a field nobody has written yet
    public function testConfigureFieldsOnALanguageScreenOffersTheSourceTextBetweenBrackets(): void
    {
        $fields = iterator_to_array($this->translationScreenFields());

        $this->assertSame('[Nos ateliers]', $this->findFieldByProperty($fields, 'title')->getAsDto()->getFormTypeOptions()['data']);
    }

    // The language travels down into every block's own form, where the very same rule applies one level lower
    public function testConfigureFieldsOnALanguageScreenHandsTheLanguageToEveryBlock(): void
    {
        $blocks = $this->findFieldByProperty($this->translationScreenFields(), 'blocks');
        $options = $blocks->getAsDto()->getFormTypeOptions();

        $this->assertSame('es', $options['entry_options']['translation_locale']);
        $this->assertArrayNotHasKey('allow_add', $options, 'A page is composed once, in the language it was written in.');
        $this->assertArrayNotHasKey('allow_delete', $options, 'A block removed from a language screen would be removed from every language at once.');
    }

    // A query parameter is written by whoever wants: a language the site does not declare leaves the ordinary edit screen alone
    public function testALanguageTheSiteDoesNotDeclareLeavesTheOrdinaryScreen(): void
    {
        $fields = iterator_to_array($this->translationScreenFields('de'));

        $this->assertContains('slug', array_map(static fn ($field) => $field->getAsDto()->getProperty(), $fields));
    }

    /**
     * The fields the edit screen yields when it is opened on a language.
     *
     * @return iterable<mixed>
     */
    private function translationScreenFields(string $asked = 'es', ?Media $ogImage = null, ?MediaTranslator $mediaTranslator = null): iterable
    {
        $page = new Page()->setTitle('Nos ateliers')->setSlug('ateliers')->setOgImage($ogImage);
        new \ReflectionProperty(Page::class, 'id')->setValue($page, 12);

        $request = new Request([PageCrudController::CONTENT_LOCALE_PARAM => $asked]);
        $requestStack = new RequestStack([$request]);

        $pageTranslator = $this->createStub(PageTranslator::class);
        $pageTranslator->method('getTranslatableLocales')->willReturn(['es']);
        $pageTranslator->method('promptValues')->willReturn(['title' => '[Nos ateliers]', 'summarySocialNetwork' => null]);

        $controller = $this->createController([
            'adminContextProvider' => $this->createAdminContextProvider($this->createAdminContext($page)),
            'requestStack' => $requestStack,
            'pageTranslator' => $pageTranslator,
            'siteLocales' => new SiteLocales(['fr', 'es'], 'fr'),
            'mediaTranslator' => $mediaTranslator,
        ]);
        $controller->setContainer($this->createContainer([]));

        return $controller->configureFields(Crud::PAGE_EDIT);
    }

    // A share image as read back from the database, its id set the way Doctrine sets it
    private function createOgImage(): Media
    {
        $media = new Media()->setFilename('medias/site/media-ab.webp')->setAlt('Nos ateliers')->setMimeType('image/webp');
        new \ReflectionProperty(Media::class, 'id')->setValue($media, 7);

        return $media;
    }

    // A real MediaTranslator over a stubbed table, the rows it would stage handed to $staged
    private function createMediaTranslator(array &$staged = []): MediaTranslator
    {
        $contentTranslator = $this->createStub(ContentTranslator::class);
        $contentTranslator->method('isActive')->willReturn(true);
        $contentTranslator->method('values')->willReturn([]);
        $contentTranslator->method('stage')->willReturnCallback(static function (string $owner, int $id, string $locale, array $values) use (&$staged): void {
            $staged[] = [$owner, $id, $locale, $values];
        });

        return new MediaTranslator($contentTranslator);
    }

    // A page with a share image offers it in the language on screen, right under the texts that go with it on a network: the language's alternative text, and a picture of its own when the image carries words
    public function testConfigureFieldsOnALanguageScreenOffersTheShareImageOfThatLanguage(): void
    {
        $ogImage = $this->createOgImage();
        $fields = iterator_to_array($this->translationScreenFields(ogImage: $ogImage, mediaTranslator: $this->createMediaTranslator()));

        $properties = array_map(static fn ($field) => $field->getAsDto()->getProperty(), $fields);
        $this->assertSame(['title', 'summarySocialNetwork', PageCrudController::OG_IMAGE_TRANSLATION_FIELD, PageCrudController::OG_IMAGE_TRANSLATION_RENDERED, 'blocks'], array_slice($properties, array_search('title', $properties, true), 5));

        $options = $this->findFieldByProperty($fields, PageCrudController::OG_IMAGE_TRANSLATION_FIELD)->getAsDto()->getFormTypeOptions();
        $this->assertFalse($options['mapped'], 'A mapped field would write the language over the image every language shares.');
        $this->assertSame($ogImage, $options['media']);
        $this->assertTrue($options['og_image'], 'A file dropped for one language skips the conversion the share image gets, so only the formats every network reads are taken.');
        $this->assertSame('[Nos ateliers]', $options['data']['alt']);
    }

    // A page with no share image has nothing to say in another language: the language's own picture is given once the image itself is chosen
    public function testConfigureFieldsOnALanguageScreenOffersNoShareImageWhenThePageHasNone(): void
    {
        $properties = array_map(static fn ($field) => $field->getAsDto()->getProperty(), iterator_to_array($this->translationScreenFields(mediaTranslator: $this->createMediaTranslator())));

        $this->assertNotContains(PageCrudController::OG_IMAGE_TRANSLATION_FIELD, $properties);
    }

    // What the language screen sent is staged on the image, written with the page on its flush: the alternative text, and the picture under a name carrying the language
    public function testALanguageScreenStagesTheShareImageOfThatLanguage(): void
    {
        $staged = [];
        $ogImage = $this->createOgImage();
        $page = new Page()->setTitle('Nos ateliers')->setSlug('ateliers')->setOgImage($ogImage);
        $picture = tempnam(sys_get_temp_dir(), 'og');
        file_put_contents($picture, 'picture');

        $controller = $this->createController(['mediaTranslator' => $this->createMediaTranslator($staged)]);
        new \ReflectionMethod($controller, 'stageOgImageTranslation')->invoke($controller, $page, 'es', [
            PageCrudController::OG_IMAGE_TRANSLATION_FIELD => ['alt' => 'Nuestros talleres', 'file' => new File($picture)],
            PageCrudController::OG_IMAGE_TRANSLATION_RENDERED => '1',
        ]);
        unlink($picture);

        $this->assertSame([Translation::OWNER_MEDIA, 7, 'es', ['alt' => 'Nuestros talleres']], $staged[0]);
        $this->assertMatchesRegularExpression('#^medias/site/media-ab-es-[0-9a-f]{8}\.#', $staged[1][3][MediaTranslator::FILE]);
    }

    // A submission that never carried the marker never carried the share image either: staging the null it reads as would take the language's alternative text away
    public function testASubmissionWithoutTheRenderedMarkerStagesNoShareImage(): void
    {
        $staged = [];
        $page = new Page()->setTitle('Nos ateliers')->setSlug('ateliers')->setOgImage($this->createOgImage());

        $controller = $this->createController(['mediaTranslator' => $this->createMediaTranslator($staged)]);
        new \ReflectionMethod($controller, 'stageOgImageTranslation')->invoke($controller, $page, 'es', [
            PageCrudController::OG_IMAGE_TRANSLATION_FIELD => ['alt' => null],
            PageCrudController::OG_IMAGE_TRANSLATION_RENDERED => null,
        ]);

        $this->assertSame([], $staged);
    }

    // The "Health check" tab and its panel field only make sense once the page exists and has been checked at least once (see PageHealthCheckExtension) - onlyWhenUpdating() keeps both off the "new" page entirely
    public function testConfigureFieldsHealthCheckTabAndPanelAreOnlyDisplayedWhenEditing(): void
    {
        $fields = $this->createController()->configureFields(Crud::PAGE_EDIT);
        $healthCheckField = $this->findFieldByProperty($fields, 'healthCheck');

        $this->assertNotNull($healthCheckField);
        $this->assertTrue($healthCheckField->getAsDto()->isDisplayedOn(Crud::PAGE_EDIT));
        $this->assertFalse($healthCheckField->getAsDto()->isDisplayedOn(Crud::PAGE_NEW));
        $this->assertSame(PageHealthCheckPanelType::class, $healthCheckField->getAsDto()->getFormType());
    }

    // The QR code needs a saved entity id - same onlyWhenUpdating() reasoning as the Health check panel, and it previously only ever rendered on the edit page too (a separate template is used for "new")
    public function testConfigureFieldsQrCodeFieldIsOnlyDisplayedWhenEditing(): void
    {
        $fields = $this->createController()->configureFields(Crud::PAGE_EDIT);
        $qrCodeField = $this->findFieldByProperty($fields, 'qrcode');

        $this->assertNotNull($qrCodeField);
        $this->assertTrue($qrCodeField->getAsDto()->isDisplayedOn(Crud::PAGE_EDIT));
        $this->assertFalse($qrCodeField->getAsDto()->isDisplayedOn(Crud::PAGE_NEW));
        $this->assertSame(PageQrCodeType::class, $qrCodeField->getAsDto()->getFormType());
    }

    // Whether a page is indexed is as telling as whether it is published, so it gets its own column and its own index switch, next to "isPublished"
    public function testConfigureFieldsShowsIsIndexableOnIndex(): void
    {
        $fields = $this->createController()->configureFields(Crud::PAGE_INDEX);
        $isIndexable = $this->findFieldByProperty($fields, 'isIndexable');

        $this->assertNotNull($isIndexable);
        $this->assertTrue($isIndexable->getAsDto()->isDisplayedOn(Crud::PAGE_INDEX));
    }

    // Both columns hold the same value for every row of the trash (see deleteEntity()), and "isIndexable" would stay clickable there with no "isPublished" cell left for the "publication-switch" controller to disable it from
    public function testConfigureFieldsHidesPublicationColumnsInTheTrash(): void
    {
        $requestStack = new RequestStack([new Request(['trash' => 1])]);

        $fields = $this->createController(['requestStack' => $requestStack])->configureFields(Crud::PAGE_INDEX);

        $this->assertFalse($this->findFieldByProperty($fields, 'isPublished')->getAsDto()->isDisplayedOn(Crud::PAGE_INDEX));
        $this->assertFalse($this->findFieldByProperty($fields, 'isMembersOnly')->getAsDto()->isDisplayedOn(Crud::PAGE_INDEX));
        $this->assertFalse($this->findFieldByProperty($fields, 'isIndexable')->getAsDto()->isDisplayedOn(Crud::PAGE_INDEX));
    }

    // A private site may close its root, so the home page's form offers the members-only box as any other
    public function testConfigureFieldsOffersTheMembersOnlyBoxOnTheHomePage(): void
    {
        $page = new Page()->setTitle('Accueil')->setSlug('home');

        $controller = $this->createController([
            'adminContextProvider' => $this->createAdminContextProvider($this->createAdminContext($page)),
        ]);
        $controller->setContainer($this->createContainer([]));
        $fields = $controller->configureFields(Crud::PAGE_EDIT);

        $this->assertTrue($this->findFieldByProperty($fields, 'isMembersOnly')->getAsDto()->isDisplayedOn(Crud::PAGE_EDIT));
    }

    public function testCreateIndexQueryBuilderFiltersOutDeletedPagesByDefault(): void
    {
        $requestStack = new RequestStack([new Request()]);

        $repository = $this->createStub(EntityRepositoryInterface::class);
        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->expects($this->once())->method('andWhere')->with('entity.isDeleted = :isDeleted')->willReturnSelf();
        $queryBuilder->expects($this->once())->method('setParameter')->with('isDeleted', false)->willReturnSelf();
        $repository->method('createQueryBuilder')->willReturn($queryBuilder);

        $controller = $this->createController(['requestStack' => $requestStack]);
        $controller->setContainer($this->createContainer([
            EntityRepositoryInterface::class => $repository,
        ]));

        $controller->createIndexQueryBuilder(
            new SearchDto(new Request(), null, null, [], [], null),
            new EntityDto(Page::class, new ClassMetadata(Page::class)),
            new FieldCollection([]),
            new FilterCollection([]),
        );
    }

    // --- deletePermanently leaves a "gone" redirect behind -----------------------------------------------

    private function deletePermanentlyWith(Page $page, EntityManagerInterface $manager, ?Redirect $existing = null, array $pointingAtIt = []): void
    {
        $redirectRepository = $this->createStub(RedirectRepository::class);
        $redirectRepository->method('findByToUrl')->willReturn($pointingAtIt);
        $redirectRepository->method('findOneByFromPath')->willReturn($existing);

        $controller = $this->createController(['redirectRepository' => $redirectRepository]);
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'security.csrf.token_manager' => $this->createCsrfTokenManager(true),
            'request_stack' => $this->createRequestStackWithSession(),
        ]));

        $controller->deletePermanently($this->createAdminContext($page), new Request(['token' => 'token']), $manager);
    }

    // The trash's own 410 (see PageController::display()) dies with the row - without this the url would drop back to a plain 404
    public function testDeletePermanentlyPersistsAGoneRedirectForThePageUrl(): void
    {
        $page = new Page()->setTitle('Old')->setSlug('old-page');

        // A stub rather than a mock: what matters is the entity handed to persist(), captured here, not that the call happened
        $persisted = null;
        $manager = $this->createStub(EntityManagerInterface::class);
        $manager->method('persist')->willReturnCallback(static function (object $entity) use (&$persisted): void {
            $persisted = $entity;
        });

        $this->deletePermanentlyWith($page, $manager);

        $this->assertInstanceOf(Redirect::class, $persisted);
        $this->assertSame('/pages/old-page', $persisted->getFromPath());
        $this->assertTrue($persisted->isGone());
        $this->assertNull($persisted->getToUrl());
    }

    // A target the admin set up deliberately says more than a dead end, and fromPath is unique anyway
    public function testDeletePermanentlyLeavesAnExistingRedirectOnThatPathAlone(): void
    {
        $page = new Page()->setTitle('Old')->setSlug('old-page');
        $existing = new Redirect()->setFromPath('/pages/old-page')->setToUrl('/pages/bundles');

        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->expects($this->never())->method('persist');

        $this->deletePermanentlyWith($page, $manager, $existing);
    }

    // The urls that redirected to this page led to content just as removed - they answer 410 too, rather than being deleted and dropping back to a 404
    public function testDeletePermanentlyTurnsRedirectsPointingAtThePageIntoGoneOnes(): void
    {
        $page = new Page()->setTitle('Old')->setSlug('old-page');
        $alias = new Redirect()->setFromPath('/pages/legacy-name')->setToUrl('/pages/old-page')->setPermanent(true);

        $manager = $this->createStub(EntityManagerInterface::class);

        $this->deletePermanentlyWith($page, $manager, pointingAtIt: [$alias]);

        $this->assertTrue($alias->isGone());
        $this->assertNull($alias->getToUrl());
        $this->assertSame('/pages/legacy-name', $alias->getFromPath());
    }

    // "home" is served at the site root, which RedirectSubscriber skips by design - a "/pages/home" row would only ever shadow the 301 PageController already answers there
    public function testDeletePermanentlyCreatesNoGoneRedirectForTheHomePage(): void
    {
        $page = new Page()->setTitle('Home')->setSlug('home');

        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->expects($this->never())->method('persist');

        $this->deletePermanentlyWith($page, $manager);
    }

    // --- access-denied smoke tests ---------------------------------------------------------------------

    public function testDeletePermanentlyDeniesAccessBelowAdmin(): void
    {
        $this->expectException(AccessDeniedException::class);

        $controller = $this->createController();
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(false),
        ]));

        $controller->deletePermanently($this->createAdminContext(new Page()), new Request(['token' => 'token']), $this->createStub(EntityManagerInterface::class));
    }

    public function testRestoreDeniesAccessBelowAdmin(): void
    {
        $this->expectException(AccessDeniedException::class);

        $controller = $this->createController();
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(false),
        ]));

        $controller->restore($this->createAdminContext(new Page()), new Request(['token' => 'token']), $this->createStub(EntityManagerInterface::class));
    }

    // The action is reached by a GET, so nothing but the token tells a click on the trash screen apart from a request an <img> fired on a logged-in admin
    public function testDeletePermanentlyRemovesNothingWhenCsrfTokenIsInvalid(): void
    {
        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->expects($this->never())->method('remove');
        $manager->expects($this->never())->method('flush');

        $controller = $this->createController();
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'security.csrf.token_manager' => $this->createCsrfTokenManager(false),
        ]));

        $controller->deletePermanently($this->createAdminContext(new Page()->setTitle('Old')->setSlug('old-page')), new Request(), $manager);
    }

    // Same GET as deletePermanently(), and the same token standing between a click and a forged request
    public function testRestoreLiftsNothingWhenCsrfTokenIsInvalid(): void
    {
        $page = new Page()->setTitle('Old Page')->setSlug('old-page')->setIsDeleted(true);

        $controller = $this->createController();
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'security.csrf.token_manager' => $this->createCsrfTokenManager(false),
        ]));

        $controller->restore($this->createAdminContext($page), new Request(), $this->createStub(EntityManagerInterface::class));

        $this->assertTrue($page->isDeleted());
    }

    // A page archived by publishAsReplacement() reclaims its real slug on restore if nothing else has taken it since, and archivedSlug is cleared
    public function testRestoreReclaimsArchivedSlugWhenFree(): void
    {
        $page = new Page()->setTitle('Home')->setSlug('home-archived')->setArchivedSlug('home')->setIsDeleted(true);

        $pageRepository = $this->createStub(PageRepository::class);
        $pageRepository->method('findOneBy')->willReturn(null);

        $controller = $this->createController(['pageRepository' => $pageRepository]);
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'security.csrf.token_manager' => $this->createCsrfTokenManager(true),
            'request_stack' => $this->createRequestStackWithSession(),
        ]));

        $controller->restore($this->createAdminContext($page), new Request(['token' => 'token']), $this->createStub(EntityManagerInterface::class));

        $this->assertSame('home', $page->getSlug());
        $this->assertNull($page->getArchivedSlug());
        $this->assertFalse($page->isDeleted());
    }

    // Someone else has taken the archived slug since - keeps the technical slug instead, still clears archivedSlug (no dangling reference to retry indefinitely)
    public function testRestoreKeepsTechnicalSlugWhenArchivedSlugIsTaken(): void
    {
        $page = new Page()->setTitle('Home')->setSlug('home-archived')->setArchivedSlug('home')->setIsDeleted(true);

        $pageRepository = $this->createStub(PageRepository::class);
        $pageRepository->method('findOneBy')->willReturn(new Page());

        $controller = $this->createController(['pageRepository' => $pageRepository]);
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'security.csrf.token_manager' => $this->createCsrfTokenManager(true),
            'request_stack' => $this->createRequestStackWithSession(),
        ]));

        $controller->restore($this->createAdminContext($page), new Request(['token' => 'token']), $this->createStub(EntityManagerInterface::class));

        $this->assertSame('home-archived', $page->getSlug());
        $this->assertNull($page->getArchivedSlug());
    }

    // A page trashed the regular way (never archived by a replacement swap) is untouched by this logic
    public function testRestoreLeavesSlugUntouchedWhenNeverArchived(): void
    {
        $page = new Page()->setTitle('Old Page')->setSlug('old-page')->setIsDeleted(true);

        $controller = $this->createController();
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'security.csrf.token_manager' => $this->createCsrfTokenManager(true),
            'request_stack' => $this->createRequestStackWithSession(),
        ]));

        $controller->restore($this->createAdminContext($page), new Request(['token' => 'token']), $this->createStub(EntityManagerInterface::class));

        $this->assertSame('old-page', $page->getSlug());
    }

    // An entityId pointing at nothing would build the url off a null
    public function testQrcodeAnswersNotFoundWhenPageIsGone(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $controller = $this->createController();
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
        ]));

        $controller->qrcode($this->createAdminContext(null), new QrCodeGenerator(new TagAwareAdapter(new ArrayAdapter())));
    }

    public function testQrcodeDeniesAccessBelowEditor(): void
    {
        $this->expectException(AccessDeniedException::class);

        $controller = $this->createController();
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(false),
        ]));

        $controller->qrcode($this->createAdminContext(new Page()), new QrCodeGenerator(new TagAwareAdapter(new ArrayAdapter())));
    }

    public function testExportSqlDeniesAccessBelowSiteRoleAdmin(): void
    {
        $this->expectException(AccessDeniedException::class);

        $controller = $this->createController();
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(false),
        ]));

        $controller->exportSql($this->createAdminContext(new Page()));
    }

    public function testExportJsonDeniesAccessBelowSiteRoleAdmin(): void
    {
        $this->expectException(AccessDeniedException::class);

        $controller = $this->createController();
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(false),
        ]));

        $controller->exportJson($this->createAdminContext(new Page()));
    }

    // Both exports used to hardcode ROLE_SUPER_ADMIN, where the rest of the screen reads site-role-admin - ROLE_EDITOR here, from createConfigService()
    public function testTheSqlAndJsonExportsAskForTheConfiguredRole(): void
    {
        $checker = $this->createMock(AuthorizationCheckerInterface::class);
        $checker->expects($this->exactly(2))
            ->method('isGranted')
            ->with('ROLE_EDITOR')
            ->willReturn(true);

        $connection = $this->createStub(Connection::class);
        $connection->method('fetchAllAssociative')->willReturn([]);

        $controller = $this->createController(['connection' => $connection]);
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $checker,
            'request_stack' => $this->createRequestStackWithSession(),
        ]));

        $controller->exportSql($this->createAdminContext(new Page()));
        $controller->exportJson($this->createAdminContext(new Page()));
    }

    public function testExportCsvDelegatesToTableExporterWhenGranted(): void
    {
        $connection = $this->createStub(Connection::class);
        $connection->method('fetchAllAssociative')->willReturn([['slug' => 'about']]);

        $tableExporter = $this->createMock(TableExporter::class);
        $tableExporter->expects($this->once())
            ->method('export')
            ->with(ExportFormat::Csv, 'site_page', [['slug' => 'about']])
            ->willReturn(new Response());

        $controller = $this->createController(['connection' => $connection, 'tableExporter' => $tableExporter]);
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'request_stack' => $this->createRequestStackWithSession(),
        ]));

        $controller->exportCsv($this->createAdminContext(new Page()));
    }

    public function testExportSelectionDeniesAccessBelowSiteRoleAdmin(): void
    {
        $this->expectException(AccessDeniedException::class);

        $controller = $this->createController();
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(false),
        ]));

        $controller->exportSelection(
            $this->createAdminContext(new Page()),
            new BatchActionDto('exportSelection', [1], Page::class, 'token'),
        );
    }

    public function testExportSelectionThrowsBadRequestWhenEntityFqcnMismatches(): void
    {
        $this->expectException(BadRequestHttpException::class);

        $controller = $this->createController();
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
        ]));

        $controller->exportSelection(
            $this->createAdminContext(new Page()),
            new BatchActionDto('exportSelection', [1], Redirect::class, 'token'),
        );
    }

    public function testExportSelectionRedirectsWhenCsrfTokenIsInvalid(): void
    {
        $pageRepository = $this->createMock(PageRepository::class);
        $pageRepository->expects($this->never())->method('findBy');

        $controller = $this->createController(['pageRepository' => $pageRepository]);
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'security.csrf.token_manager' => $this->createCsrfTokenManager(false),
        ]));

        $response = $controller->exportSelection(
            $this->createAdminContext(new Page()),
            new BatchActionDto('exportSelection', [1], Page::class, 'invalid'),
        );

        $this->assertSame('/management/pages', $response->getTargetUrl());
    }

    public function testExportSelectionExportsSelectedPagesWithTheirBlocks(): void
    {
        $block = new Block()->setKind('text')->setPosition(0)->setData(['content' => 'hello']);
        $page = new Page()->setTitle('About')->setSlug('about')->setIsPublished(true);
        $page->addBlock($block);

        $pageRepository = $this->createMock(PageRepository::class);
        $pageRepository->expects($this->once())
            ->method('findBy')
            ->with(['id' => [1]])
            ->willReturn([$page]);

        $expectedItems = [[
            'title' => 'About',
            'slug' => 'about',
            'changeFrequency' => null,
            'priority' => null,
            'isPublished' => true,
            'isIndexable' => true,
            'isMembersOnly' => false,
            'summarySocialNetwork' => null,
            'options' => [],
            'ogImage' => null,
            'blocks' => [[
                'kind' => 'text',
                'position' => 0,
                'data' => ['content' => 'hello'],
                'animation' => null,
                'hidden' => false,
                'showFrom' => null,
                'showUntil' => null,
                'medias' => [],
                'slots' => [],
            ]],
            'translations' => [],
        ]];

        $expectedResponse = new BinaryFileResponse(tempnam(sys_get_temp_dir(), 'export_test_'));
        $contentExporter = $this->createMock(ContentExporter::class);
        $contentExporter->expects($this->once())
            ->method('export')
            ->with('site_page', $expectedItems, [])
            ->willReturn($expectedResponse);

        $controller = $this->createController(['pageRepository' => $pageRepository, 'contentExporter' => $contentExporter]);
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'security.csrf.token_manager' => $this->createCsrfTokenManager(true),
        ]));

        $response = $controller->exportSelection(
            $this->createAdminContext(new Page()),
            new BatchActionDto('exportSelection', [1], Page::class, 'valid'),
        );

        $this->assertSame($expectedResponse, $response);
    }

    public function testExportSelectionRegistersMediaFilesAlongsideTheirMetadata(): void
    {
        $projectDir = sys_get_temp_dir() . '/page_export_test_' . bin2hex(random_bytes(4));
        mkdir($projectDir . '/public/uploads', 0777, true);
        $filename = 'uploads/photo.jpg';
        file_put_contents($projectDir . '/public/' . $filename, 'fake-image-bytes');

        $media = new Media()
            ->setFilename($filename)
            ->setRole('illustration')
            ->setAlt('A photo')
            ->setPosition(0);
        $block = new Block()->setKind('image')->setPosition(0)->setData([]);
        $block->addMedia($media);
        $page = new Page()->setTitle('About')->setSlug('about')->setIsPublished(true);
        $page->addBlock($block);

        $pageRepository = $this->createStub(PageRepository::class);
        $pageRepository->method('findBy')->willReturn([$page]);

        $contentExporter = $this->createMock(ContentExporter::class);
        $contentExporter->expects($this->once())
            ->method('export')
            ->with('site_page', $this->callback(function (array $items) use ($filename): bool {
                $medias = $items[0]['blocks'][0]['medias'];
                $this->assertCount(1, $medias);
                $this->assertSame('illustration', $medias[0]['role']);
                $this->assertSame('A photo', $medias[0]['alt']);
                $this->assertSame(basename($filename), $medias[0]['originalFilename']);
                $this->assertArrayHasKey('file', $medias[0]);
                $this->assertArrayNotHasKey('content', $medias[0]);

                return true;
            }), $this->callback(function (array $files) use ($projectDir, $filename): bool {
                $this->assertCount(1, $files);
                $diskPath = array_values($files)[0];
                $this->assertSame($projectDir . '/public/' . $filename, $diskPath);

                return true;
            }))
            ->willReturn(new BinaryFileResponse(tempnam(sys_get_temp_dir(), 'export_test_')));

        $controller = $this->createController([
            'pageRepository' => $pageRepository,
            'contentExporter' => $contentExporter,
            'pageExportProvider' => new PageExportProvider($pageRepository, new BlockDataExporter($projectDir)),
        ]);
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'security.csrf.token_manager' => $this->createCsrfTokenManager(true),
        ]));

        $controller->exportSelection(
            $this->createAdminContext(new Page()),
            new BatchActionDto('exportSelection', [1], Page::class, 'valid'),
        );

        unlink($projectDir . '/public/' . $filename);
        rmdir($projectDir . '/public/uploads');
        rmdir($projectDir . '/public');
        rmdir($projectDir);
    }

    private function createCsrfTokenManager(bool $valid): CsrfTokenManagerInterface
    {
        $manager = $this->createStub(CsrfTokenManagerInterface::class);
        $manager->method('isTokenValid')->willReturn($valid);
        $manager->method('getToken')->willReturnCallback(static fn (string $tokenId): CsrfToken => new CsrfToken($tokenId, 'token'));

        return $manager;
    }

    // A confirmation names the row it acts on, resolved row by row, and a row saved without a title by its id
    public function testTheDuplicateConfirmationNamesThePage(): void
    {
        $confirmation = new \ReflectionMethod(PageCrudController::class, 'titledConfirmation')->invoke(null, 'confirm.duplicate');
        $untitled = new Page()->setTitle('');
        new \ReflectionProperty(Page::class, 'id')->setValue($untitled, 7);

        $this->assertSame(['%title%' => 'item-1'], $confirmation(new Page()->setTitle('item-1'))->getParameters());
        $this->assertSame(['%title%' => 'item-2'], $confirmation(new Page()->setTitle('item-2'))->getParameters());
        $this->assertSame(['%title%' => '#7'], $confirmation($untitled)->getParameters());
        $this->assertSame('confirm.duplicate', $confirmation($untitled)->getMessage());
        $this->assertSame('site', $confirmation($untitled)->getDomain());
    }

    // --- 12/11/2026 audit: the page wins over redirects, every language redirected, slugs and titles kept unique and within their columns ---

    // A translator answering the writing language and English for every page
    private function bilingualTranslator(): PageTranslator
    {
        $pageTranslator = $this->createStub(PageTranslator::class);
        $pageTranslator->method('translatedLocales')->willReturn(['fr', 'en']);

        return $pageTranslator;
    }

    // A redirect repository whose findOneByFromPath() answers from these rows, keyed by path
    private function redirectsByPath(array $redirects): RedirectRepository
    {
        $repository = $this->createStub(RedirectRepository::class);
        $repository->method('findOneByFromPath')->willReturnCallback(static fn (string $path): ?Redirect => $redirects[$path] ?? null);
        $repository->method('findByToUrl')->willReturn([]);

        return $repository;
    }

    // A "gone" row left by a removed page, or a redirect left by a renamed one, would answer 410 or send elsewhere before the router reaches a new page taking the slug back
    public function testANewPageRemovesTheRedirectsLeftOnItsUrls(): void
    {
        $gone = new Redirect()->setFromPath('/pages/promo')->setGone(true);
        $localized = new Redirect()->setFromPath('/en/pages/promo')->setToUrl('/en/pages/b');

        $removed = [];
        $manager = $this->createStub(EntityManagerInterface::class);
        $manager->method('remove')->willReturnCallback(static function (object $entity) use (&$removed): void {
            $removed[] = $entity;
        });

        $controller = $this->createController([
            'redirectRepository' => $this->redirectsByPath(['/pages/promo' => $gone, '/en/pages/promo' => $localized]),
            'pageTranslator' => $this->bilingualTranslator(),
        ]);
        $controller->persistEntity($manager, new Page()->setTitle('Promo')->setSlug('promo'));

        $this->assertSame([$gone, $localized], $removed);
    }

    // An unpublished page saved under a slug a redirect holds takes it back as well: the day it is published, its url must reach it
    public function testAnUpdatedDraftRemovesTheRedirectLeftOnItsUrl(): void
    {
        $left = new Redirect()->setFromPath('/pages/a')->setToUrl('/pages/b');
        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->method('getUnitOfWork')->willReturn($this->createManagerWithOriginalData(['slug' => 'a', 'title' => 'A', 'isPublished' => false])->getUnitOfWork());
        $manager->expects($this->once())->method('remove')->with($left);

        $this->createController(['redirectRepository' => $this->redirectsByPath(['/pages/a' => $left])])
            ->updateEntity($manager, new Page()->setTitle('A')->setSlug('a'));
    }

    // A renamed page's url is redirected in each language it is translated in, not only in the writing one
    public function testARenamedPageIsRedirectedInEveryLanguage(): void
    {
        $page = new Page()->setTitle('Same Title')->setSlug('new-slug')->setIsPublished(true);
        $manager = $this->createManagerWithOriginalData(['slug' => 'old-slug', 'title' => 'Same Title', 'isPublished' => true]);
        $persisted = [];
        $manager->method('persist')->willReturnCallback(static function (object $entity) use (&$persisted): void {
            $persisted[] = $entity;
        });

        $this->createController(['redirectRepository' => $this->redirectsByPath([]), 'pageTranslator' => $this->bilingualTranslator()])
            ->updateEntity($manager, $page);

        $redirects = array_values(array_filter($persisted, static fn (object $entity): bool => $entity instanceof Redirect));
        $this->assertSame(
            ['/pages/old-slug' => '/pages/new-slug', '/en/pages/old-slug' => '/en/pages/new-slug'],
            array_combine(array_map(static fn (Redirect $r): string => (string) $r->getFromPath(), $redirects), array_map(static fn (Redirect $r): ?string => $r->getToUrl(), $redirects))
        );
    }

    // A page removed for good answers 410 in each of its languages
    public function testDeletePermanentlyLeavesAGoneRowInEveryLanguage(): void
    {
        $persisted = [];
        $manager = $this->createStub(EntityManagerInterface::class);
        $manager->method('persist')->willReturnCallback(static function (object $entity) use (&$persisted): void {
            $persisted[] = $entity;
        });

        $controller = $this->createController(['redirectRepository' => $this->redirectsByPath([]), 'pageTranslator' => $this->bilingualTranslator()]);
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'security.csrf.token_manager' => $this->createCsrfTokenManager(true),
            'request_stack' => $this->createRequestStackWithSession(),
        ]));
        $controller->deletePermanently($this->createAdminContext(new Page()->setTitle('Old')->setSlug('old-page')), new Request(['token' => 'token']), $manager);

        $this->assertSame(['/pages/old-page', '/en/pages/old-page'], array_map(static fn (Redirect $r): ?string => $r->getFromPath(), $persisted));
    }

    // A title renamed to one another page's slug already stands for gets a suffix, rather than a unique constraint violation
    public function testARenamedTitleTakingAnotherPagesSlugGetsASuffix(): void
    {
        $other = new Page()->setSlug('contact');
        new \ReflectionProperty(Page::class, 'id')->setValue($other, 2);
        $page = new Page()->setTitle('Contact')->setSlug('tarifs');
        new \ReflectionProperty(Page::class, 'id')->setValue($page, 1);

        $pageRepository = $this->createStub(PageRepository::class);
        $pageRepository->method('findOneBy')->willReturnCallback(static fn (array $criteria): ?Page => 'contact' === $criteria['slug'] ? $other : null);

        $this->createController(['pageRepository' => $pageRepository])
            ->updateEntity($this->createManagerWithOriginalData(['slug' => 'tarifs', 'title' => 'Tarifs']), $page);

        $this->assertSame('contact-2', $page->getSlug());
    }

    // The page's own slug is no collision with itself
    public function testASavedPageKeepsItsOwnSlug(): void
    {
        $page = new Page()->setTitle('Contact')->setSlug('contact');
        new \ReflectionProperty(Page::class, 'id')->setValue($page, 1);

        $pageRepository = $this->createStub(PageRepository::class);
        $pageRepository->method('findOneBy')->willReturn($page);

        $this->createController(['pageRepository' => $pageRepository])
            ->updateEntity($this->createManagerWithOriginalData(['slug' => 'contact', 'title' => 'Contact']), $page);

        $this->assertSame('contact', $page->getSlug());
    }

    // The home page, a page already online or one in the trash replaces nothing: the root would answer 404, or a url be lost with no redirect
    public function testPublishAsReplacementRefusesACopyThatCannotGiveUpItsPlace(): void
    {
        foreach ([new Page()->setSlug('home'), new Page()->setSlug('online')->setIsPublished(true), new Page()->setSlug('binned')->setIsDeleted(true)] as $copy) {
            $copy->setTitle('Copy')->setReplaces(7);
            $original = new Page()->setTitle('Original')->setSlug('original')->setIsPublished(true);
            new \ReflectionProperty(Page::class, 'id')->setValue($original, 7);
            $pageRepository = $this->createStub(PageRepository::class);
            $pageRepository->method('find')->willReturn($original);

            $manager = $this->createMock(EntityManagerInterface::class);
            $manager->expects($this->never())->method('flush');

            $requestStack = $this->createRequestStackWithSession();
            $controller = $this->createController(['pageRepository' => $pageRepository]);
            $controller->setContainer($this->createContainer([
                'security.authorization_checker' => $this->createAuthorizationChecker(true),
                'security.csrf.token_manager' => $this->createCsrfTokenManager(true),
                'request_stack' => $requestStack,
            ]));

            $controller->publishAsReplacement($this->createAdminContext($copy), new Request(['token' => 'token']), $manager);

            $this->assertSame('original', $original->getSlug());
            $this->assertSame(['flash.page_cannot_replace'], $requestStack->getSession()->getFlashBag()->get('danger'));
        }
    }

    // A copy of a page whose title and slug are near the 100 characters of their columns still fits them
    public function testTheCopyOfALongPageFitsItsColumns(): void
    {
        $source = new Page()->setTitle(str_repeat('t', 100))->setSlug(str_repeat('s', 100));

        $copy = $this->invokePrivate($this->createController(), 'clonePage', [$source]);

        $this->assertLessThanOrEqual(100, mb_strlen($copy->getTitle()));
        $this->assertStringEndsWith(' (label.copy_suffix)', $copy->getTitle());
        $this->assertLessThanOrEqual(100, \strlen($copy->getSlug()));
    }
}

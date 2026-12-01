<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Tests\Mcp;

use c975L\ConfigBundle\Entity\Redirect;
use c975L\ConfigBundle\Mcp\McpGuard;
use c975L\ConfigBundle\Repository\RedirectRepository;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\SiteLocales;
use c975L\SiteBundle\Entity\CollectionGroup;
use c975L\SiteBundle\Entity\CollectionItem;
use c975L\SiteBundle\Entity\Page;
use c975L\SiteBundle\Mcp\SiteAdminTools;
use c975L\SiteBundle\Mcp\SiteCollectionTools;
use c975L\SiteBundle\Mcp\SiteMcpAccess;
use c975L\SiteBundle\Mcp\SiteMcpProvider;
use c975L\SiteBundle\Repository\CollectionGroupRepository;
use c975L\SiteBundle\Repository\CollectionItemRepository;
use c975L\SiteBundle\Repository\MenuRepository;
use c975L\SiteBundle\Repository\PageRepository;
use c975L\SiteBundle\Service\CollectionItemSlugs;
use c975L\SiteBundle\Service\MenuLocations;
use c975L\SiteBundle\Service\PagePublicUrlResolver;
use c975L\SiteBundle\Service\PageSlugs;
use c975L\SiteBundle\Service\PageTranslator;
use c975L\SiteBundle\Service\PageTrash;
use c975L\UiBundle\Service\BlockTextCollector;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\UnitOfWork;
use Mcp\Server\Exception\ToolCallException;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class SiteMcpProviderTest extends TestCase
{
    // The tools named under the "site" key, the collections' joined, the writing ones flagged, none destroying, a live edit said plainly
    public function testTools(): void
    {
        $tools = iterator_to_array($this->provider()->getMcpTools(), false);

        $this->assertSame('site', $this->provider()->getMcpKey());
        $this->assertSame(['site_page_list', 'site_page_get', 'site_page_create', 'site_page_edit', 'site_collection_list', 'site_collection_get', 'site_collection_item_create', 'site_collection_item_edit', 'site_page_settings', 'site_page_publish', 'site_page_trashed', 'site_page_trash', 'site_page_restore', 'site_page_purge', 'site_menus', 'site_menu_save', 'site_collection_save', 'site_collection_item_move', 'site_collection_delete'], array_map(static fn ($tool): string => $tool->name, $tools));
        $this->assertSame(['site_page_list', 'site_page_get', 'site_collection_list', 'site_collection_get', 'site_page_trashed', 'site_menus'], array_values(array_map(static fn ($tool): string => $tool->name, array_filter($tools, static fn ($tool): bool => !$tool->writes))));
        $this->assertSame(['site_page_trash', 'site_page_purge', 'site_collection_delete'], array_values(array_map(static fn ($tool): string => $tool->name, array_filter($tools, static fn ($tool): bool => $tool->destroys))));
        $this->assertStringContainsString('already published shows on the site at once', $this->provider()->getMcpInstructions());
    }

    // A draft added unpublished with a slug kept unique, members only when the site says so, an empty title refused
    public function testCreateDraft(): void
    {
        // Another page saved under the slug, an id of its own telling it from the draft
        $other = $this->createStub(Page::class);
        $other->method('getId')->willReturn(7);
        $repository = $this->createStub(PageRepository::class);
        $repository->method('findOneBy')->willReturnCallback(static fn (array $criteria): ?Page => 'item-1' === $criteria['slug'] ? $other : null);
        $persisted = [];
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('persist')->willReturnCallback(static function (object $entity) use (&$persisted): void {
            $persisted[] = $entity;
        });

        $this->assertSame('item-1-2', $this->provider($repository, $entityManager, membersOnly: true)->create('Item 1', ' description-1 ')['slug']);
        $this->assertInstanceOf(Page::class, $persisted[0]);
        $this->assertFalse($persisted[0]->isPublished());
        $this->assertTrue($persisted[0]->isMembersOnly());
        $this->assertSame('description-1', $persisted[0]->getSummarySocialNetwork());

        $this->expectException(ToolCallException::class);
        $this->provider($repository, $entityManager)->create(' ');
    }

    // Only the fields given change, a new title renaming the slug of a published page and redirecting its old url, as the back office does
    public function testEdit(): void
    {
        $page = new Page()->setTitle('item-1')->setSlug('item-1')->setSummarySocialNetwork('description-1')->setIsPublished(true);
        $repository = $this->createStub(PageRepository::class);
        $repository->method('find')->willReturn($page);
        $unitOfWork = $this->createStub(UnitOfWork::class);
        $unitOfWork->method('getOriginalEntityData')->willReturn(['slug' => 'item-1', 'title' => 'item-1', 'isPublished' => true]);
        $persisted = [];
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getUnitOfWork')->willReturn($unitOfWork);
        $entityManager->method('persist')->willReturnCallback(static function (object $entity) use (&$persisted): void {
            $persisted[] = $entity;
        });

        $this->assertSame('item-2', $this->provider($repository, $entityManager)->edit(1, title: 'Item 2')['slug']);
        $this->assertSame(['Item 2', 'description-1'], [$page->getTitle(), $page->getSummarySocialNetwork()]);
        $this->assertInstanceOf(Redirect::class, $persisted[0]);
        $this->assertSame(['/pages/item-1', '/pages/item-2'], [$persisted[0]->getFromPath(), $persisted[0]->getToUrl()]);

        $this->provider($repository, $entityManager)->edit(1, description: '');
        $this->assertNull($page->getSummarySocialNetwork());
    }

    // A new title giving no slug is refused, nothing written
    public function testEditRefusesTitleWithoutSlug(): void
    {
        $page = new Page()->setTitle('item-1')->setSlug('item-1');
        $repository = $this->createStub(PageRepository::class);
        $repository->method('find')->willReturn($page);
        $unitOfWork = $this->createStub(UnitOfWork::class);
        $unitOfWork->method('getOriginalEntityData')->willReturn(['slug' => 'item-1', 'title' => 'item-1', 'isPublished' => false]);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getUnitOfWork')->willReturn($unitOfWork);
        $entityManager->expects($this->never())->method('flush');

        $this->expectException(ToolCallException::class);
        $this->provider($repository, $entityManager)->edit(1, title: '!!!');
    }

    // A page read with its description, no url while unpublished, and the texts of its blocks
    public function testGet(): void
    {
        $page = new Page()->setTitle('item-1')->setSlug('item-1')->setSummarySocialNetwork('description-1');
        $repository = $this->createStub(PageRepository::class);
        $repository->method('findOneByIdWithBlocks')->willReturn($page);
        $collector = $this->createStub(BlockTextCollector::class);
        $collector->method('collect')->willReturn([['owner' => 'block', 'ownerId' => 1, 'field' => 'text', 'source' => 'text-1', 'label' => 'item-1 / catalog']]);

        $read = $this->provider($repository, collector: $collector)->get(1);
        $this->assertSame(['description-1', null], [$read['description'], $read['url']]);
        $this->assertSame([['block' => 'item-1 / catalog', 'field' => 'text', 'text' => 'text-1']], $read['blocks']);
    }

    // A page in the trash answers as unknown
    public function testTrashedPageUnknown(): void
    {
        $repository = $this->createStub(PageRepository::class);
        $repository->method('find')->willReturn(new Page()->setIsDeleted(true));

        $this->expectException(ToolCallException::class);
        $this->provider($repository)->edit(1, title: 'item-2');
    }

    // An account that does not edit the pages is refused every tool
    public function testRefusedWithoutTheRole(): void
    {
        $this->expectException(ToolCallException::class);
        $this->provider(granted: false)->list();
    }

    // The provider for an account editing the pages or not, on a site whose new pages are kept for members or not
    private function provider(?PageRepository $repository = null, ?EntityManagerInterface $entityManager = null, bool $granted = true, bool $membersOnly = false, ?BlockTextCollector $collector = null): SiteMcpProvider
    {
        $repository ??= $this->createStub(PageRepository::class);
        $config = $this->createStub(ConfigServiceInterface::class);
        $config->method('get')->willReturn('ROLE_EDITOR');
        $config->method('getBool')->willReturn($membersOnly);
        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturn($granted);

        $access = new SiteMcpAccess($config, $security);

        return new SiteMcpProvider(
            $repository,
            $entityManager ?? $this->createStub(EntityManagerInterface::class),
            $config,
            $access,
            new SiteCollectionTools(
                $this->createStub(CollectionGroupRepository::class),
                $this->createStub(CollectionItemRepository::class),
                $this->createStub(CollectionItemSlugs::class),
                $this->createStub(EntityManagerInterface::class),
                $this->createStub(ValidatorInterface::class),
                $access,
            ),
            new MockClock('2026-11-21 10:00'),
            new PageSlugs($repository, $this->createStub(RedirectRepository::class), new AsciiSlugger(), new SiteLocales([], 'fr'), $this->createStub(PageTranslator::class)),
            $this->createStub(PagePublicUrlResolver::class),
            $collector ?? $this->createStub(BlockTextCollector::class),
            $this->adminTools($granted ? ['site-role-editor'] : []),
        );
    }

    // The tools added for every screen, for an account holding the role entries given
    /** @param list<string> $roles */
    private function adminTools(array $roles, ?PageRepository $pages = null, ?PageTrash $trash = null, ?EntityManagerInterface $entityManager = null, ?CollectionGroupRepository $collections = null): SiteAdminTools
    {
        $config = $this->createStub(ConfigServiceInterface::class);
        $config->method('get')->willReturnCallback(static fn (string $key): string => 'ROLE_' . $key);
        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturnCallback(static fn (string $role): bool => \in_array(substr($role, 5), $roles, true));
        $validator = $this->createStub(ValidatorInterface::class);
        $validator->method('validate')->willReturn(new ConstraintViolationList());
        $locations = $this->createStub(MenuLocations::class);
        $locations->method('has')->willReturnCallback(static fn (string $location): bool => 'navbar' === $location);

        return new SiteAdminTools(new McpGuard($security, $config, $validator), $pages ?? $this->createStub(PageRepository::class), $this->createStub(PageSlugs::class), $trash ?? $this->createStub(PageTrash::class), $this->createStub(MenuRepository::class), $locations, $collections ?? $this->createStub(CollectionGroupRepository::class), new AsciiSlugger(), $entityManager ?? $this->createStub(EntityManagerInterface::class));
    }

    // An editor writes a page's settings but neither publishes nor deletes it, an account editing nothing is refused
    public function testAdminToolsRoles(): void
    {
        $page = new Page()->setTitle('item-1')->setSlug('item-1');
        $pages = $this->createStub(PageRepository::class);
        $pages->method('find')->willReturn($page);
        $editor = $this->adminTools(['site-role-editor'], $pages);

        $editor->settings(1, indexable: false, changeFrequency: 'weekly');
        $this->assertFalse($page->isIndexable());
        $this->assertSame('weekly', $page->getChangeFrequency());
        foreach ([static fn (): array => $editor->publish(1, true), static fn (): array => $editor->toBin(1), static fn (): array => $editor->delete('item', 1)] as $call) {
            try {
                $call();
                $this->fail('An editor was not refused.');
            } catch (ToolCallException $exception) {
                $this->assertStringContainsString('administrator', $exception->getMessage());
            }
        }
        $this->expectException(ToolCallException::class);
        $this->adminTools([], $pages)->settings(1);
    }

    // A page published by an administrator, one in the bin purged through the screen's own service, a page out of the bin refused the purge
    public function testPublishAndPurge(): void
    {
        $page = new Page()->setTitle('item-1')->setSlug('item-1');
        $pages = $this->createStub(PageRepository::class);
        $pages->method('find')->willReturn($page);
        $trash = $this->createMock(PageTrash::class);
        $trash->expects($this->once())->method('purge');
        $tools = $this->adminTools(['site-role-editor', 'site-role-admin'], $pages, $trash);

        $tools->publish(1, true, true);
        $this->assertTrue($page->isPublished());
        $this->assertTrue($page->isMembersOnly());
        try {
            $tools->purge(1);
            $this->fail('A page out of the bin was purged.');
        } catch (ToolCallException $exception) {
            $this->assertStringContainsString('recycle bin', $exception->getMessage());
        }
        $page->setIsDeleted(true);
        $tools->purge(1);
    }

    // A menu created for a location the site declares, an unknown location or style refused
    public function testSaveMenu(): void
    {
        $persisted = [];
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('persist')->willReturnCallback(static function (object $entity) use (&$persisted): void {
            $persisted[] = $entity;
        });
        $tools = $this->adminTools(['site-role-editor'], entityManager: $entityManager);

        $this->assertSame('columns', $tools->saveMenu('navbar', 'columns')['style']);
        $this->assertSame('navbar', $persisted[0]->getLocation());
        foreach ([static fn (): array => $tools->saveMenu('sidebar'), static fn (): array => $tools->saveMenu('navbar', 'grid')] as $call) {
            try {
                $call();
                $this->fail('The menu was not refused.');
            } catch (ToolCallException) {
            }
        }
    }

    // An item put at a rank of its collection, the others renumbered around it, a rank past the end putting it last
    public function testMoveItem(): void
    {
        $group = new CollectionGroup()->setName('catalog');
        $items = array_map(static fn (int $rank): CollectionItem => new CollectionItem()->setCollectionGroup($group)->setTitle('item-' . $rank)->setPosition($rank), [0, 1, 2]);
        $repository = $this->createStub(EntityRepository::class);
        $repository->method('findBy')->willReturn($items);
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('find')->willReturn($items[2]);
        $entityManager->method('getRepository')->willReturn($repository);
        $tools = $this->adminTools(['site-role-editor'], entityManager: $entityManager);

        $this->assertSame(0, $tools->moveItem(3, 0)['position']);
        $this->assertSame([1, 2, 0], array_map(static fn (CollectionItem $item): int => $item->getPosition(), $items));
        $this->assertSame(2, $tools->moveItem(3, 99)['position']);
    }

    // A collection deleted with each of its items, an unknown kind refused
    public function testDeleteCollection(): void
    {
        $group = new CollectionGroup()->setName('catalog');
        $item = new CollectionItem()->setCollectionGroup($group)->setTitle('item-1');
        $collections = $this->createStub(CollectionGroupRepository::class);
        $collections->method('find')->willReturn($group);
        $repository = $this->createStub(EntityRepository::class);
        $repository->method('findBy')->willReturn([$item]);
        $removed = [];
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturn($repository);
        $entityManager->method('remove')->willReturnCallback(static function (object $entity) use (&$removed): void {
            $removed[] = $entity;
        });
        $tools = $this->adminTools(['site-role-admin'], entityManager: $entityManager, collections: $collections);

        $tools->delete('collection', 1);
        $this->assertSame([$item, $group], $removed);
        $this->expectException(ToolCallException::class);
        $tools->delete('page', 1);
    }

    // A page put in the bin and one brought back through the screen's own service, whether its slug came back said
    public function testTrashAndRestore(): void
    {
        $page = new Page()->setTitle('item-1')->setSlug('item-1');
        $pages = $this->createStub(PageRepository::class);
        $pages->method('find')->willReturn($page);
        $trash = $this->createMock(PageTrash::class);
        $trash->expects($this->once())->method('trash')->with($this->anything(), $page);
        $trash->expects($this->once())->method('restore')->with($this->anything(), $page)->willReturn(false);
        $tools = $this->adminTools(['site-role-admin'], $pages, $trash);

        $this->assertSame(['id' => 1], $tools->toBin(1));
        $page->setIsDeleted(true);
        $this->assertSame(['id' => 1, 'slugRestored' => false], $tools->restore(1));
    }
}

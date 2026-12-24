<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Tests\Repository;

use c975L\ConfigBundle\Contract\UserInterface;
use c975L\SiteBundle\Entity\Page;
use c975L\SiteBundle\Repository\PageRepository;
use c975L\SiteBundle\Tests\Repository\Entity\PageAuthorFixture;
use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Entity\Media;
use c975L\UiBundle\Repository\BlockRepository;
use Doctrine\Common\EventManager;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\UnderscoreNamingStrategy;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\ResolveTargetEntityListener;
use Doctrine\ORM\Tools\SchemaTool;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;

// The pages a social series may announce, read through a join on the page's blocks: run on SQLite in memory rather than on a stub that would only echo what it was told
#[RequiresPhpExtension('pdo_sqlite')]
class PageRepositoryTest extends TestCase
{
    private EntityManagerInterface $entityManager;

    private PageRepository $repository;

    protected function setUp(): void
    {
        $uiEntities = \dirname(new \ReflectionClass(Block::class)->getFileName());
        $config = ORMSetup::createAttributeMetadataConfig([\dirname(__DIR__, 2) . '/src/Entity', $uiEntities, __DIR__ . '/Entity'], true);
        $config->enableNativeLazyObjects(true);
        $config->setUseSchemaEditorApi(true);
        $config->setNamingStrategy(new UnderscoreNamingStrategy(\CASE_LOWER, true));
        // The author a Page names by its interface, the application's User standing behind it
        $resolver = new ResolveTargetEntityListener();
        $resolver->addResolveTargetEntity(UserInterface::class, PageAuthorFixture::class, []);
        $eventManager = new EventManager();
        $eventManager->addEventSubscriber($resolver);
        $this->entityManager = new EntityManager(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], $config), $config, $eventManager);
        new SchemaTool($this->entityManager)->createSchema(array_map($this->entityManager->getClassMetadata(...), [Page::class, Block::class, Media::class, PageAuthorFixture::class]));

        $registry = $this->createStub(ManagerRegistry::class);
        $registry->method('getManagerForClass')->willReturn($this->entityManager);
        $this->repository = new PageRepository($registry, new BlockRepository($registry));
    }

    // A published, indexable page holding a block of each kind given
    private function page(string $slug, string ...$kinds): void
    {
        $page = new Page()->setTitle($slug)->setSlug($slug)->setCreation(new \DateTimeImmutable())->setModification(new \DateTimeImmutable())->setIsPublished(true)->setIsIndexable(true);
        foreach ($kinds as $position => $kind) {
            $page->addBlock(new Block()->setKind($kind)->setPosition($position));
        }
        $this->entityManager->persist($page);
        $this->entityManager->flush();
    }

    // A legal notice stays out even with a text of its own beside its legal block, as the terms of use often have
    public function testAPageHoldingALegalBlockIsNeverACandidate(): void
    {
        $this->page('astuce', 'hero', 'text_section');
        $this->page('cgu', 'legal_model', 'text_section');
        $this->page('cookies', 'legal_model');

        $slugs = array_map(static fn (Page $page): ?string => $page->getSlug(), $this->repository->findSocialCandidates([]));

        $this->assertSame(['astuce'], $slugs);
    }

    // A page already read keeps every block once a lookup by kind or by block id went through it - a filtered fetch-join would leave it holding the matched ones alone, cached so by the render that follows
    public function testALookupByBlockLeavesThePageWithAllItsBlocks(): void
    {
        $this->page('legal', 'legal_model', 'text_section', 'hero');
        $this->entityManager->clear();
        $page = $this->repository->findOneBy(['slug' => 'legal']);
        $legalBlockId = $page->getBlocks()->first()->getId();
        $this->entityManager->clear();

        $page = $this->repository->findOneBy(['slug' => 'legal']);
        $this->repository->findByLegalModels(['']);
        $this->repository->findOneByBlockKind('legal_model');
        $this->repository->findByBlockIds([$legalBlockId]);

        $this->assertCount(3, $page->getBlocks());
        $this->assertSame([$page], $this->repository->findByBlockIds([$legalBlockId]));
        $this->assertSame($page, $this->repository->findOneByBlockKind('hero'));
    }

    // Each lookup by block, and the one by ids a menu runs for its anchors, hands back its pages with all their blocks read in its own query - the legal pages, forms, edit buttons and anchors walking them would otherwise cost one query per page
    public function testALookupByBlockReadsEveryBlockOfItsPagesUpFront(): void
    {
        $page = new Page()->setTitle('form')->setSlug('form')->setCreation(new \DateTimeImmutable())->setModification(new \DateTimeImmutable())->setIsPublished(true)->setIsIndexable(true);
        $page->addBlock(new Block()->setKind('legal_model')->setPosition(0));
        $page->addBlock(new Block()->setKind('form')->setPosition(1)->setData(['name' => 'register']));
        $page->addBlock(new Block()->setKind('hero')->setPosition(2));
        $this->entityManager->persist($page);
        $this->entityManager->flush();
        $blockId = $page->getBlocks()->first()->getId();
        $pageId = $page->getId();

        $lookups = [
            fn (): array => $this->repository->findByLegalModels(['']),
            fn (): array => $this->repository->findByLegalModelsAnyStatus(['']),
            fn (): array => $this->repository->findByBlockIds([$blockId]),
            fn (): array => [$this->repository->findOneByBlockKind('hero')],
            fn (): array => [$this->repository->findOneByFormBlockName('register')],
            fn (): array => $this->repository->findByIdsWithBlocks([$pageId]),
        ];
        foreach ($lookups as $lookup) {
            $this->entityManager->clear();
            $pages = $lookup();

            $this->assertCount(1, $pages);
            $this->assertTrue($pages[0]->getBlocks()->isInitialized());
            $this->assertCount(3, $pages[0]->getBlocks());
        }

        // No id, no query: an empty IN () is not valid SQL
        $this->assertSame([], $this->repository->findByIdsWithBlocks([]));
    }

    // The link targets walk every slot of every page, however deep: each level is already read, a page in the trash left out
    public function testEveryPageIsReadWithItsSlotsWhateverTheirDepth(): void
    {
        foreach (['item-1', 'item-2', 'trashed'] as $slug) {
            $leaf = new Block()->setKind('text_section')->setPosition(0);
            $column = new Block()->setKind('flex_columns')->setPosition(0)->addSlot($leaf);
            $page = new Page()->setTitle($slug)->setSlug($slug)->setCreation(new \DateTimeImmutable())->setModification(new \DateTimeImmutable())->setIsDeleted('trashed' === $slug);
            $page->addBlock(new Block()->setKind('cards')->setPosition(0)->addSlot($column));
            $this->entityManager->persist($page);
        }
        $this->entityManager->flush();
        $this->entityManager->clear();

        $pages = $this->repository->findAllWithBlocks();

        $this->assertSame(['item-1', 'item-2'], array_map(static fn (Page $page): ?string => $page->getSlug(), $pages));
        foreach ($pages as $page) {
            $depth = 0;
            for ($blocks = $page->getBlocks(); true; $blocks = $blocks->first()->getSlots()) {
                $this->assertTrue($blocks->isInitialized());
                if ($blocks->isEmpty()) {
                    break;
                }
                ++$depth;
            }
            $this->assertSame(3, $depth);
        }
    }
}

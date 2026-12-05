<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Tests\Controller;

use c975L\ConfigBundle\Service\LocalizedUrlGenerator;
use c975L\SiteBundle\Controller\TutorialController;
use c975L\SiteBundle\Entity\Page;
use c975L\SiteBundle\Repository\PageRepository;
use c975L\SiteBundle\Service\TutorialCatalog;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class TutorialControllerTest extends TestCase
{
    private const array FILM = ['slug' => 'site-page-creation', 'locale' => 'fr', 'version' => 1758000000, 'steps' => [['label' => 'Ouvrir', 'start' => 7.4], ['label' => 'Enregistrer', 'start' => 16.4]]];

    private function page(string $slug): Page
    {
        return new Page()->setSlug($slug);
    }

    private function controller(?Page $tutorials, bool $filmed = true): TutorialController
    {
        $catalog = $this->createStub(TutorialCatalog::class);
        $catalog->method('find')->willReturn($filmed ? self::FILM : null);

        $pageRepository = $this->createStub(PageRepository::class);
        $pageRepository->method('findOneByCollectionSource')->willReturn($tutorials);

        $urlGenerator = $this->createStub(LocalizedUrlGenerator::class);
        $urlGenerator->method('path')->willReturnCallback(static fn (string $route, array $parameters): string => 'ui_report_new' === $route ? implode(':', [$route, ...array_values($parameters)]) : '/pages/' . $parameters['page']);

        return new TutorialController($catalog, $pageRepository, $urlGenerator);
    }

    // The back office's film link lands on the film itself, on whichever page holds the tutorials
    public function testTheFilmLinkOpensTheFilmOnTheTutorialsPage(): void
    {
        $response = $this->controller($this->page('tutoriels'))->film(new Request(), 'site-page-creation');

        $this->assertSame('/pages/tutoriels#site-page-creation', $response->headers->get('Location'));
    }

    // A project not filmed yet lands on the page rather than on a 404: its link is written before the film is shot
    public function testAProjectWithNoFilmLandsOnThePage(): void
    {
        $response = $this->controller($this->page('tutoriels'), false)->film(new Request(), 'site-trash');

        $this->assertSame('/pages/tutoriels', $response->headers->get('Location'));
    }

    public function testNoTutorialsPageIsANotFound(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->controller(null)->film(new Request(), 'site-page-creation');
    }

    // An old report link is sent on, for good, to the report form of the same film and step
    public function testAnOldReportLinkReachesTheReportForm(): void
    {
        $response = $this->controller(null)->report('site-page-creation', 2);

        $this->assertSame(301, $response->getStatusCode());
        $this->assertSame('ui_report_new:tutorial:site-page-creation:2', $response->headers->get('Location'));
    }
}

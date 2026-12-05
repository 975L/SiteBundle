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
use c975L\SiteBundle\Service\TutorialFilmLocatorInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class TutorialControllerTest extends TestCase
{
    // A site showing its films on the given page, or on none
    private function controller(?string $index, bool $filmed = true): TutorialController
    {
        $filmLocator = $this->createStub(TutorialFilmLocatorInterface::class);
        $filmLocator->method('indexPath')->willReturn($index);
        $filmLocator->method('filmPath')->willReturnCallback(static fn (string $slug): ?string => null !== $index && $filmed ? $index . '#' . $slug : null);

        $urlGenerator = $this->createStub(LocalizedUrlGenerator::class);
        $urlGenerator->method('path')->willReturnCallback(static fn (string $route, array $parameters): string => implode(':', [$route, ...array_values($parameters)]));

        return new TutorialController($filmLocator, $urlGenerator);
    }

    // The back office's film link lands on the film itself, on whichever page holds the tutorials
    public function testTheFilmLinkOpensTheFilmOnTheTutorialsPage(): void
    {
        $response = $this->controller('/pages/tutoriels')->film(new Request(), 'site-page-creation');

        $this->assertSame('/pages/tutoriels#site-page-creation', $response->headers->get('Location'));
    }

    // A project not filmed yet lands on the page rather than on a 404: its link is written before the film is shot
    public function testAProjectWithNoFilmLandsOnThePage(): void
    {
        $response = $this->controller('/pages/tutoriels', false)->film(new Request(), 'site-trash');

        $this->assertSame('/pages/tutoriels', $response->headers->get('Location'));
    }

    // A site showing no film has no page to land on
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

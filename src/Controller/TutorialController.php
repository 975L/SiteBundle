<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Controller;

use c975L\ConfigBundle\Service\LocalizedUrlGenerator;
use c975L\SiteBundle\Service\SiteReportTargetProvider;
use c975L\SiteBundle\Service\TutorialFilmLocatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

// Two addresses tutorial films need beside their page: one for back office links, one for old report links
class TutorialController extends AbstractController
{
    public function __construct(
        private readonly TutorialFilmLocatorInterface $filmLocator,
        private readonly LocalizedUrlGenerator $localizedUrlGenerator,
    ) {
    }

    // FILM link used by guided projects via slug (TutorialFilmLocatorInterface); a missing film lands on the tutorials page, not 404
    #[Route(
        path: '/tutorials/film/{slug}',
        name: 'site_tutorial_film',
        requirements: ['slug' => '[a-z0-9.-]+'],
        methods: ['GET'],
    )]
    public function film(Request $request, string $slug): Response
    {
        $locale = $request->getLocale();
        $path = $this->filmLocator->filmPath($slug, $locale) ?? $this->filmLocator->indexPath($locale) ?? throw $this->createNotFoundException();

        return $this->redirect($path);
    }

    // REPORT: old film step report address, forwarded to the report form (404 where reports are closed), step 0 meaning whole film
    #[Route(
        path: '/tutorials/{slug}/report/{step}',
        name: 'site_tutorial_report',
        requirements: ['slug' => '[a-z0-9.-]{1,100}', 'step' => '\d{1,4}'],
        methods: ['GET'],
    )]
    public function report(string $slug, int $step): Response
    {
        return $this->redirect($this->localizedUrlGenerator->path('ui_report_new', ['type' => SiteReportTargetProvider::TUTORIAL, 'key' => $slug, 'step' => $step]), Response::HTTP_MOVED_PERMANENTLY);
    }
}

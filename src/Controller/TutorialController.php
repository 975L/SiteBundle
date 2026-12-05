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
use c975L\SiteBundle\Repository\PageRepository;
use c975L\SiteBundle\Service\SiteReportTargetProvider;
use c975L\SiteBundle\Service\TutorialCatalog;
use c975L\SiteBundle\Service\TutorialCollectionSourceProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

// The two addresses the tutorial films need beside the page showing them, which is an ordinary page holding a "collection" block on the tutorials source: one a back office links a film with, one a visitor's old report link still reaches
class TutorialController extends AbstractController
{
    public function __construct(
        private readonly TutorialCatalog $catalog,
        private readonly PageRepository $pageRepository,
        private readonly LocalizedUrlGenerator $localizedUrlGenerator,
    ) {
    }

    // FILM - what ConfigBundle's guided projects link their film with, knowing its slug and nothing of the page holding it. A project with no film lands on the tutorials page rather than on a 404: the link is written before the film is shot
    #[Route(
        path: '/tutorials/film/{slug}',
        name: 'site_tutorial_film',
        requirements: ['slug' => '[a-z0-9.-]+'],
        methods: ['GET'],
    )]
    public function film(Request $request, string $slug): Response
    {
        $page = $this->pageRepository->findOneByCollectionSource(TutorialCollectionSourceProvider::SOURCE);
        if (null === $page) {
            throw $this->createNotFoundException();
        }

        $url = $this->localizedUrlGenerator->path('page_display', ['page' => $page->getSlug()]);

        return $this->redirect(null === $this->catalog->find($slug, $request->getLocale()) ? $url : $url . '#' . $slug);
    }

    // REPORT - the address a film's step used to be reported at, from before the reports had a form of their own: sent on to that form, which answers 404 wherever the site keeps reports closed. Step 0 stands for the whole film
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

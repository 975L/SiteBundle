<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Management;

use c975L\ConfigBundle\Management\GuidedProjectBuilder;
use c975L\ConfigBundle\Management\TutorialFilmUrlProviderInterface;
use c975L\ConfigBundle\Security\Voter\BackOfficeAccessVoter;
use c975L\SiteBundle\Controller\Management\TutorialFilmController;
use c975L\SiteBundle\Service\TutorialCatalog;
use c975L\SiteBundle\Service\TutorialFilmLocatorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Router\AdminRouteGeneratorInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

// Sends "Watch the film" to this site's film, back office or public page, others keeping the ecosystem's
class TutorialFilmUrlProvider implements TutorialFilmUrlProviderInterface
{
    public function __construct(
        private readonly TutorialCatalog $catalog,
        private readonly TutorialFilmLocatorInterface $filmLocator,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly RequestStack $requestStack,
        private readonly GuidedProjectBuilder $guidedProjectBuilder,
        private readonly Security $security,
        private readonly AdminRouteGeneratorInterface $adminRouteGenerator,
        #[Autowire(param: 'kernel.default_locale')]
        private readonly string $defaultLocale,
    ) {
    }

    public function getFilmUrl(string $slug): ?string
    {
        $locale = $this->requestStack->getCurrentRequest()?->getLocale() ?? $this->defaultLocale;

        // A film only the back office shows comes first, unless it was found in the site's language and a public one speaks the reader's
        $private = $this->catalog->findPrivate($slug, $locale);
        if (null !== $private && ($locale === $private['locale'] || !$this->catalog->isFilmedIn($slug, $locale))) {
            $url = $this->privateFilmUrl($slug);
            if (null !== $url) {
                return $url;
            }
        }

        if (!$this->catalog->isFilmed($slug, $locale)) {
            return null;
        }

        return null !== $this->filmLocator->indexPath($locale) ? $this->urlGenerator->generate('site_tutorial_film', ['slug' => $slug]) : null;
    }

    // Film card anchor only for readers allowed by page and project roles, else null and the next link is used
    private function privateFilmUrl(string $slug): ?string
    {
        if (!$this->security->isGranted(BackOfficeAccessVoter::ACCESS) || !$this->guidedProjectBuilder->isGranted($slug)) {
            return null;
        }

        $route = $this->adminRouteGenerator->findRouteName(crudControllerFqcn: TutorialFilmController::class, actionName: 'index');

        return null === $route ? null : $this->urlGenerator->generate($route) . '#' . $slug;
    }
}

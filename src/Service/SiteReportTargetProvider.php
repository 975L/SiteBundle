<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Service;

use c975L\SiteBundle\Entity\Page;
use c975L\SiteBundle\Repository\PageRepository;
use c975L\UiBundle\Contract\ReportTargetProviderInterface;
use c975L\UiBundle\Model\ReportTarget;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

use function Symfony\Component\Translation\t;

// The pages and the tutorial films a visitor may report a problem on, a page keyed by its id and a film by its slug, one of its steps by its 1-based number
class SiteReportTargetProvider implements ReportTargetProviderInterface
{
    public const string PAGE = 'page';

    public const string TUTORIAL = 'tutorial';

    public function __construct(
        private readonly PageRepository $pageRepository,
        private readonly TutorialCatalog $catalog,
        private readonly PagePublicUrlResolver $urlResolver,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly TranslatorInterface $translator,
        private readonly RequestStack $requestStack,
        #[Autowire(param: 'kernel.default_locale')]
        private readonly string $defaultLocale,
    ) {
    }

    public function getReportTypes(): array
    {
        return [
            self::PAGE => t('label.page', [], 'site'),
            self::TUTORIAL => t('label.tutorial_films', [], 'site'),
        ];
    }

    // A film's steps are what a site rarely gets wrong alone; a page is left to each site to open
    public function isReportedByDefault(string $type): bool
    {
        return self::TUTORIAL === $type;
    }

    public function resolveReportTarget(string $type, string $key, int $step = 0): ?ReportTarget
    {
        return match ($type) {
            self::PAGE => 0 === $step && ctype_digit($key) ? $this->page((int) $key) : null,
            self::TUTORIAL => $this->tutorial($key, $step),
            default => null,
        };
    }

    // A page any visitor reads: published, not in the bin, and kept for members only to a signed-in one
    private function page(int $id): ?ReportTarget
    {
        $page = $this->pageRepository->find($id);
        if (!$page instanceof Page || !$page->isPublished() || $page->isDeleted() || ($page->isMembersOnly() && !$this->authorizationChecker->isGranted('IS_AUTHENTICATED'))) {
            return null;
        }

        return new ReportTarget((string) $page->getTitle(), $this->urlResolver->resolvePath($page, $this->locale()));
    }

    // A film of the catalog, opened by its anchor on the tutorials page, and one of its steps when given
    private function tutorial(string $slug, int $step): ?ReportTarget
    {
        $tutorial = $this->catalog->find($slug, $this->locale());
        $page = $this->pageRepository->findOneByCollectionSource(TutorialCollectionSourceProvider::SOURCE);
        if (null === $tutorial || null === $page || $step > \count($tutorial['steps'])) {
            return null;
        }

        $where = 0 === $step ? null : $this->translator->trans('label.report_tutorial_step', ['%number%' => $step, '%label%' => $tutorial['steps'][$step - 1]['label']], 'site');

        return new ReportTarget($tutorial['label'], $this->urlResolver->resolvePath($page, $this->locale()) . '#' . $tutorial['slug'], $where);
    }

    private function locale(): string
    {
        return $this->requestStack->getCurrentRequest()?->getLocale() ?? $this->defaultLocale;
    }
}

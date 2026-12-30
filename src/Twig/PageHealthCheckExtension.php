<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Twig;

use c975L\ConfigBundle\Entity\HealthCheckResult;
use c975L\ConfigBundle\Management\HealthCheckAdviceBuilder;
use c975L\ConfigBundle\Repository\HealthCheckResultRepository;
use c975L\SiteBundle\Entity\Page;
use c975L\SiteBundle\Service\PagePublicUrlResolver;
use Twig\Attribute\AsTwigFunction;

// Backs the page's "Health check" tab, a Twig function since EasyAdmin's edit context exposes no custom data
class PageHealthCheckExtension
{
    public function __construct(
        private readonly PagePublicUrlResolver $pagePublicUrlResolver,
        private readonly HealthCheckResultRepository $healthCheckResultRepository,
        // ConfigBundle's advice aggregator, so tab and dashboard read the same advice
        private readonly HealthCheckAdviceBuilder $healthCheckAdviceBuilder,
    ) {
    }

    // ['results' => HealthCheckResult[], 'advice' => string[]], empty without "site-url"; $locale is the panel's language
    #[AsTwigFunction('page_health_check')]
    public function getPanel(Page $page, ?string $locale = null): array
    {
        $url = $this->pagePublicUrlResolver->resolve($page, $locale);
        if (null === $url) {
            return ['results' => [], 'advice' => []];
        }

        // Drops site-wide "security-headers" and "observatory", already on the dashboard and only showing on the homepage
        $results = array_values(array_filter(
            $this->healthCheckResultRepository->findLatestByUrl($url),
            static fn (HealthCheckResult $result) => !\in_array($result->getKind(), ['security-headers', 'observatory'], true),
        ));

        return [
            'results' => $results,
            'advice' => $this->healthCheckAdviceBuilder->build($results),
        ];
    }
}

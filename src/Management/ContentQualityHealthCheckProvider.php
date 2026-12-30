<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Management;

use c975L\ConfigBundle\Management\ContentQualityAnalyzer;
use c975L\ConfigBundle\Management\HealthCheckExhaustiveInterface;

// Runs ContentQualityAnalyzer over published pages, passing each with url and language so PageContentOffenceLocator can find the offending block
class ContentQualityHealthCheckProvider implements HealthCheckExhaustiveInterface
{
    public function __construct(
        private readonly ContentQualityAnalyzer $contentQualityAnalyzer,
        private readonly PageHealthCheckTargets $targets,
    ) {
    }

    public function getKind(): string
    {
        return 'content-quality';
    }

    public function runChecks(): array
    {
        $pages = [];
        // One entry per page and language, each translation having its own title, prose and links
        foreach ($this->targets->all() as $target) {
            // 'indexable' lets the analyzer flag sitemap urls asking to be dropped, except deliberately noindexed pages like account ones
            $pages[] = [
                'url' => $target['url'],
                'label' => $target['label'],
                'editUrl' => $target['editUrl'],
                // The page and the language it was read in: the offences found in it are corrected on that language's screen (see PageLocaleSource)
                'source' => new PageLocaleSource($target['page'], $target['locale']),
                'indexable' => $target['page']->isIndexable(),
            ];
        }

        return $this->contentQualityAnalyzer->analyze($pages);
    }
}

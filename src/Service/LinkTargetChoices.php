<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Service;

use c975L\ConfigBundle\Management\LinkableRouteRegistry;
use c975L\SiteBundle\Entity\Page;
use c975L\SiteBundle\Repository\PageRepository;
use c975L\UiBundle\Contract\LinkTargetProviderInterface;
use c975L\UiBundle\Service\BlockAnchorCollector;
use Symfony\Contracts\Translation\TranslatorInterface;

// Flat label-sorted list of "page:ID", anchor and "route:NAME" targets for menu links and block link fields
class LinkTargetChoices implements LinkTargetProviderInterface
{
    // Built once per request: the Menu screen asks it again for each link of the menu, every page, block and anchor read anew each time
    /** @var array<string, string>|null */
    private ?array $targets = null;

    public function __construct(
        private readonly LinkableRouteRegistry $linkableRouteRegistry,
        private readonly PageRepository $pageRepository,
        private readonly TranslatorInterface $translator,
        private readonly BlockAnchorCollector $anchorCollector,
    ) {
    }

    // Every target a link can point at, keyed by label
    public function linkTargets(): array
    {
        return $this->targets ??= $this->buildTargets();
    }

    // Pages with their anchors, then the routes the bundles contribute, sorted by label
    /** @return array<string, string> */
    private function buildTargets(): array
    {
        $choices = [];
        foreach ($this->pageRepository->findAllWithBlocks() as $page) {
            // Unpublished pages stay pickable but flagged, resolving to an empty URL until published
            $pageLabel = $page->getTitle() . ($page->isPublished() ? '' : ' (' . $this->translator->trans('label.draft', [], 'site') . ')');
            $this->addChoice($choices, $pageLabel, 'page:' . $page->getId());
            $this->addAnchorChoices($choices, $page, $pageLabel);
        }

        // Contributed targets use the registry's picker label, while the rendered menu item keeps the bare title
        foreach (array_keys($this->linkableRouteRegistry->all()) as $name) {
            $this->addChoice($choices, $this->linkableRouteRegistry->pickerLabel($name), 'route:' . $name);
        }

        ksort($choices, SORT_NATURAL | SORT_FLAG_CASE);

        return $choices;
    }

    // One entry per page anchor, nested container slots included, in the same flat list
    private function addAnchorChoices(array &$choices, Page $page, string $pageLabel): void
    {
        foreach ($this->anchorCollector->collect($page->getBlocks()) as $fragment => $sectionLabel) {
            $this->addChoice($choices, $pageLabel . ' → ' . $sectionLabel, 'page:' . $page->getId() . '#' . $fragment);
        }
    }

    // Duplicate labels are numbered, else the second would replace the first in the choices
    private function addChoice(array &$choices, string $label, string $value): void
    {
        $key = $label;
        for ($i = 2; isset($choices[$key]); ++$i) {
            $key = $label . ' (' . $i . ')';
        }

        $choices[$key] = $value;
    }
}

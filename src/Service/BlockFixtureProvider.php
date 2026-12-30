<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Service;

use c975L\UiBundle\Contract\BlockFixtureProviderInterface;

// Showcase samples; "articles_slider" and "menu_link" are left out as they render nothing without real targets
class BlockFixtureProvider implements BlockFixtureProviderInterface
{
    public function getFixtures(): array
    {
        return [
            'twig_content' => [
                '' => [
                    'templatePath' => '@c975LSite/examples/twig_content_example.html.twig',
                ],
            ],
        ];
    }
}

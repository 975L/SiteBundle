<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Management;

use c975L\SiteBundle\Entity\Page;

// One dashboard row (page and language), passed as 'source' so offence links open that language's screen
readonly class PageLocaleSource
{
    public function __construct(
        public Page $page,
        public string $locale,
    ) {
    }
}

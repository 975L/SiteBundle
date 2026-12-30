<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Service;

// Where the site shows tutorial films, by default the page with the "site.collection.tutorials" block, overridable by alias
interface TutorialFilmLocatorInterface
{
    // The path of the page listing the films, null when the site shows none
    public function indexPath(string $locale): ?string;

    // The path showing one film, its anchor included, null when the site does not show it
    public function filmPath(string $slug, string $locale): ?string;
}

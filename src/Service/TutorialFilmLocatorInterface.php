<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Service;

// Where the site shows its tutorial films, asked by the film link, the report form and the guided projects: the page holding the "site.collection.tutorials" block by default (see TutorialFilmLocator), a site showing them on pages of its own aliasing this interface to its class
interface TutorialFilmLocatorInterface
{
    // The path of the page listing the films, null when the site shows none
    public function indexPath(string $locale): ?string;

    // The path showing one film, its anchor included, null when the site does not show it
    public function filmPath(string $slug, string $locale): ?string;
}

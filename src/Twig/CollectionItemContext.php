<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Twig;

// Holds the request's collection item for Twig as a stable global, since addGlobal() throws after extensions initialize
class CollectionItemContext
{
    private ?array $data = null;

    public function set(?array $data): void
    {
        $this->data = $data;
    }

    public function get(): ?array
    {
        return $this->data;
    }
}

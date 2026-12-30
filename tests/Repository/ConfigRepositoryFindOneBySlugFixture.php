<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Tests\Repository;

use c975L\ConfigBundle\Entity\Config;
use c975L\ConfigBundle\Repository\ConfigRepository;

// findOneBySlug() is magic __call(), so this double declares it, never calling the parent constructor
class ConfigRepositoryFindOneBySlugFixture extends ConfigRepository
{
    private ?string $requestedSlug = null;

    public function __construct(private readonly ?Config $config)
    {
    }

    #[\Override]
    public function findOneBySlug(string $slug): ?Config
    {
        $this->requestedSlug = $slug;

        return $this->config;
    }

    public function getRequestedSlug(): ?string
    {
        return $this->requestedSlug;
    }
}

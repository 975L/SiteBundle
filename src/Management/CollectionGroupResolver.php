<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Management;

use c975L\SiteBundle\Entity\CollectionGroup;
use c975L\SiteBundle\Repository\CollectionGroupRepository;
use c975L\UiBundle\Service\UniqueSlug;
use Symfony\Component\String\Slugger\SluggerInterface;

// Shared by both collection item importers, which used to match collections differently and create duplicates
class CollectionGroupResolver
{
    public function __construct(
        private readonly CollectionGroupRepository $collectionGroupRepository,
        private readonly SluggerInterface $slugger,
    ) {
    }

    // Never persists; $usedSlugs tracks slugs of unflushed groups findOneBySlug() cannot see; returns [CollectionGroup, isNew]
    public function resolve(string $name, array &$usedSlugs): array
    {
        $slug = strtolower($this->slugger->slug($name)->toString());
        $collectionGroup = $this->collectionGroupRepository->findOneBySlug($slug);
        if (null !== $collectionGroup) {
            return [$collectionGroup, false];
        }

        $uniqueSlug = UniqueSlug::build(
            $this->slugger,
            $name,
            fn (string $candidate): bool => isset($usedSlugs[$candidate]) || null !== $this->collectionGroupRepository->findOneBySlug($candidate)
        );
        $usedSlugs[$uniqueSlug] = true;

        return [new CollectionGroup()->setName($name)->setSlug($uniqueSlug), true];
    }
}

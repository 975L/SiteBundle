<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Service;

use c975L\UiBundle\Contract\CollectionSourceProviderInterface;
use c975L\UiBundle\Model\CollectionItem;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;

// Films as a "collection" source, its holding page being the tutorials page; no cache tag since films are dropped files
class TutorialCollectionSourceProvider implements CollectionSourceProviderInterface
{
    public const string SOURCE = 'site.collection.tutorials';

    public const string ITEM_TEMPLATE = '@c975LSite/collection/TutorialItem.html.twig';

    public function __construct(
        private readonly TutorialCatalog $catalog,
        private readonly RequestStack $requestStack,
        #[Autowire(param: 'kernel.default_locale')]
        private readonly string $defaultLocale,
    ) {
    }

    public function getSources(): array
    {
        return [
            self::SOURCE => [
                // Translated in the ui domain, where CollectionType's source choices are
                'label' => 'label.tutorials_collection_source',
                'items' => fn (?int $limit): array => $this->items($this->catalog->all($this->locale()), $limit),
                'itemTemplate' => self::ITEM_TEMPLATE,
            ],
        ];
    }

    // Films as items in order with previous and next, public so apps and back office reuse the card ($public false: no report or VideoObject)
    /**
     * @param list<array<string, mixed>> $tutorials
     *
     * @return list<CollectionItem>
     */
    public function items(array $tutorials, ?int $limit = null, bool $public = true): array
    {
        $tutorials = null === $limit ? $tutorials : \array_slice($tutorials, 0, $limit);

        $items = [];
        foreach ($tutorials as $index => $tutorial) {
            $items[] = new CollectionItem(
                title: $tutorial['label'],
                description: $tutorial['description'],
                imageUrl: $tutorial['poster'],
                // What a "collection_entry" block picks one film by (the guided tour on a demonstration's home page)
                slug: $tutorial['slug'],
                data: [
                    'tutorial' => $tutorial,
                    'number' => $index + 1,
                    'previous' => $tutorials[$index - 1] ?? null,
                    'next' => $tutorials[$index + 1] ?? null,
                    'public' => $public,
                ],
            );
        }

        return $items;
    }

    private function locale(): string
    {
        return $this->requestStack->getCurrentRequest()?->getLocale() ?? $this->defaultLocale;
    }
}

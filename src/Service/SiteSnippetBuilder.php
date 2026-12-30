<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Service;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\SiteLocales;
use c975L\UiBundle\Registry\SameAsRegistry;
use c975L\UiBundle\Service\JsonLdBuilder;

// Builds the home page's schema.org graph (Organization and WebSite) from configuration, tying site, social accounts and catalog
class SiteSnippetBuilder
{
    // Schema type from "site-schema-type": Organization, Person, ProfessionalService or LocalBusiness, which are not interchangeable
    public const array TYPES = ['Organization', 'Person', 'ProfessionalService', 'LocalBusiness'];

    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly SiteLocales $siteLocales,
        private readonly SameAsRegistry $sameAsRegistry,
        private readonly JsonLdBuilder $jsonLdBuilder = new JsonLdBuilder(),
    ) {
    }

    // Both nodes as one "@graph" with "@id" so WebSite names its publisher; empty without a site name or url
    /**
     * @param string|null $logoUrl     absolute, resolved by the caller - only a template turns a Media into a url
     * @param string|null $description the home page's own summary, which is already its meta description
     * @param string|null $locale      the language the page is being served in, the writing language when null
     *
     * @return array<string, mixed>
     */
    public function build(?string $logoUrl = null, ?string $description = null, ?string $locale = null): array
    {
        $siteName = trim((string) $this->configService->get('site-name'));
        $url = rtrim(trim((string) $this->configService->get('site-url')), '/');

        if ('' === $siteName || '' === $url) {
            return [];
        }

        $type = (string) $this->configService->get('site-schema-type');
        $type = \in_array($type, self::TYPES, true) ? $type : self::TYPES[0];

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                $this->publisher($type, $url, $siteName, trim((string) $logoUrl), trim((string) $description)),
                $this->website($type, $url, $siteName, trim((string) $description), $locale),
            ],
        ];
    }

    // Who stands behind the site, as the node every other one hangs its "@id" on.
    /** @return array<string, mixed> */
    private function publisher(string $type, string $url, string $siteName, string $image, string $description): array
    {
        $isPerson = 'Person' === $type;
        $author = trim((string) $this->configService->get('site-author'));

        return $this->clean([
            '@type' => $type,
            '@id' => self::publisherId($url, $type),
            // A personal site is about "site-author", the site name being only the fallback
            'name' => $isPerson && '' !== $author ? $author : $siteName,
            'url' => $url . '/',
            'description' => $description,
            // schema.org gives an Organization a "logo" and a Person an "image": the same file, under the property its own type reads
            'logo' => $isPerson ? '' : $image,
            'image' => $isPerson ? $image : '',
            'email' => trim((string) $this->configService->get('site-contact-email')),
            'telephone' => trim((string) $this->configService->get('site-contact-phone')),
            // Only where there is an organization for someone to have founded, and only when that someone is not the entity itself
            'founder' => $isPerson ? null : $this->founder($author, $siteName),
            // Profiles naming the publisher elsewhere (SameAsProviderInterface), telling search engines they are one entity
            'sameAs' => $this->sameAsRegistry->all(),
        ]);
    }

    // What the site itself is, naming its publisher rather than describing it twice.
    /** @return array<string, mixed> */
    private function website(string $type, string $url, string $siteName, string $description, ?string $locale): array
    {
        return $this->clean([
            '@type' => 'WebSite',
            '@id' => $url . '/#website',
            'name' => $siteName,
            'url' => $url . '/',
            'description' => $description,
            // The language this page is served in, which only ever names languages it was written in
            'inLanguage' => null !== $locale && '' !== $locale ? $locale : $this->siteLocales->getDefaultLocale(),
            'publisher' => ['@id' => self::publisherId($url, $type)],
        ]);
    }

    // The publisher's own "@id", the one a contact block describing the same business takes too (see UiBundle's JsonLdBuilder)
    private static function publisherId(string $url, string $type): string
    {
        return JsonLdBuilder::publisherId($url, 'Person' === $type);
    }

    // The same graph, encoded for a <script type="application/ld+json">; empty string when there is nothing to publish
    public function buildJson(?string $logoUrl = null, ?string $description = null, ?string $locale = null): string
    {
        return $this->jsonLdBuilder->encode($this->build($logoUrl, $description, $locale));
    }

    // Person node behind the organization, null when "site-author" repeats the site name, as one-person structures do
    /** @return array<string, string>|null */
    private function founder(string $author, string $siteName): ?array
    {
        return '' === $author || $author === $siteName ? null : ['@type' => 'Person', 'name' => $author];
    }

    /**
     * @param array<string, mixed> $snippet
     *
     * @return array<string, mixed>
     */
    private function clean(array $snippet): array
    {
        return array_filter($snippet, static fn ($value) => !\in_array($value, ['', [], null, 0], true));
    }
}

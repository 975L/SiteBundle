<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Service;

use c975L\ConfigBundle\Service\CatalogueLocalesInterface;
use c975L\UiBundle\Contract\EmailTemplateProviderInterface;
use c975L\UiBundle\Entity\EmailBlock;
use Symfony\Contracts\Translation\TranslatorInterface;

// Anti-spam, greeting, closing and signature sentences, one template each per language, looked up by name
class EmailLayoutTemplateProvider implements EmailTemplateProviderInterface
{
    // Where fullLayout.html.twig puts each of them => the catalogue key its default wording is written under
    public const array TEMPLATES = [
        'layout_no_spam' => 'text.email_layout_no_spam',
        'layout_hello' => 'text.email_layout_hello',
        'layout_closing' => 'text.email_layout_closing',
        'layout_sent_by' => 'text.email_layout_sent_by',
    ];

    public function __construct(
        private readonly TranslatorInterface $translator,
        private readonly CatalogueLocalesInterface $catalogueLocales,
    ) {
    }

    public function getEmailTemplates(): array
    {
        $templates = [];
        $locales = $this->catalogueLocales->shipping('site');

        foreach (self::TEMPLATES as $name => $key) {
            foreach ($locales as $locale) {
                // One html block each, html because the signature has a line break and bold site name a text block would escape
                $templates[$name][$locale] = [
                    [EmailBlock::TYPE_HTML, null, null, $this->translator->trans($key, [], 'site', $locale), null, null],
                ];
            }
        }

        return $templates;
    }
}

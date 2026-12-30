<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Management;

use c975L\ConfigBundle\Entity\HealthCheckResult;
use c975L\ConfigBundle\Management\ContentQualityAnalyzer;
use c975L\ConfigBundle\Management\HealthCheckAdviceBuilder;
use c975L\ConfigBundle\Management\HealthCheckAdviceProviderInterface;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

// Turns HealthCheckResult "details" into advice lines on what to do, with optional links to external reports
class PageHealthCheckAdviceBuilder implements HealthCheckAdviceProviderInterface
{
    // Kinds advised by other bundles' providers are skipped silently, as unknownKindAdvice() is for kinds nobody advises
    private const array KINDS_ADVISED_ELSEWHERE = ['backup', 'observatory'];

    // Page property behind the meta description, as named in the form, so "focusField" lands on it
    private const string DESCRIPTION_FIELD_NAME = 'summarySocialNetwork';

    // Same green/orange threshold as PageSpeed/Lighthouse; orange and red both get advice
    private const int PAGESPEED_GOOD_THRESHOLD = 90;

    private const array PAGESPEED_CATEGORY_LABELS = [
        'performance' => 'label.health_check_gauge_performance',
        'accessibility' => 'label.health_check_gauge_accessibility',
        'best-practices' => 'label.health_check_gauge_best_practices',
        'seo' => 'label.health_check_gauge_seo',
    ];

    public function __construct(
        private readonly TranslatorInterface $translator,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    // Keyed per result (kind + url), else every content-quality row showed the last page's advice
    public function buildAdvice(array $results): array
    {
        $advice = [];
        foreach ($results as $result) {
            $lines = match (true) {
                'pagespeed' === $result->getKind() => $this->pagespeedAdvice($result),
                'security-headers' === $result->getKind() => $this->securityHeadersAdvice($result),
                'w3c-html' === $result->getKind() => $this->w3cHtmlAdvice($result),
                'w3c-css' === $result->getKind() => $this->w3cCssAdvice($result),
                // Every "urls-<bundle>" kind holds exactly the same details as content-quality - same analyzer behind both, only the url list differs (see DeclaredUrlsHealthCheckProvider)
                'content-quality' === $result->getKind(), str_starts_with($result->getKind(), 'urls-') => $this->contentQualityAdvice($result),
                'ssl-certificate' === $result->getKind() => $this->sslCertificateAdvice($result),
                'mixed-content' === $result->getKind() => $this->mixedContentAdvice($result),
                'deployment' === $result->getKind() => $this->deploymentAdvice($result),
                \in_array($result->getKind(), self::KINDS_ADVISED_ELSEWHERE, true) => [],
                default => $this->unknownKindAdvice($result),
            };
            if ($lines) {
                $advice[HealthCheckAdviceBuilder::key($result)] = $lines;
            }
        }

        return $advice;
    }

    // Unknown kinds only log a line, so new providers do not silently show results without advice
    private function unknownKindAdvice(HealthCheckResult $result): array
    {
        $this->logger?->warning(sprintf('No advice mapped for health check kind "%s" - add a case to PageHealthCheckAdviceBuilder::build().', $result->getKind()), ['kind' => $result->getKind()]);

        return [];
    }

    // $items: offenders behind a "%count% of them" line, shown as a collapsed list to avoid burying other rows
    private function line(string $translationId, array $params, ?string $url, array $items = []): array
    {
        return ['text' => $this->translator->trans($translationId, $params, 'site'), 'url' => $url, 'items' => $items];
    }

    private function pagespeedAdvice(HealthCheckResult $result): array
    {
        $scores = $result->getDetails()['scores'] ?? [];
        $reportUrl = 'https://pagespeed.web.dev/report?url=' . rawurlencode($result->getUrl());

        $advice = [];
        foreach (self::PAGESPEED_CATEGORY_LABELS as $key => $labelId) {
            $score = $scores[$key] ?? null;
            if (null !== $score && $score < self::PAGESPEED_GOOD_THRESHOLD) {
                $advice[] = $this->line('label.health_check_advice_pagespeed', [
                    '%category%' => $this->translator->trans($labelId, [], 'config'),
                    '%score%' => $score,
                ], $reportUrl);
            }
        }

        return $advice;
    }

    private function securityHeadersAdvice(HealthCheckResult $result): array
    {
        $details = $result->getDetails() ?? [];
        $missing = $details['missing'] ?? [];
        $reportUrl = 'https://securityheaders.com/?q=' . rawurlencode($result->getUrl()) . '&followRedirects=on';

        $advice = [];
        if ($missing) {
            $advice[] = $this->line('label.health_check_advice_security_headers', ['%headers%' => implode(', ', $missing)], $reportUrl);
        }
        if ('*' === ($details['headers']['access-control-allow-origin'] ?? null)) {
            $advice[] = $this->line('label.health_check_advice_security_headers_cors', [], $reportUrl);
        }

        return $advice;
    }

    private function w3cHtmlAdvice(HealthCheckResult $result): array
    {
        $details = $result->getDetails() ?? [];
        $errors = \count($details['errors'] ?? []);
        $warnings = \count($details['warnings'] ?? []);
        $reportUrl = 'https://validator.w3.org/nu/?doc=' . rawurlencode($result->getUrl());

        $advice = [];
        if ($errors > 0) {
            $advice[] = $this->line('label.health_check_advice_w3c_html_errors', ['%count%' => $errors], $reportUrl, $this->messageItems($details['errors'] ?? []));
        }
        if ($warnings > 0) {
            $advice[] = $this->line('label.health_check_advice_w3c_html_warnings', ['%count%' => $warnings], $reportUrl, $this->messageItems($details['warnings'] ?? []));
        }

        return $advice;
    }

    private function w3cCssAdvice(HealthCheckResult $result): array
    {
        $details = $result->getDetails() ?? [];
        $errors = \count($details['errors'] ?? []);
        $warnings = \count($details['warnings'] ?? []);
        $reportUrl = 'https://jigsaw.w3.org/css-validator/validator?uri=' . rawurlencode($result->getUrl()) . '&profile=css3svg';

        $advice = [];
        if ($errors > 0) {
            $advice[] = $this->line('label.health_check_advice_w3c_css_errors', ['%count%' => $errors], $reportUrl, $this->messageItems($details['errors'] ?? []));
        }
        if ($warnings > 0) {
            $advice[] = $this->line('label.health_check_advice_w3c_css_warnings', ['%count%' => $warnings], $reportUrl, $this->messageItems($details['warnings'] ?? []));
        }

        return $advice;
    }

    // Lists the validator messages of this run, since the live "full report" may disagree; no editUrl as they target rendered lines
    private function messageItems(mixed $messages): array
    {
        return array_map(
            static fn (string $message): array => ['text' => $message, 'url' => null, 'label' => null],
            array_values(array_filter(\is_array($messages) ? $messages : [], \is_string(...))),
        );
    }

    // Local check with no external report; each image or link is listed with a link to its block
    private function contentQualityAdvice(HealthCheckResult $result): array
    {
        $details = $result->getDetails() ?? [];

        return array_merge(
            $this->redirectAdvice($details),
            $this->titleAdvice($details),
            $this->descriptionAdvice($details, $result->getEditUrl()),
            $this->headingAdvice($details),
            $this->socialTagsAdvice($details),
            $this->offendersAdvice($details),
        );
    }

    // First of the lines, like the summary's own clause: everything below it was measured on the url the redirect landed on, not on the one declared
    private function redirectAdvice(array $details): array
    {
        $redirect = $details['redirect'] ?? null;

        return null === $redirect ? [] : [$this->line('label.health_check_advice_redirects', ['%url%' => $redirect['finalUrl'] ?? ''], null)];
    }

    // The thresholds themselves come from ContentQualityAnalyzer, which already applied them - repeating them here is only to tell the user what to aim for
    private function titleAdvice(array $details): array
    {
        $issue = $details['titleIssue'] ?? null;
        if ('missing' === $issue) {
            return [$this->line('label.health_check_advice_no_title', [], null)];
        }
        if (!\in_array($issue, ['short', 'long'], true)) {
            return [];
        }

        return [$this->line('label.health_check_advice_title_length', [
            '%length%' => $details['titleLength'] ?? 0,
            '%min%' => ContentQualityAnalyzer::TITLE_MIN_LENGTH,
            '%max%' => ContentQualityAnalyzer::TITLE_MAX_LENGTH,
        ], null)];
    }

    // Missing description says "add one"; links into the form field, or unlinked when no Page is behind the url
    private function descriptionAdvice(array $details, ?string $editUrl): array
    {
        $field = ['%field%' => $this->translator->trans(ContentQualityAnalyzer::DESCRIPTION_FIELD_LABEL, [], 'config')];
        $url = $this->fieldFocusUrl($editUrl, self::DESCRIPTION_FIELD_NAME);

        if (false === ($details['hasDescription'] ?? true)) {
            return [$this->line('label.health_check_advice_no_description', $field, $url)];
        }
        if (!\in_array($details['descriptionIssue'] ?? null, ['short', 'long'], true)) {
            return [];
        }

        return [$this->line('label.health_check_advice_description_length', $field + [
            '%length%' => $details['descriptionLength'] ?? 0,
            '%min%' => ContentQualityAnalyzer::DESCRIPTION_MIN_LENGTH,
            '%max%' => ContentQualityAnalyzer::DESCRIPTION_MAX_LENGTH,
        ], $url)];
    }

    // Adds the "focusField" param read by field-focus.js to open the field's tab, scroll and focus it
    private function fieldFocusUrl(?string $editUrl, string $field): ?string
    {
        if (null === $editUrl) {
            return null;
        }

        return $editUrl . (str_contains($editUrl, '?') ? '&' : '?') . 'focusField=' . rawurlencode($field);
    }

    // "hasH1" is read as a fallback for the rows persisted before the check counted them, whose details hold that key alone - they get the same advice until the next run replaces them
    private function headingAdvice(array $details): array
    {
        $count = $details['h1Count'] ?? (($details['hasH1'] ?? true) ? 1 : 0);

        return match (true) {
            0 === $count => [$this->line('label.health_check_advice_no_h1', [], null)],
            $count > 1 => [$this->line('label.health_check_advice_several_h1', [], null)],
            default => [],
        };
    }

    // Listed by name rather than counted - "og:description, og:image" is the whole fix, there's nothing to expand into a collapsed list here
    private function socialTagsAdvice(array $details): array
    {
        $tags = array_filter((array) ($details['missingSocialTags'] ?? []), \is_string(...));

        return $tags ? [$this->line('label.health_check_advice_social_tags', ['%tags%' => implode(', ', $tags)], null)] : [];
    }

    // Details with offender lists shown as expandable lines; broken external links say "check" as the page may return
    private function offendersAdvice(array $details): array
    {
        $offenders = [
            'imagesWithoutAlt' => ['label.health_check_advice_images_without_alt', static fn (array $image): string => $image['src'] ?? ''],
            'brokenLinks' => ['label.health_check_advice_broken_links', $this->linkText(...)],
            'brokenExternalLinks' => ['label.health_check_advice_broken_external_links', $this->linkText(...)],
        ];

        $advice = [];
        foreach ($offenders as $key => [$translationId, $text]) {
            // Only ever a list here, but a result persisted before these details became lists of their own still holds a plain count - normalized away rather than crashing the whole panel until the next run
            $items = $this->itemList($details[$key] ?? []);
            if ($items) {
                $advice[] = $this->line($translationId, ['%count%' => \count($items)], null, array_map(
                    fn (array $item): array => $this->item($text($item), $item),
                    $items,
                ));
            }
        }

        return $advice;
    }

    // What the visitor actually clicks on, ahead of the url - an image-only link (or one whose text couldn't be read) falls back to the url alone
    private function linkText(array $link): string
    {
        $url = $link['url'] ?? '';

        return ($link['text'] ?? null) ? $link['text'] . ' - ' . $url : $url;
    }

    // Anything that isn't a list of detail arrays (an older result's plain count, a null) yields no items rather than a broken list
    private function itemList(mixed $details): array
    {
        return \is_array($details) ? array_values(array_filter($details, \is_array(...))) : [];
    }

    // The block's own label as the link text, so the user knows where they'll land - a block-less image/link (one coming from the theme, the menu, a template) has no link at all, only its own text
    private function item(string $text, array $details): array
    {
        return [
            'text' => $text,
            'url' => $details['editUrl'] ?? null,
            'label' => ($details['block'] ?? null) ? $this->translator->trans('label.health_check_advice_edit_block', ['%block%' => $details['block']], 'site') : null,
        ];
    }

    // No external validator for this one either - the certificate itself has no public report page to link to
    private function sslCertificateAdvice(HealthCheckResult $result): array
    {
        $daysLeft = $result->getDetails()['daysLeft'] ?? null;
        if (null === $daysLeft || $daysLeft > 30) {
            return [];
        }

        return [$this->line('label.health_check_advice_ssl_certificate', [], null)];
    }

    // Each of these is a server/routing fix rather than a content one, so the advice points at what to change, not at a block to edit
    private function deploymentAdvice(HealthCheckResult $result): array
    {
        return match ($result->getDetails()['issue'] ?? null) {
            'https-redirect' => [$this->line('label.health_check_advice_https_redirect', [], null)],
            'insecure-redirect' => [$this->line('label.health_check_advice_https_redirect_insecure', [], null)],
            'not-404' => [$this->line('label.health_check_advice_not_found_status', ['%status%' => $result->getDetails()['statusCode'] ?? ''], null)],
            'default-404' => [$this->line('label.health_check_advice_not_found_default_page', [], null)],
            default => [],
        };
    }

    private function mixedContentAdvice(HealthCheckResult $result): array
    {
        $insecure = $result->getDetails()['insecureResources'] ?? [];
        if (!$insecure) {
            return [];
        }

        return [$this->line('label.health_check_advice_mixed_content', ['%count%' => \count($insecure)], null)];
    }
}

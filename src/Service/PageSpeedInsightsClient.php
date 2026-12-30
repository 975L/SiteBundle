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
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\HttpExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

// Wrapper for PageSpeed Insights v5 (4 scores plus console errors), avoiding Node, run only by the health check command
class PageSpeedInsightsClient
{
    private const string ENDPOINT = 'https://www.googleapis.com/pagespeedonline/v5/runPagespeed';
    private const array CATEGORIES = ['performance', 'accessibility', 'best-practices', 'seo'];

    // Truncates Google's long error body, keeping the first words which name the cause
    private const int MAX_REASON_LENGTH = 200;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly ConfigServiceInterface $configService,
    ) {
    }

    // Non-blocking request for concurrency, but never across one site's pages as PSI loads them; prefer analyze()
    public function request(string $url): ResponseInterface
    {
        try {
            return $this->httpClient->request('GET', self::buildUrl($url, $this->configService->get('healthcheck-pagespeed-api-key')), ['timeout' => 60]);
        } catch (\Throwable $e) {
            throw self::withoutUrl($e);
        }
    }

    // Blocks until the given in-flight response completes and parses it - same return shape/exceptions as analyze()
    public function read(ResponseInterface $response): array
    {
        $data = $this->getData($response, (bool) $this->configService->get('healthcheck-pagespeed-api-key'));
        $crawlable = $data['lighthouseResult']['audits']['is-crawlable']['score'] ?? null;

        return [
            'scores' => self::parseScores($data),
            'consoleErrors' => self::parseConsoleErrors($data),
            // Lighthouse's own "is-crawlable" audit failing: the page asks not to be indexed, which costs its SEO gauge most of its points
            'noindex' => null !== $crawlable && 0.0 === (float) $crawlable,
            'pageStatus' => self::parsePageStatus($data),
            'raw' => $data['lighthouseResult']['categories'] ?? [],
        ];
    }

    // Convenience for a single-URL analysis - returns ['scores' => ['performance' => int, ...], 'consoleErrors' => string[], 'raw' => array] or throws on a network/API error
    public function analyze(string $url): array
    {
        return $this->read($this->request($url));
    }

    // Built by hand: Google rejects the "category[]=" shape HttpClient's 'query' option produces
    private static function buildUrl(string $url, mixed $apiKey): string
    {
        $query = http_build_query(['url' => $url, 'strategy' => 'mobile'] + ($apiKey ? ['key' => $apiKey] : []));
        foreach (self::CATEGORIES as $category) {
            $query .= '&category=' . $category;
        }

        return self::ENDPOINT . '?' . $query;
    }

    private function getData(ResponseInterface $response, bool $hasApiKey): array
    {
        try {
            return $response->toArray();
        } catch (ClientExceptionInterface $e) {
            // Without a key, PSI's anonymous quota is shared across every unauthenticated caller worldwide and is exhausted almost instantly - a 429 here almost always means exactly that, not a per-site rate limit
            if (429 === $e->getResponse()->getStatusCode() && !$hasApiKey) {
                throw new \RuntimeException('PageSpeed Insights rate limit reached (HTTP 429) - no API key configured, set "healthcheck-pagespeed-api-key" to get a much higher quota');
            }

            throw self::withoutUrl($e);
        } catch (\Throwable $e) {
            throw self::withoutUrl($e);
        }
    }

    // Exception message is rebuilt and not chained since HttpClient quotes the url with the API key, which would leak into rows and logs
    private static function withoutUrl(\Throwable $e): \RuntimeException
    {
        if (!$e instanceof HttpExceptionInterface) {
            return new \RuntimeException('PageSpeed Insights could not be reached');
        }

        $reason = self::reason($e->getResponse());

        return new \RuntimeException(sprintf('PageSpeed Insights returned HTTP %d%s', $e->getResponse()->getStatusCode(), null !== $reason ? ' : ' . $reason : ''));
    }

    // Reads Google's error body to tell load failure, no first paint or quota apart, else the status code alone
    private static function reason(ResponseInterface $response): ?string
    {
        try {
            $message = $response->toArray(false)['error']['message'] ?? null;
        } catch (\Throwable) {
            return null;
        }

        if (!\is_string($message) || '' === trim($message)) {
            return null;
        }

        // Belt and braces: the key is not in what Google answers, and it is not going in a row summary if that ever changes
        return mb_substr(trim((string) preg_replace('/key=[^&\s]+/', 'key=***', $message)), 0, self::MAX_REASON_LENGTH);
    }

    private static function parseScores(array $data): array
    {
        $scores = [];
        foreach (self::CATEGORIES as $category) {
            $score = $data['lighthouseResult']['categories'][$category]['score'] ?? null;
            $scores[$category] = null !== $score ? (int) round($score * 100) : null;
        }

        return $scores;
    }

    // HTTP status from Lighthouse's run warning, so an error page is not scored as the page; null if loaded
    private static function parsePageStatus(array $data): ?int
    {
        foreach ($data['lighthouseResult']['runWarnings'] ?? [] as $warning) {
            if (\is_string($warning) && preg_match('/\(Status code: (\d{3})\)/', $warning, $matches)) {
                return (int) $matches[1];
            }
        }

        return null;
    }

    private static function parseConsoleErrors(array $data): array
    {
        $consoleErrors = [];
        foreach ($data['lighthouseResult']['audits']['errors-in-console']['details']['items'] ?? [] as $item) {
            $consoleErrors[] = $item['description'] ?? ($item['source'] ?? 'Unknown console error');
        }

        return $consoleErrors;
    }
}

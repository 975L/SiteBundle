<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

// Requests behind c975l:site:smoke-test, reading status codes only, batched concurrently (~1.5s vs ~10.7s for 53 urls)
class SmokeTestClient
{
    // Regex for .css/.js href/src, as hashed AssetMapper names can only be read from rendered HTML, checking asset build and warmup
    private const string ASSET_PATTERN = '/\b(?:href|src)\s*=\s*["\']([^"\']+\.(?:css|js)(?:\?[^"\']*)?)["\']/i';

    // Concurrency limit, since 130 at once exhausted hosting PHP workers and Apache returned 503 as maintenance.html
    private const int CONCURRENCY = 10;

    private const int TIMEOUT = 30;

    // Contains c975LHealthCheck so isProbe() exempts it from rate limiting, plus "smoke-test" for logs; repeated until core-bundle ships it
    private const string USER_AGENT = 'Mozilla/5.0 (compatible; c975LHealthCheck/1.0; smoke-test; +https://github.com/975L/ConfigBundle)';

    // A deployment purges var/cache/prod, so the very first request rebuilds it and can legitimately be slow - a plain timeout here would report a healthy site as broken
    private const int FIRST_BYTE_TIMEOUT = 60;

    // Statuses a healthy site can give once (0 = no answer), unlike 500 or 404 which come from the app and are reported at once
    private const array TRANSIENT_STATUSES = [0, 502, 503, 504];

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly int $retryDelay = 2,
    ) {
    }

    // [url => status code] in order, 0 meaning no answer; transient statuses get one retry after $retryDelay seconds
    public function check(array $urls): array
    {
        $statuses = $this->checkInBatches($urls);

        $transient = array_keys(array_filter($statuses, static fn (int $status): bool => \in_array($status, self::TRANSIENT_STATUSES, true)));
        if (!$transient) {
            return $statuses;
        }

        sleep($this->retryDelay);

        return array_replace($statuses, $this->checkInBatches($transient));
    }

    // Splits the urls into batches of CONCURRENCY, so a whole run never exhausts the hosting's PHP workers
    private function checkInBatches(array $urls): array
    {
        $statuses = [];
        foreach (array_chunk($urls, self::CONCURRENCY) as $batch) {
            $statuses += $this->checkBatch($batch);
        }

        return $statuses;
    }

    // Fires every url of the batch before reading any status, so the transport multiplexes them
    private function checkBatch(array $urls): array
    {
        $responses = [];
        foreach ($urls as $url) {
            try {
                $responses[$url] = $this->httpClient->request('GET', $url, [
                    'headers' => ['User-Agent' => self::USER_AGENT],
                    'timeout' => self::FIRST_BYTE_TIMEOUT,
                    // Nothing here reads the body, so there's no reason to hold each asset in memory - a site's whole js bundle would otherwise be buffered just to learn it answered 200
                    'buffer' => false,
                ]);
            } catch (\Throwable) {
                $responses[$url] = null;
            }
        }

        $statuses = [];
        foreach ($responses as $url => $response) {
            if (null === $response) {
                $statuses[$url] = 0;
                continue;
            }

            try {
                $statuses[$url] = $response->getStatusCode();
            } catch (\Throwable) {
                $statuses[$url] = 0;
            }
        }

        return $statuses;
    }

    // Distinct absolute css/js asset urls of a page, empty if unfetchable since check() reports that
    public function findAssets(string $url, string $baseUrl): array
    {
        if (!preg_match_all(self::ASSET_PATTERN, $this->fetchHtml($url), $matches)) {
            return [];
        }

        $assets = [];
        foreach ($matches[1] as $asset) {
            $assets[] = str_starts_with($asset, 'http')
                ? $asset
                : rtrim($baseUrl, '/') . '/' . ltrim($asset, '/');
        }

        return array_values(array_unique($assets));
    }

    // The page's markup, empty if it can't be fetched. A transient status gets the same second and last try as check(), a home page reset once otherwise failing the run on "no asset found"
    private function fetchHtml(string $url, bool $retry = true): string
    {
        $status = 0;
        try {
            $response = $this->httpClient->request('GET', $url, [
                'headers' => ['User-Agent' => self::USER_AGENT],
                'timeout' => self::TIMEOUT,
            ]);
            $status = $response->getStatusCode();

            return $response->getContent();
        } catch (\Throwable) {
            if (!$retry || !\in_array($status, self::TRANSIENT_STATUSES, true)) {
                return '';
            }
        }

        sleep($this->retryDelay);

        return $this->fetchHtml($url, false);
    }
}

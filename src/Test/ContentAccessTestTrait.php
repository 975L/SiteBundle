<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Test;

use c975L\ConfigBundle\Entity\Redirect;
use c975L\ConfigBundle\Repository\RedirectRepository;
use c975L\ConfigBundle\Service\SiteLocales;
use c975L\SiteBundle\Entity\Page;
use c975L\SiteBundle\Repository\PageRepository;
use c975L\SiteBundle\Service\PageTranslator;
use c975L\UiBundle\Service\ContentTranslator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

// Page and redirect checks for each site's ContentAccessTest, in src/ since sites cannot autoload bundle tests
trait ContentAccessTestTrait
{
    private KernelBrowser $client;

    public function setUp(): void
    {
        $this->client = $this->createAuthenticatedClient();
    }

    // Checks published pages answer on their canonical url, real ones plus a fabricated one so the path always runs
    public function testAllPublishedPagesAreAccessible(): void
    {
        $this->persistTemporaryPublishedPage();

        $failures = [];
        foreach (static::getContainer()->get(PageRepository::class)->findAllOrdered() as $page) {
            $url = '/pages/' . $page->getSlug();
            $this->client->request('GET', $url);
            $status = $this->client->getResponse()->getStatusCode();
            $expectedStatus = 'home' === $page->getSlug() ? 301 : 200;
            if ($status !== $expectedStatus) {
                $failures[] = sprintf('%s -> %d (attendu %d)', $url, $status, $expectedStatus);
            }
        }

        $this->assertEmpty($failures, implode("\n", $failures));
    }

    // Checks trailing slash redirects to the canonical url, on a fabricated page ('home' excluded)
    public function testTrailingSlashRedirectsToCanonicalUrl(): void
    {
        $url = '/pages/' . $this->persistTemporaryPublishedPage()->getSlug();
        $this->client->request('GET', $url . '/');
        $response = $this->client->getResponse();

        $this->assertSame(301, $response->getStatusCode());
        $this->assertSame($url, $response->headers->get('Location'));
    }

    // Checks browser language redirects only where the page exists in it, on a fabricated page and the first translated language
    public function testBrowserLanguageRedirectsToItsLocalizedUrl(): void
    {
        $siteLocales = static::getContainer()->get(SiteLocales::class);
        if (!$siteLocales->isMultilingual()) {
            $this->assertBrowserLanguageIsIgnored($siteLocales->getDefaultLocale());

            return;
        }

        $locale = $siteLocales->translatable()[0];
        $page = $this->persistTemporaryPublishedPage();
        $url = '/pages/' . $page->getSlug();

        // A language the site declares but the page is not written in serves the page itself, rather than sending the visitor to a url that would answer in the writing language
        $this->client->request('GET', $url, [], [], ['HTTP_ACCEPT_LANGUAGE' => $locale]);
        $this->assertSame(200, $this->client->getResponse()->getStatusCode());

        // The title written in that language is what opens it (DAMA rolls it back after the test)
        static::getContainer()->get(ContentTranslator::class)->store(PageTranslator::OWNER, $page->getId(), $locale, ['title' => 'Translated title']);

        $this->client->request('GET', $url, [], [], ['HTTP_ACCEPT_LANGUAGE' => $locale]);
        $response = $this->client->getResponse();
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('/' . $locale . $url, $response->headers->get('Location'));

        // The localized url carries its own "_locale", so it serves the page instead of redirecting again
        $this->client->request('GET', '/' . $locale . $url, [], [], ['HTTP_ACCEPT_LANGUAGE' => $locale]);
        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
    }

    // Checks stored redirects plus fabricated temporary and "gone" ones, rolled back by DAMA
    public function testAllRedirectsPointToTheirTarget(): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $temporaryRedirect = new Redirect()
            ->setFromPath('/temporary-redirect-test')
            ->setToUrl('/')
            ->setPermanent(false)
        ;
        $entityManager->persist($temporaryRedirect);
        $goneRedirect = new Redirect()
            ->setFromPath('/temporary-gone-test')
            ->setGone(true)
        ;
        $entityManager->persist($goneRedirect);
        $entityManager->flush();

        $redirects = static::getContainer()->get(RedirectRepository::class)->findAll();
        $failures = [];
        foreach ($redirects as $redirect) {
            $this->client->request('GET', $redirect->getFromPath());
            $response = $this->client->getResponse();

            // A "gone" row has no target at all: the subscriber throws a GoneHttpException instead of redirecting (see RedirectSubscriber::onKernelRequest())
            if ($redirect->isGone()) {
                if (410 !== $response->getStatusCode()) {
                    $failures[] = sprintf('%s -> %d (attendu 410)', $redirect->getFromPath(), $response->getStatusCode());
                }

                continue;
            }

            $expectedStatus = $redirect->isPermanent() ? 301 : 302;
            if ($response->getStatusCode() !== $expectedStatus || $response->headers->get('Location') !== $redirect->getToUrl()) {
                $failures[] = sprintf(
                    '%s -> %d %s (attendu %d %s)',
                    $redirect->getFromPath(),
                    $response->getStatusCode(),
                    $response->headers->get('Location'),
                    $expectedStatus,
                    $redirect->getToUrl()
                );
            }
        }

        $this->assertEmpty($failures, implode("\n", $failures));
    }

    // Checks deleted pages return 410 (real plus fabricated), skipping redirected urls and 'home'
    public function testDeletedPagesReturn410(): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $temporaryPage = new Page()
            ->setTitle('Temporary deleted page')
            ->setSlug('temporary-deleted-page-test')
            ->setCreation(new \DateTimeImmutable())
            ->setModification(new \DateTimeImmutable())
            ->setIsPublished(true)
            ->setIsDeleted(true)
        ;
        $entityManager->persist($temporaryPage);
        $entityManager->flush();

        $deletedPages = $entityManager->getRepository(Page::class)->findBy(['isDeleted' => true]);
        $redirects = static::getContainer()->get(RedirectRepository::class)->findAll();
        $failures = [];
        foreach ($deletedPages as $page) {
            $url = '/pages/' . $page->getSlug();
            if ('home' === $page->getSlug() || $this->isCoveredByRedirect($url, $redirects)) {
                continue;
            }

            $this->client->request('GET', $url);
            $status = $this->client->getResponse()->getStatusCode();
            if (410 !== $status) {
                $failures[] = sprintf('%s -> %d (attendu 410)', $url, $status);
            }
        }

        $this->assertEmpty($failures, implode("\n", $failures));
    }

    // Checks drafts return 404 (real plus fabricated), skipping redirected urls and 'home'
    public function testUnpublishedPagesReturn404(): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $temporaryPage = new Page()
            ->setTitle('Temporary draft page')
            ->setSlug('temporary-draft-page-test')
            ->setCreation(new \DateTimeImmutable())
            ->setModification(new \DateTimeImmutable())
            ->setIsPublished(false)
            ->setIsDeleted(false)
        ;
        $entityManager->persist($temporaryPage);
        $entityManager->flush();

        $drafts = $entityManager->getRepository(Page::class)->findBy(['isPublished' => false, 'isDeleted' => false]);
        $redirects = static::getContainer()->get(RedirectRepository::class)->findAll();
        $failures = [];
        foreach ($drafts as $page) {
            $url = '/pages/' . $page->getSlug();
            if ('home' === $page->getSlug() || $this->isCoveredByRedirect($url, $redirects)) {
                continue;
            }

            $this->client->request('GET', $url);
            $status = $this->client->getResponse()->getStatusCode();
            if (404 !== $status) {
                $failures[] = sprintf('%s -> %d (attendu 404)', $url, $status);
            }
        }

        $this->assertEmpty($failures, implode("\n", $failures));
    }

    // A single-language site serves the page whatever the browser asks, with no localised route
    private function assertBrowserLanguageIsIgnored(string $defaultLocale): void
    {
        $locale = 'en' === $defaultLocale ? 'fr' : 'en';
        $url = '/pages/' . $this->persistTemporaryPublishedPage()->getSlug();

        $this->client->request('GET', $url, [], [], ['HTTP_ACCEPT_LANGUAGE' => $locale]);
        $this->assertSame(200, $this->client->getResponse()->getStatusCode());

        // A redirect row covering the localized url (a "/en/*" gone one left by a former multilingual version) answers before the router, see isCoveredByRedirect()
        $localizedUrl = '/' . $locale . $url;
        if ($this->isCoveredByRedirect($localizedUrl, static::getContainer()->get(RedirectRepository::class)->findAll())) {
            return;
        }

        $this->client->request('GET', $localizedUrl, [], [], ['HTTP_ACCEPT_LANGUAGE' => $locale]);
        $this->assertSame(404, $this->client->getResponse()->getStatusCode());
    }

    // Persists a published page no site holds, so the published code paths are exercised even on a site publishing none (DAMA rolls it back after the test)
    private function persistTemporaryPublishedPage(): Page
    {
        $page = new Page()
            ->setTitle('Temporary published page')
            ->setSlug('temporary-published-page-test')
            ->setCreation(new \DateTimeImmutable())
            ->setModification(new \DateTimeImmutable())
            ->setIsPublished(true)
            ->setIsDeleted(false)
        ;
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($page);
        $entityManager->flush();

        return $page;
    }

    // Whether a redirect (exact or "*" prefix) answers the url, as RedirectSubscriber runs before the router (priority 33)
    /** @param Redirect[] $redirects */
    private function isCoveredByRedirect(string $url, array $redirects): bool
    {
        foreach ($redirects as $redirect) {
            $fromPath = (string) $redirect->getFromPath();
            if ($fromPath === $url) {
                return true;
            }

            if (str_ends_with($fromPath, '*') && str_starts_with($url, rtrim($fromPath, '*'))) {
                return true;
            }
        }

        return false;
    }
}

<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Command;

use c975L\ConfigBundle\Management\SitemapProviderInterface;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\SiteBundle\Repository\PageRepository;
use c975L\SiteBundle\Service\PagePublicUrlResolver;
use c975L\SiteBundle\Service\SmokeTestClient;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

// Smoke test of published pages, a slice of sitemap urls and home assets, exiting non-zero on first failure to fail deployments
/**
 * @author Laurent Marquet <laurent.marquet@laposte.net>
 * @copyright 2026 975L <contact@975l.com>
 */
#[AsCommand(
    name: 'c975l:site:smoke-test',
    description: 'Checks that every published page, a slice of the titled sitemap urls and the css/js assets answer 200 - meant to run right after a deployment'
)]
class SmokeTestCommand extends Command
{
    // Sitemap urls checked per run, as checking all hourly made the hosting proxy answer 429 to every site sharing it
    private const int SITEMAP_SLICE_SIZE = 100;

    // The proxy's refusal to the host's own address after too many requests, before Apache, so it says nothing about this site
    private const int THROTTLED = 429;

    // Seconds after which a var/maintenance flag is left over by a deployment killed before its trap ran, a whole site answering 503 then being reported rather than skipped
    private const int DEPLOYMENT_FLAG_MAX_AGE = 1800;

    public function __construct(
        private readonly PageRepository $pageRepository,
        private readonly PagePublicUrlResolver $pagePublicUrlResolver,
        private readonly SmokeTestClient $smokeTestClient,
        private readonly ConfigServiceInterface $configService,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
        /** @var iterable<SitemapProviderInterface> */
        #[AutowireIterator('c975l.sitemap_provider')]
        private readonly iterable $sitemapProviders = [],
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('pages-only', null, InputOption::VALUE_NONE, 'Only checks the pages, skipping their css/js assets');
        $this->addOption('slice', null, InputOption::VALUE_REQUIRED, 'Which slice of the sitemap urls to check, defaults to the one the current hour points at');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $siteUrl = (string) $this->configService->get('site-url');
        if ('' === $siteUrl) {
            $io->error('La configuration "site-url" n\'est pas définie, impossible de savoir quelles urls tester.');

            return Command::FAILURE;
        }

        // Sites in maintenance (503, or var/maintenance flag during deployment) are skipped, being a deliberate state
        if (true === $this->configService->get('site-maintenance') || $this->isBeingDeployed()) {
            $io->warning('Le site est en mode maintenance, smoke test ignoré (les pages publiques répondent 503 par construction).');

            return Command::SUCCESS;
        }

        // The very same set of pages the health check and the sitemap use (published, not deleted), so a site has one single notion of "page that must answer 200" rather than three lists drifting apart
        $pageUrls = [];
        foreach ($this->pageRepository->findAllOrdered() as $page) {
            // A page kept for members answers the login form to this anonymous run, which is what it should do
            if ($page->isMembersOnly()) {
                continue;
            }
            $url = $this->pagePublicUrlResolver->resolve($page);
            if (null !== $url) {
                $pageUrls[] = $url;
            }
        }

        $pageUrls = array_values(array_unique([...$pageUrls, ...$this->sitemapSlice($input, $io, $pageUrls)]));

        if (!$pageUrls) {
            $io->warning('Aucune page publiée à tester.');

            return Command::SUCCESS;
        }

        $statuses = $this->smokeTestClient->check($pageUrls);

        // Assets are read from the home page only, which already references the shared front-end a deployment can break
        if (!$input->getOption('pages-only')) {
            $assets = $this->smokeTestClient->findAssets($siteUrl, $siteUrl);
            if (!$assets) {
                if ($this->deploymentStarted($io) || $this->throttled($io, $statuses)) {
                    return Command::SUCCESS;
                }

                // Pages listed first, as a home page without assets usually isn't rendering at all and status codes explain why
                $this->listFailures($io, $statuses);
                $io->error('Aucun asset css/js trouvé dans le HTML de la page d\'accueil.');

                return Command::FAILURE;
            }

            $statuses = [...$statuses, ...$this->smokeTestClient->check($assets)];
        }

        return $this->report($io, $output, $statuses);
    }

    // Titled sitemap urls only (not every gallery photo), one SITEMAP_SLICE_SIZE slice per hour so all come round in turn
    private function sitemapSlice(InputInterface $input, SymfonyStyle $io, array $pageUrls): array
    {
        $sitemapUrls = [];
        foreach ($this->sitemapProviders as $provider) {
            foreach ($provider->getUrls() as $url) {
                if (isset($url['title'])) {
                    $sitemapUrls[] = $url['loc'];
                }
            }
        }

        // Pages are checked anyway, so they don't take a place in a slice
        $slices = array_chunk(array_values(array_diff(array_unique($sitemapUrls), $pageUrls)), self::SITEMAP_SLICE_SIZE);
        if (!$slices) {
            return [];
        }

        $slice = (int) ($input->getOption('slice') ?? intdiv(time(), 3600)) % \count($slices);
        if ($io->isVerbose()) {
            $io->writeln(sprintf('Urls du sitemap : tranche %d sur %d', $slice + 1, \count($slices)));
        }

        return $slices[$slice];
    }

    // Only failures are listed by default: a deployment log with 50 "ok" lines in it is a log nobody reads. -v prints every url checked
    private function report(SymfonyStyle $io, OutputInterface $output, array $statuses): int
    {
        $failures = array_filter($statuses, static fn (int $status): bool => 200 !== $status);

        if ($output->isVerbose()) {
            foreach ($statuses as $url => $status) {
                $io->writeln(sprintf('  %s %3d  %s', 200 === $status ? 'ok  ' : 'FAIL', $status, $url));
            }
        }

        if (!$failures) {
            $io->success(sprintf('%d url(s) vérifiée(s), toutes en 200.', \count($statuses)));

            return Command::SUCCESS;
        }

        if ($this->deploymentStarted($io) || $this->throttled($io, $statuses)) {
            return Command::SUCCESS;
        }

        $this->listFailures($io, $statuses);

        $io->error(sprintf('%d url(s) en échec sur %d vérifiée(s).', \count($failures), \count($statuses)));

        return Command::FAILURE;
    }

    // A deployment starting mid-run turns remaining urls into Apache 503s, which is not a broken site
    private function deploymentStarted(SymfonyStyle $io): bool
    {
        if (!$this->isBeingDeployed()) {
            return false;
        }

        $io->warning('Un déploiement a démarré pendant le smoke test, échecs ignorés (les pages publiques répondent 503 par construction).');

        return true;
    }

    // Every failure being a 429 means the front proxy throttled the host, the run saying nothing about the site: warned rather than failed, a single other status still reporting the whole run
    private function throttled(SymfonyStyle $io, array $statuses): bool
    {
        $failures = array_filter($statuses, static fn (int $status): bool => 200 !== $status);
        if (!$failures || array_any($failures, static fn (int $status): bool => self::THROTTLED !== $status)) {
            return false;
        }

        $io->warning(sprintf('%d url(s) refusée(s) en 429 par le proxy de l\'hébergeur, qui limite l\'adresse du serveur : smoke test non concluant.', \count($failures)));

        return true;
    }

    // The flag a deployment drops while vendor/ and the container are rewritten, public/.htaccess answering 503 on every url as long as it exists, ignored once stale
    private function isBeingDeployed(): bool
    {
        $flag = $this->projectDir . '/var/maintenance';
        clearstatcache(true, $flag);

        return is_file($flag) && time() - filemtime($flag) < self::DEPLOYMENT_FLAG_MAX_AGE;
    }

    // Every non-200 url, one per line
    private function listFailures(SymfonyStyle $io, array $statuses): void
    {
        foreach ($statuses as $url => $status) {
            if (200 === $status) {
                continue;
            }

            // 0 is this command's own marker for "no answer at all", not an HTTP status - showing it as such would send someone looking for a status code that doesn't exist
            $io->writeln(sprintf('  <error>FAIL</error> %s  %s', 0 === $status ? 'pas de réponse' : (string) $status, $url));
        }
    }
}

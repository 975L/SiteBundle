<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Command;

use c975L\ConfigBundle\Entity\Config;
use c975L\ConfigBundle\Management\LinkableRouteRegistry;
use c975L\ConfigBundle\Repository\ConfigRepository;
use c975L\ConfigBundle\Service\AdminUserCreator;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\ScaffoldInstaller;
use c975L\ConfigBundle\Service\VaultEncryptor;
use c975L\SiteBundle\Entity\Menu;
use c975L\SiteBundle\Repository\MenuRepository;
use c975L\SiteBundle\Repository\PageRepository;
use c975L\SiteBundle\Service\DefaultPagesImporter;
use c975L\UiBundle\Entity\Block;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Interactive wizard that bootstraps a new c975L site: installs every installed bundle's
 * scaffold (backing up files it would overwrite), loads the default config, creates the
 * admin user, asks for the essential config values, and imports the default pages.
 *
 * Replaces the scaffold-copy loop and the manual config:load-all/pages:import-defaults
 * steps previously run by hand from SymfonyNewProject.sh.
 *
 * @author Laurent Marquet <laurent.marquet@laposte.net>
 * @copyright 2026 975L <contact@975l.com>
 */
#[AsCommand(
    name: 'c975l:site:create',
    description: 'Interactive wizard to bootstrap a new c975L site (scaffold, admin user, config, default pages)'
)]
class SiteCreateCommand extends Command
{
    private const string QUESTIONS_FILE = __DIR__ . '/../../config/site-create-questions.json';
    // Committed to the site's own repo (not gitignored): the guard must survive git clone/deploy, not just protect the machine it was first run on.
    private const string LOCK_FILE = '.c975l-site-created';

    public function __construct(
        private readonly ScaffoldInstaller $scaffoldInstaller,
        private readonly ConfigRepository $configRepository,
        private readonly ConfigServiceInterface $configService,
        private readonly VaultEncryptor $vaultEncryptor,
        private readonly EntityManagerInterface $em,
        private readonly AdminUserCreator $adminUserCreator,
        private readonly DefaultPagesImporter $defaultPagesImporter,
        private readonly PageRepository $pageRepository,
        private readonly MenuRepository $menuRepository,
        private readonly LinkableRouteRegistry $linkableRouteRegistry,
        private readonly TranslatorInterface $translator,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        // Filesystem check, not class_exists(): autoloading App\Entity\User here would freeze the pre-scaffold version in memory for the whole process, and the scaffold's own User.php (installed below) would never be the one used
        if (!is_file($this->projectDir . '/src/Entity/User.php')) {
            $io->error('App\\Entity\\User introuvable. Lance d\'abord "php bin/console make:user", puis relance cette commande.');

            return Command::FAILURE;
        }

        if (is_file($this->projectDir . '/' . self::LOCK_FILE)) {
            $io->error('Ce site a déjà été créé (fichier "' . self::LOCK_FILE . '" présent à la racine). Supprime-le volontairement si tu veux vraiment relancer l\'assistant.');

            return Command::FAILURE;
        }

        $this->banner($io);

        $io->section('1/7 — Installation du scaffold');
        // Forced: a first install has nothing of the site's own to preserve, and whatever was there goes to existingFiles/. Left to the installer's no-force default, every file absent from its manifest would stay in place - starting with the src/Entity/User.php and src/Repository/UserRepository.php "make:user", required above, has just written - and the wizard would go on to create the admin account against the bare skeleton User
        $scaffold = $this->scaffoldInstaller->install(force: true);
        $io->text(sprintf(
            '  ✓ %d fichier(s) copié(s), %d sauvegardé(s) dans existingFiles/, %d déjà à jour',
            $scaffold['copied'],
            $scaffold['backedUp'],
            $scaffold['skipped']
        ));
        $themeImportReminder = $this->scaffoldInstaller->themeImportReminder();
        if (null !== $themeImportReminder) {
            $io->note($themeImportReminder);
        }
        $this->ensureUserProvider($io);
        $this->ensureFormLogin($io);
        $this->ensureUserChecker($io);
        $this->ensureLoginThrottling($io);
        $this->ensureLoginEntryPoint($io);
        $this->ensureRememberMe($io);
        $this->ensureManagementAccessControl($io);

        $io->section('2/7 — Configuration par défaut');
        $this->getApplication()?->find('c975l:config:load-all')->run(new ArrayInput([]), $output);

        $vaultEncryptor = $this->ensureVaultKey($io);
        if (!$this->ensureConfigDecryptable($io, $vaultEncryptor)) {
            return Command::FAILURE;
        }

        $io->section('3/7 — Compte administrateur');
        [$email] = $this->createAdminUser($io);

        $io->section('4/7 — Valeurs de configuration');
        $this->collectConfigValues($io, $vaultEncryptor);
        $this->configService->invalidateCache();
        $io->text('  ✓ Cache des configs invalidé');

        $io->section('5/7 — Pages par défaut');
        $this->importPages($io);
        // Same pattern as "c975l:config:load-all" above - lets a new site start with UiBundle's FormFieldTemplate catalog (email, phone, cgu...) already filled in, instead of every field being composed by hand the first time
        $this->getApplication()?->find('c975l:ui:form-field-template:import-defaults')->run(new ArrayInput([]), $output);

        $io->section('6/7 — Menu du footer');
        $this->buildFooterMenu($io);

        $io->section('7/7 — Terminé');
        $this->lockSite();
        $this->printSummary($io, $email);

        return Command::SUCCESS;
    }

    private function banner(SymfonyStyle $io): void
    {
        $io->newLine();
        $io->block(['', '  c975L — Création interactive du site  ', ''], null, 'fg=white;bg=blue;options=bold', '  ', true);
    }

    // Regenerates C975L_VAULT_KEY into .env.local if missing. The VaultEncryptor injected by the container already froze the (empty) env value at boot, so a freshly-built instance is needed to actually use the new key within this same run.
    private function ensureVaultKey(SymfonyStyle $io): VaultEncryptor
    {
        if ($this->vaultEncryptor->isKeyDefined()) {
            return $this->vaultEncryptor;
        }

        $key = bin2hex(random_bytes(32));
        $envLocal = $this->projectDir . '/.env.local';
        $content = is_file($envLocal) ? file_get_contents($envLocal) : '';
        file_put_contents($envLocal, rtrim($content) . "\nC975L_VAULT_KEY={$key}\n");

        $io->text('  ✓ C975L_VAULT_KEY générée et ajoutée à .env.local');

        return new VaultEncryptor($key);
    }

    // Stops on config left over from an earlier run of the wizard, encrypted with a C975L_VAULT_KEY that no longer exists (a fresh key was generated above, or the database was reused with another site's .env.local). Step 4/7 reads every config through ConfigService, which decrypts the whole sensitive set at once: a single unreadable value aborts the wizard on a bare "Decryption failed" thrown from inside the vault, with nothing pointing at the database. Mirrors ConfigService::loadAll()'s own condition, so it catches exactly what would make it fail
    private function ensureConfigDecryptable(SymfonyStyle $io, VaultEncryptor $vaultEncryptor): bool
    {
        $unreadable = [];
        foreach ($this->configRepository->findAll() as $config) {
            $value = $config->getValue();
            if (!$config->getIsSensitive() || null === $value || '' === $value || !$vaultEncryptor->isEncrypted($value)) {
                continue;
            }

            try {
                $vaultEncryptor->decrypt($value);
            } catch (\RuntimeException) {
                $unreadable[] = $config->getSlug();
            }
        }

        if ([] === $unreadable) {
            return true;
        }

        $io->error(sprintf(
            "%d valeur(s) de configuration en base sont chiffrées avec une autre C975L_VAULT_KEY que celle en cours :\n%s\n\n"
            . "La base contient de la configuration issue d'un run précédent, dont la clé a été perdue. Remets l'ancienne clé dans .env.local en remplaçant la ligne C975L_VAULT_KEY générée en fin de fichier (Dotenv retient la dernière affectation), ou vide ces valeurs (l'assistant les redemandera) avant de relancer.",
            \count($unreadable),
            implode(', ', $unreadable)
        ));

        return false;
    }

    // Swaps the skeleton's in-memory provider for App\Entity\User, which make:user would have written but a User coming from the scaffold leaves out; any other provider is the site's own and stays
    private function ensureUserProvider(SymfonyStyle $io): void
    {
        $path = $this->projectDir . '/config/packages/security.yaml';
        if (!is_file($path)) {
            return;
        }

        $content = file_get_contents($path);
        $swapped = preg_replace(
            ['/^([ \t]*)users_in_memory:[ \t]*\{[ \t]*memory:[ \t]*null[ \t]*\}[ \t]*$/m', '/^([ \t]*)provider:[ \t]*users_in_memory[ \t]*$/m'],
            ['$1app_user_provider: { entity: { class: App\Entity\User, property: email } }', '$1provider: app_user_provider'],
            $content
        );
        if ($swapped !== $content) {
            file_put_contents($path, $swapped);
            $io->text('  ✓ Fournisseur d\'utilisateurs App\\Entity\\User enregistré dans security.yaml');
        }
    }

    // The sign-in form and the sign-out of the scaffolded SecurityController (app_login, app_logout), without which a fresh skeleton has no way in
    private function ensureFormLogin(SymfonyStyle $io): void
    {
        $this->addToMainFirewall($io, 'form_login', 'form_login: { login_path: app_login, check_path: app_login, enable_csrf: true }', 'form_login enregistré');
        $this->addToMainFirewall($io, 'logout', 'logout: { path: app_logout }', 'logout enregistré');
    }

    // Wires the scaffolded App\Security\UserChecker (refuses login while User::isEnabled is false, see README "Account activation") onto the "main" firewall
    private function ensureUserChecker(SymfonyStyle $io): void
    {
        $this->addToMainFirewall($io, 'user_checker', 'user_checker: App\\Security\\UserChecker', 'user_checker enregistré');
    }

    // Wires Symfony's native login_throttling (rate-limits /login attempts by username+IP, no custom code needed) onto the "main" firewall, requires the symfony/rate-limiter package
    private function ensureLoginThrottling(SymfonyStyle $io): void
    {
        $added = 'login_throttling: { max_attempts: 5, interval: \'15 minutes\' }';
        $this->upgradeLoginThrottling($io, $added);
        $this->addToMainFirewall($io, 'login_throttling', $added, 'login_throttling enregistré (nécessite composer require symfony/rate-limiter)');
    }

    // Replaces the line an earlier run wrote (one-minute window by default), leaving a customised login_throttling untouched
    private function upgradeLoginThrottling(SymfonyStyle $io, string $added): void
    {
        $path = $this->projectDir . '/config/packages/security.yaml';
        $content = is_file($path) ? file_get_contents($path) : '';
        $upgraded = preg_replace('/^(\s*)login_throttling: \{ max_attempts: 5 \}[ \t]*$/m', '${1}' . $added, $content, 1, $count);
        if (0 === $count) {
            return;
        }

        file_put_contents($path, $upgraded);
        $io->text('  ✓ login_throttling passé à 15 minutes sur le firewall "main" dans security.yaml');
    }

    // Wires c975l/config-bundle's LoginEntryPoint onto the "main" firewall, so an anonymous visitor asking for "/en/..." reaches the login form in English
    private function ensureLoginEntryPoint(SymfonyStyle $io): void
    {
        $this->addToMainFirewall($io, 'entry_point', 'entry_point: c975L\\ConfigBundle\\Security\\LoginEntryPoint', 'entry_point enregistré');
    }

    // Wires Symfony's remember_me onto the "main" firewall for thirty days, read from the "Keep me signed in" box of the scaffolded login form
    private function ensureRememberMe(SymfonyStyle $io): void
    {
        $this->addToMainFirewall($io, 'remember_me', 'remember_me: { secret: \'%kernel.secret%\', lifetime: 2592000 }', 'remember_me enregistré');
    }

    // Adds a line under the "main" firewall unless its key is already in the file. Edits the file as plain text rather than through the Yaml component, so existing comments/formatting survive
    private function addToMainFirewall(SymfonyStyle $io, string $key, string $added, string $done): void
    {
        $path = $this->projectDir . '/config/packages/security.yaml';
        $manual = sprintf('ajoute "%s" au firewall "main" toi-même.', $added);
        if (!is_file($path)) {
            $io->text('  ⚠ config/packages/security.yaml introuvable, ' . $manual);

            return;
        }

        $content = file_get_contents($path);
        if (str_contains($content, $key . ':')) {
            return;
        }

        $fileLines = explode("\n", $content);
        foreach ($fileLines as $i => $line) {
            if (!preg_match('/^(\s*)main:\s*$/', $line, $m)) {
                continue;
            }

            // Matches the indentation of "main:"'s existing children, rather than assuming 4 spaces
            $childIndent = preg_match('/^(\s*)\S/', $fileLines[$i + 1] ?? '', $ci) ? $ci[1] : $m[1] . '    ';
            array_splice($fileLines, $i + 1, 0, [$childIndent . $added]);
            file_put_contents($path, implode("\n", $fileLines));
            $io->text('  ✓ ' . $done . ' sur le firewall "main" dans security.yaml');

            return;
        }

        $io->text('  ⚠ Firewall "main" introuvable dans security.yaml, ' . $manual);
    }

    // Declares /management as off-limits to anonymous visitors, which sends them to the login form instead of a bare 403. On the skeleton's "lazy: true" firewall it also makes the token resolve up front, without which c975l/config-bundle's dashboard runs before the firewall has restored it. IS_AUTHENTICATED_FULLY rather than an admin role: which role grants the back-office is site-role-admin, editable from the dashboard, so the controllers check it themselves. Same plain-text edit approach as addToMainFirewall(), for the same reason.
    private function ensureManagementAccessControl(SymfonyStyle $io): void
    {
        $path = $this->projectDir . '/config/packages/security.yaml';
        if (!is_file($path)) {
            $io->text('  ⚠ config/packages/security.yaml introuvable, ajoute "- { path: ^/management, roles: IS_AUTHENTICATED_FULLY }" à "access_control" toi-même.');

            return;
        }

        $content = file_get_contents($path);
        if (preg_match('#path:\s*\^/management#', $content)) {
            return;
        }

        $lines = explode("\n", $content);
        foreach ($lines as $i => $line) {
            if (!preg_match('/^(\s*)access_control:\s*$/', $line, $m)) {
                continue;
            }

            // "access_control:" ships empty in the skeleton (every rule commented out), so the next line is no help: fall back on its own indentation plus one level
            $childIndent = preg_match('/^(\s+)-\s/', $lines[$i + 1] ?? '', $ci) ? $ci[1] : $m[1] . '    ';
            array_splice($lines, $i + 1, 0, [$childIndent . '- { path: ^/management, roles: IS_AUTHENTICATED_FULLY }']);
            file_put_contents($path, implode("\n", $lines));
            $io->text('  ✓ /management protégé par access_control dans security.yaml');

            return;
        }

        $io->text('  ⚠ "access_control" introuvable dans security.yaml, ajoute "- { path: ^/management, roles: IS_AUTHENTICATED_FULLY }" toi-même.');
    }

    // Returns [email, password] (password is intentionally shown in clear text: this account is created outside any email-verification flow, so echoing it avoids losing it)
    private function createAdminUser(SymfonyStyle $io): array
    {
        $email = $io->ask('Email de l\'administrateur', null, function (?string $answer): string {
            if (!$answer || !filter_var($answer, FILTER_VALIDATE_EMAIL)) {
                throw new \RuntimeException('Adresse email invalide.');
            }

            return $answer;
        });

        if ($this->adminUserCreator->exists($email)) {
            $io->warning(sprintf('Un utilisateur avec l\'email "%s" existe déjà, création ignorée.', $email));

            return [$email, '(compte déjà existant)'];
        }

        // No confirmation prompt: the password is typed and echoed in clear text, so a typo is visible right away
        $password = $io->ask('Mot de passe (8 caractères minimum, affiché en clair)', null, function (?string $answer): string {
            if (!$answer || \strlen($answer) < 8) {
                throw new \RuntimeException('Le mot de passe doit contenir au moins 8 caractères.');
            }

            return $answer;
        });

        // Same account ConfigBundle's own c975l:config:user-create produces, roles included - the wizard only adds the questions around it
        $this->adminUserCreator->create($email, $password);

        $io->text('  ✓ Utilisateur admin créé');

        return [$email, $password];
    }

    private function collectConfigValues(SymfonyStyle $io, VaultEncryptor $vaultEncryptor): void
    {
        $slugs = json_decode(file_get_contents(self::QUESTIONS_FILE), true) ?? [];

        foreach ($slugs as $slug) {
            $config = $this->configRepository->findOneBySlug($slug);
            if (null === $config) {
                $io->text(sprintf('  ⚠ %s introuvable (bundle non installé ?), ignoré', $slug));

                continue;
            }

            $value = $this->askConfigValue($io, $config);

            if ($config->getIsSensitive() && '' !== $value && $vaultEncryptor->isKeyDefined()) {
                $value = $vaultEncryptor->encrypt($value);
            }

            $config->setValue($value);
            $config->setModification(new \DateTimeImmutable());
            $this->em->persist($config);
            $this->em->flush();
        }
    }

    private function askConfigValue(SymfonyStyle $io, Config $config): string
    {
        $kind = $config->getKind();
        $currentValue = $this->configService->get($config->getSlug());
        // Safe even if the description isn't a translation key yet (bundle not migrated): Symfony returns the id unchanged when no translation is found for it
        $question = sprintf(
            '%s <fg=gray>(%s) [%s]</>',
            $this->translator->trans($config->getDescription() ?? $config->getLabelTranslationKey(), [], 'site_config'),
            $config->getSlug(),
            $kind
        );

        if (Config::TYPE_BOOL === $kind) {
            return $io->confirm($question, (bool) $currentValue) ? 'true' : 'false';
        }

        $default = match (true) {
            is_array($currentValue) => json_encode($currentValue),
            null === $currentValue => null,
            default => (string) $currentValue,
        };

        return (string) $io->ask($question, $default, fn (?string $answer) => $this->validateKind($kind, $answer));
    }

    private function validateKind(string $kind, ?string $answer): ?string
    {
        if (null === $answer || '' === $answer) {
            return $answer;
        }

        return match ($kind) {
            Config::TYPE_INT => is_numeric($answer) ? $answer : throw new \RuntimeException('Cette valeur doit être un nombre.'),
            Config::TYPE_DATE => false !== \DateTimeImmutable::createFromFormat('Y-m-d', $answer) ? $answer : throw new \RuntimeException('Cette valeur doit être une date au format AAAA-MM-JJ.'),
            Config::TYPE_JSON => null !== json_decode($answer) ? $answer : throw new \RuntimeException('Cette valeur doit être un JSON valide.'),
            default => $answer,
        };
    }

    private function importPages(SymfonyStyle $io): void
    {
        $result = $this->defaultPagesImporter->import(function (array $def) use ($io): array {
            $import = $io->confirm(sprintf('Importer la page "%s" (%s) ?', $def['title'], $def['slug']), true);
            if (!$import) {
                return ['import' => false, 'isPublished' => false];
            }

            return ['import' => true, 'isPublished' => $io->confirm('Publier immédiatement ?', $def['isPublished'])];
        });

        $io->text(sprintf('  ✓ %d page(s) créée(s), %d déjà existante(s) ignorée(s)', $result['created'], $result['skipped']));
    }

    // Offers every bundle-contributed route (see LinkableRouteRegistry, only present if the contributing bundle is installed) plus the legal pages just imported, in the fixed order expected in a footer (legal notice, privacy policy, data security, terms of use, terms of sales, cookies, copyright, photo licence), each as a "menu_link" Block (see MenuLinkType). Re-running the command never creates duplicate entries, since existing targets are skipped.
    private function buildFooterMenu(SymfonyStyle $io): void
    {
        $menu = $this->menuRepository->findOneByLocation(Menu::LOCATION_FOOTER) ?? new Menu()->setLocation(Menu::LOCATION_FOOTER);
        $existingTargets = array_map(
            static fn (Block $block): ?string => $block->getData()['target'] ?? null,
            $menu->getBlocks()->toArray()
        );
        $position = $menu->getBlocks()->count();

        // Answered "no" by default, unlike the legal pages below: a route like the login form or the backoffice dashboard is a shortcut a site chooses to expose, where the legal pages belong in every footer
        foreach (array_keys($this->linkableRouteRegistry->all()) as $routeName) {
            $label = $this->linkableRouteRegistry->pickerLabel($routeName);
            $this->offerFooterLink($io, $menu, 'route:' . $routeName, $existingTargets, $position, sprintf('Ajouter "%s" au menu du footer ?', $label), false);
        }

        foreach ($this->defaultPagesImporter->getLegalPageSlugsByModel() as $slug) {
            $page = $this->pageRepository->findOneBy(['slug' => $slug]);
            if (null === $page) {
                continue;
            }

            $this->offerFooterLink($io, $menu, 'page:' . $page->getId(), $existingTargets, $position, sprintf('Ajouter la page "%s" au menu du footer ?', $page->getTitle()));
        }

        $this->em->persist($menu);
        $this->em->flush();

        $io->text(sprintf('  ✓ %d élément(s) dans le menu du footer', $menu->getBlocks()->count()));
    }

    // Asks about one target and appends it as a "menu_link" Block when accepted - a target the menu already carries is never offered again, which is what keeps re-running the command from creating duplicates
    private function offerFooterLink(SymfonyStyle $io, Menu $menu, string $target, array $existingTargets, int &$position, string $question, bool $default = true): void
    {
        if (\in_array($target, $existingTargets, true) || !$io->confirm($question, $default)) {
            return;
        }

        $menu->addBlock(new Block()->setKind('menu_link')->setData(['target' => $target])->setPosition($position++));
    }

    // Writes the marker checked at the top of execute(): committed to the repo so the guard survives git clone/deploy, not just a re-run on the same machine.
    private function lockSite(): void
    {
        file_put_contents(
            $this->projectDir . '/' . self::LOCK_FILE,
            sprintf("Site créé le %s via c975l:site:create.\nSupprime ce fichier pour autoriser une relance volontaire de la commande.\n", new \DateTimeImmutable()->format('Y-m-d H:i:s'))
        );
    }

    private function printSummary(SymfonyStyle $io, string $email): void
    {
        $managementUrl = 'http://127.0.0.1:8000/management';

        $io->newLine();
        $io->block([
            'Site créé avec succès !',
            '',
            'Lancer le site      : symfony serve',
            'Continuer la config : ' . $managementUrl,
            'Identifiants admin  : ' . $email . ' (mot de passe défini lors de la saisie)',
        ], null, 'fg=black;bg=green;options=bold', '  ', true);
    }
}

<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Service;

use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ConfigBundle\Service\UserFormSeeder;
use c975L\SiteBundle\Entity\Page;
use c975L\SiteBundle\Repository\PageRepository;
use c975L\UiBundle\Contract\EmailTemplateProviderInterface;
use c975L\UiBundle\Contract\FormBlockDependencyProviderInterface;
use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Entity\EmailBlock;
use c975L\UiBundle\Entity\FormField;
use c975L\UiBundle\Service\ContentTranslator;
use c975L\UiBundle\Service\FormSeeder;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Translation\TranslatorInterface;

class DefaultPagesImporter implements EmailTemplateProviderInterface, FormBlockDependencyProviderInterface
{
    // name => [type, label, url] per locale, real words as labels are literal; "url" only on the "cgu" field as a link
    private const array CONTACT_CORE_FIELDS = [
        'fr' => [
            'name' => [FormField::TYPE_TEXT, 'Nom', null],
            'email' => [FormField::TYPE_EMAIL, 'Email', null],
            'subject' => [FormField::TYPE_TEXT, 'Sujet', null],
            'message' => [FormField::TYPE_TEXTAREA, 'Message', null],
        ],
        'en' => [
            'name' => [FormField::TYPE_TEXT, 'Name', null],
            'email' => [FormField::TYPE_EMAIL, 'Email', null],
            'subject' => [FormField::TYPE_TEXT, 'Subject', null],
            'message' => [FormField::TYPE_TEXTAREA, 'Message', null],
        ],
        'es' => [
            'name' => [FormField::TYPE_TEXT, 'Nombre', null],
            'email' => [FormField::TYPE_EMAIL, 'Email', null],
            'subject' => [FormField::TYPE_TEXT, 'Asunto', null],
            'message' => [FormField::TYPE_TEXTAREA, 'Mensaje', null],
        ],
    ];

    // EmailBlock tuples per locale, listing shipped catalogues rather than enabled_locales, which would fall back to French
    private const array EMAIL_LOCALES = ['fr', 'en', 'es'];

    // Contact e-mail blocks, heading from the same key as the subject; fields data block is undeletable
    /** @return array<string, list<array{0: string, 1: ?string, 2: ?string, 3: ?string, 4: ?string, 5: ?string}>> */
    private function contactNotificationBlocks(): array
    {
        $blocks = [];
        foreach (self::EMAIL_LOCALES as $locale) {
            $blocks[$locale] = [
                [EmailBlock::TYPE_HEADING, $this->translator->trans('label.form_new_message', ['%form%' => '{{ form_name }}'], 'ui', $locale), EmailBlock::LEVEL_H2, null, null, null],
                [EmailBlock::TYPE_FIELDS_TABLE, null, null, null, null, null],
            ];
        }

        return $blocks;
    }

    // Declared as well as seeded: the same definition is what c975l:ui:email-templates:ensure brings to a site built before it existed, and what the health check reports missing
    public function getEmailTemplates(): array
    {
        return ['contact_notification' => $this->contactNotificationBlocks()];
    }

    // The pages this run has handed a definition to, created or found in place - what translateSeededPages() says again in the site's other languages once they carry an id
    /** @var list<array{0: Page, 1: array<string, mixed>}> */
    private array $seeded = [];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PageRepository $pageRepository,
        private readonly FormSeeder $formSeeder,
        private readonly UserFormSeeder $userFormSeeder,
        private readonly Security $security,
        #[Autowire(param: 'kernel.default_locale')]
        private readonly string $defaultLocale,
        #[Autowire(param: 'kernel.enabled_locales')]
        private readonly array $enabledLocales,
        private readonly TranslatorInterface $translator,
        private readonly ContentTranslator $contentTranslator,
    ) {
    }

    // $onPage lets a command decide import and isPublished per missing page; returns created, skipped and rewritten summary slugs
    public function import(?callable $onPage = null): array
    {
        $counts = ['created' => 0, 'skipped' => 0, 'backfilled' => 0, 'summarised' => 0, 'formBackfilled' => 0];
        $summarised = [];
        $now = new \DateTimeImmutable();
        // Security only guarantees its own UserInterface, Page relates to the c975L one the application's User entity implements
        $user = $this->security->getUser();
        $user = $user instanceof UserInterface ? $user : null;
        $definitions = $this->getDefinitions();
        $this->seeded = [];

        // One page set only, in the writing language, others in translations, as per-locale sets duplicated rows and crashed on "contact"
        foreach ($definitions[$this->definitionLocale($definitions)] as $def) {
            $counters = $this->importDefinition($def, $now, $user, $onPage);
            foreach ($counters as $counter) {
                ++$counts[$counter];
            }

            if (\in_array('summarised', $counters, true)) {
                $summarised[] = $def['slug'];
            }
        }

        if ($counts['created'] > 0 || $counts['backfilled'] > 0) {
            $this->em->flush();
        }

        $this->translateSeededPages($definitions);

        return ['created' => $counts['created'], 'skipped' => $counts['skipped'], 'summarised' => $summarised];
    }

    // Site language, or the first declared one with a set, so unsupported defaults still get pages
    /** @param array<string, list<array>> $definitions */
    private function definitionLocale(array $definitions): string
    {
        foreach ([$this->defaultLocale, ...$this->enabledLocales] as $locale) {
            if (isset($definitions[$locale])) {
                return $locale;
            }
        }

        return array_key_first($definitions);
    }

    // Fills empty meta/og descriptions of existing pages (legal ones always), matched by slug, returns whether it did
    private function backfillSummary(Page $page, array $def): bool
    {
        if (!isset($def['summary']) || $def['summary'] === $page->getSummarySocialNetwork()) {
            return false;
        }

        // A legal page renders a model rather than anything an admin wrote, so its description is the model's own and is the same on every site: realigned even when filled in
        if (!isset($def['model']) && '' !== trim((string) $page->getSummarySocialNetwork())) {
            return false;
        }

        $page->setSummarySocialNetwork($def['summary']);

        return true;
    }

    // The counters import() must increment for this definition, empty when it contributes nothing @return list<string>
    private function importDefinition(array $def, \DateTimeImmutable $now, ?UserInterface $user, ?callable $onPage): array
    {
        // Skips definitions tied to a bundle that isn't installed (e.g. terms of sales without PaymentBundle)
        if (isset($def['requiresClass']) && !class_exists($def['requiresClass'])) {
            return [];
        }

        $existingPage = $this->pageRepository->findOneBy(['slug' => $def['slug']]);
        if ($existingPage) {
            $counters = ['skipped'];
            $this->seeded[] = [$existingPage, $def];

            // A page created before this bundle seeded descriptions renders none at all - filled in here so re-running the command is all it takes, on this site and on every other one
            if ($this->backfillSummary($existingPage, $def)) {
                $counters[] = 'summarised';
            }

            // The page exists but its Form/EmailTemplate may not, buildPage() never running for it
            $formName = $this->formBlockNameFromPageDef($def);
            if (null !== $formName) {
                $this->ensureFormAndEmailTemplateExist($formName);
                $counters[] = 'formBackfilled';
            }

            // Anything written above needs the flush import() only performs when something actually changed
            if (\count($counters) > 1) {
                $counters[] = 'backfilled';
            }

            return $counters;
        }

        if (null !== $onPage) {
            $decision = $onPage($def);
            if (!$decision['import']) {
                return [];
            }
            $def['isPublished'] = $decision['isPublished'];
        }

        $page = $this->buildPage($def, $now, $user);
        $this->em->persist($page);
        $this->seeded[] = [$page, $def];

        return ['created'];
    }

    // Default page texts for other languages, matched by page role, written only where empty (legal descriptions aside)
    /** @param array<string, list<array<string, mixed>>> $definitions */
    private function translateSeededPages(array $definitions): void
    {
        $seeded = $this->seeded;
        $this->seeded = [];

        foreach ($this->contentTranslator->getTranslatableLocales() as $locale) {
            $byKey = [];
            foreach ($definitions[$locale] ?? [] as $def) {
                $byKey[$this->definitionKey($def)] = $def;
            }

            foreach ($seeded as [$page, $def]) {
                $translated = $byKey[$this->definitionKey($def)] ?? null;
                $id = $page->getId();
                if (null !== $translated && null !== $id) {
                    $this->translateSeededPage($page, $id, $locale, $def, $translated);
                }
            }
        }
    }

    // Writes one seeded page's texts in one language, or, for a legal page already translated, realigns its description alone as backfillSummary() does, a title an admin translated staying theirs
    /**
     * @param array<string, mixed> $def
     * @param array<string, mixed> $translated
     */
    private function translateSeededPage(Page $page, int $id, string $locale, array $def, array $translated): void
    {
        $existing = $this->contentTranslator->values(PageTranslator::OWNER, $id, $locale);
        if ([] !== $existing) {
            if (isset($def['model'], $translated['summary']) && ($existing['summarySocialNetwork'] ?? null) !== $translated['summary']) {
                $this->contentTranslator->store(PageTranslator::OWNER, $id, $locale, ['summarySocialNetwork' => $translated['summary']]);
            }

            return;
        }

        $values = $this->untouchedTranslations($page, $def, $translated);
        if ([] !== $values) {
            $this->contentTranslator->store(PageTranslator::OWNER, $id, $locale, $values);
        }
    }

    // Translations only for texts still as seeded; title written even if identical, which marks the page as translated
    /**
     * @param array<string, mixed> $def
     * @param array<string, mixed> $translated
     *
     * @return array<string, mixed>
     */
    private function untouchedTranslations(Page $page, array $def, array $translated): array
    {
        $values = [];
        if ($page->getTitle() === $def['title']) {
            $values['title'] = $translated['title'];
        }

        if (isset($def['summary'], $translated['summary']) && $page->getSummarySocialNetwork() === $def['summary']) {
            $values['summarySocialNetwork'] = $translated['summary'];
        }

        return $values;
    }

    // What a definition is, whatever language it is written in: the legal model it renders, the form it holds, or its slug for the one page spelled the same everywhere
    /** @param array<string, mixed> $def */
    private function definitionKey(array $def): string
    {
        return (string) ($def['model'] ?? $def['block']['data']['name'] ?? $def['slug']);
    }

    private function buildPage(array $def, \DateTimeImmutable $now, ?UserInterface $user): Page
    {
        $page = new Page()
            ->setTitle($def['title'])
            ->setSlug($def['slug'])
            ->setChangeFrequency($def['changeFrequency'])
            ->setPriority($def['priority'])
            ->setIsPublished($def['isPublished'])
            // Seeded meta and og:description (non-indexable account pages too, for link previews), 50-160 chars; "home" null
            ->setSummarySocialNetwork($def['summary'] ?? null)
            // Account pages opt out of indexing; only holds for published ones, others being unreferenced at flush
            ->setIsIndexable($def['isIndexable'] ?? true)
            ->setCreation($now)
            ->setModification($now);

        if (null !== $user) {
            $page->setUser($user);
        }

        if (isset($def['model'])) {
            $block = new Block()
                ->setKind('legal_model')
                ->setPosition(1)
                ->setData(['model' => $def['model'], 'latestUpdate' => $now->format('Y-m-d')]);
            $this->em->persist($block);
            $page->addBlock($block);
        }

        if (isset($def['block'])) {
            $kind = $def['block']['kind'];
            $formName = $this->formBlockNameFromPageDef($def);
            if (null !== $formName) {
                $this->ensureFormAndEmailTemplateExist($formName);
            }

            $block = new Block()
                ->setKind($kind)
                ->setPosition(1)
                ->setData($def['block']['data'] ?? []);
            $this->em->persist($block);
            $page->addBlock($block);
        }

        return $page;
    }

    // Returns the Form name a "form" page definition points at, or null, so Forms get backfilled either way
    private function formBlockNameFromPageDef(array $def): ?string
    {
        if ('form' !== ($def['block']['kind'] ?? null)) {
            return null;
        }

        return $def['block']['data']['name'] ?? null;
    }

    // Public wrapper for a {kind, data} block array from an export, so pushed pages keep working forms
    public function ensureFormBlockDependenciesExist(array $blockData): void
    {
        $formName = 'form' === ($blockData['kind'] ?? null) ? ($blockData['data']['name'] ?? null) : null;
        if (null !== $formName) {
            $this->ensureFormAndEmailTemplateExist($formName);
        }
    }

    // Idempotent; only import() seeds Forms and EmailTemplates, on new and existing pages alike, so old sites get backfilled
    private function ensureFormAndEmailTemplateExist(string $formName): void
    {
        match ($formName) {
            'contact' => $this->ensureContactFormExists(),
            'register' => $this->userFormSeeder->ensureRegisterForm(),
            'reset_password_request' => $this->userFormSeeder->ensureResetPasswordRequestForm(),
            default => null,
        };
    }

    // The only Form this bundle declares; account flow forms are seeded by ConfigBundle's UserFormSeeder
    private function ensureContactFormExists(): void
    {
        $this->formSeeder->ensureForm('contact', self::CONTACT_CORE_FIELDS, 'send_email', ['senderEmailField' => 'email', 'offerReceiveCopy' => true, 'template' => '@c975LSite/emails/contact_notification.html.twig']);
        $this->formSeeder->ensureEmailTemplate('contact_notification', $this->contactNotificationBlocks());
    }

    // Slugs of the default-locale legal pages by model, in display order, skipping those whose bundle is not installed
    public function getLegalPageSlugsByModel(): array
    {
        $order = ['france/legal-notice', 'france/privacy-policy', 'france/data-security', 'france/terms-of-use', 'france/terms-of-sales', 'france/cookies', 'france/copyright', 'france/photo-licence'];

        $slugsByModel = [];
        $definitions = $this->getDefinitions();
        foreach ($definitions[$this->definitionLocale($definitions)] as $def) {
            if (isset($def['model']) && (!isset($def['requiresClass']) || class_exists($def['requiresClass']))) {
                $slugsByModel[$def['model']] = $def['slug'];
            }
        }

        $ordered = [];
        foreach ($order as $model) {
            if (isset($slugsByModel[$model])) {
                $ordered[$model] = $slugsByModel[$model];
            }
        }

        return $ordered;
    }

    // Definitions are keyed by locale; the "home" slug is intentionally identical across locales since PageController looks it up literally and only one can ever exist
    private function getDefinitions(): array
    {
        return [
            'fr' => $this->frenchPages(),
            'en' => $this->englishPages(),
            'es' => $this->spanishPages(),
        ];
    }

    // The pages a French site opens with, in the order getDefinitions() returns them
    private function frenchPages(): array
    {
        return [
            [
                'title' => 'Accueil',
                'slug' => 'home',
                'changeFrequency' => 'daily',
                'priority' => 10,
                'isPublished' => true,
            ],
            ...$this->frenchLegalPages(),
            [
                'title' => 'Créer un compte',
                'slug' => 'creer-un-compte',
                'summary' => 'Créez votre compte en quelques instants pour accéder à votre espace personnel et suivre vos demandes.',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => true,
                'isIndexable' => false,
                'block' => ['kind' => 'form', 'data' => ['name' => 'register']],
            ],
            [
                'title' => 'Mot de passe oublié',
                'slug' => 'mot-de-passe-oublie',
                'summary' => 'Mot de passe oublié ? Indiquez votre adresse email pour recevoir un lien de réinitialisation et retrouver l\'accès à votre compte.',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => true,
                'isIndexable' => false,
                'block' => ['kind' => 'form', 'data' => ['name' => 'reset_password_request']],
            ],
            [
                'title' => 'Contact',
                'slug' => 'contact',
                'summary' => 'Un formulaire pour nous écrire : question, demande d\'information ou de devis. Nous vous répondons dans les meilleurs délais.',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => true,
                'block' => ['kind' => 'form', 'data' => ['name' => 'contact']],
            ],
        ];
    }

    // The legal pages of a French site, the models they carry being UiBundle's (see LegalModelCatalog) - apart from frenchPages() so neither list outgrows what a method may hold
    private function frenchLegalPages(): array
    {
        return [
            [
                'title' => 'Mentions légales',
                'slug' => 'mentions-legales',
                'summary' => 'Mentions légales du site : éditeur, directeur de la publication, hébergeur et coordonnées de contact, conformément à la réglementation en vigueur.',
                'model' => 'france/legal-notice',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => true,
            ],
            [
                'title' => 'Règles de confidentialité',
                'slug' => 'regles-de-confidentialite',
                'summary' => 'Comment vos données personnelles sont collectées, utilisées et conservées, et comment exercer vos droits d\'accès, de rectification et de suppression.',
                'model' => 'france/privacy-policy',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => true,
            ],
            [
                'title' => 'Sécurité des données',
                'slug' => 'securite-des-donnees',
                'summary' => 'Les mesures en place pour protéger vos données sur ce site : connexion, mots de passe, sauvegardes, mises à jour, et comment signaler une faille.',
                'model' => 'france/data-security',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => true,
            ],
            [
                'title' => 'Conditions générales d\'utilisation',
                'slug' => 'conditions-generales-d-utilisation',
                'summary' => 'Les conditions générales d\'utilisation du site : accès au service, droits et obligations de chacun, propriété intellectuelle et responsabilités.',
                'model' => 'france/terms-of-use',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => true,
            ],
            [
                'title' => 'Conditions générales de vente',
                'slug' => 'conditions-generales-de-vente',
                'summary' => 'Les conditions générales de vente : commande, prix, paiement, livraison, droit de rétractation et garanties applicables aux achats sur ce site.',
                'model' => 'france/terms-of-sales',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => false,
                'requiresClass' => 'c975L\\PaymentBundle\\c975LPaymentBundle',
            ],
            [
                'title' => 'Utilisation des cookies',
                'slug' => 'cookies',
                'summary' => 'Quels cookies ce site dépose, à quoi ils servent, combien de temps ils sont conservés, et comment accepter, refuser ou modifier votre choix.',
                'model' => 'france/cookies',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => true,
            ],
            [
                'title' => 'Copyright',
                'slug' => 'copyright',
                'summary' => 'Les conditions de réutilisation des contenus de ce site : textes, images et documents, droits d\'auteur et démarche pour demander une autorisation.',
                'model' => 'france/copyright',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => true,
            ],
            [
                'title' => 'Licence des photos',
                'slug' => 'licence-des-photos',
                'summary' => 'Comment les photos des galeries peuvent être utilisées : tous droits réservés ou licence Creative Commons, crédit de l\'auteur, demande d\'une licence et tirages.',
                'model' => 'france/photo-licence',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => true,
                'requiresClass' => 'c975L\\GalleryBundle\\c975LGalleryBundle',
            ],
        ];
    }

    // Same pages, said in English
    private function englishPages(): array
    {
        return [
            [
                'title' => 'Home',
                'slug' => 'home',
                'changeFrequency' => 'daily',
                'priority' => 10,
                'isPublished' => true,
            ],
            ...$this->englishLegalPages(),
            [
                'title' => 'Register',
                'slug' => 'register',
                'summary' => 'Create your account in a few moments to access your personal area and keep track of your requests.',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => true,
                'isIndexable' => false,
                'block' => ['kind' => 'form', 'data' => ['name' => 'register']],
            ],
            [
                'title' => 'Forgot password',
                'slug' => 'forgot-password',
                'summary' => 'Forgot your password? Enter your email address to receive a reset link and get back into your account.',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => true,
                'isIndexable' => false,
                'block' => ['kind' => 'form', 'data' => ['name' => 'reset_password_request']],
            ],
            [
                'title' => 'Contact',
                'slug' => 'contact',
                'summary' => 'A form to write to us: a question, a request for information or a quote. We answer as quickly as we can.',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => true,
                'block' => ['kind' => 'form', 'data' => ['name' => 'contact']],
            ],
        ];
    }

    // Same legal pages, said in English
    private function englishLegalPages(): array
    {
        return [
            [
                'title' => 'Legal notice',
                'slug' => 'legal-notice',
                'summary' => 'Legal notice for this website: publisher, publication director, hosting provider and contact details, as required by applicable regulations.',
                'model' => 'france/legal-notice',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => true,
            ],
            [
                'title' => 'Privacy policy',
                'slug' => 'privacy-policy',
                'summary' => 'How your personal data is collected, used and stored on this website, and how to exercise your rights of access, correction and deletion.',
                'model' => 'france/privacy-policy',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => true,
            ],
            [
                'title' => 'Data security',
                'slug' => 'data-security',
                'summary' => 'The measures in place to protect your data on this website: connection, passwords, backups, updates, and how to report a vulnerability.',
                'model' => 'france/data-security',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => true,
            ],
            [
                'title' => 'Terms of use',
                'slug' => 'terms-of-use',
                'summary' => 'The terms of use of this website: access to the service, rights and obligations of each party, intellectual property and liability.',
                'model' => 'france/terms-of-use',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => true,
            ],
            [
                'title' => 'Terms of sales',
                'slug' => 'terms-of-sales',
                'summary' => 'The terms of sale: ordering, prices, payment, delivery, right of withdrawal and warranties applying to purchases made on this website.',
                'model' => 'france/terms-of-sales',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => false,
                'requiresClass' => 'c975L\\PaymentBundle\\c975LPaymentBundle',
            ],
            [
                'title' => 'Cookies usage',
                'slug' => 'cookies-usage',
                'summary' => 'Which cookies this website sets, what they are used for, how long they are kept, and how to accept, refuse or change your choice.',
                'model' => 'france/cookies',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => true,
            ],
            [
                'title' => 'Copyright',
                'slug' => 'copyright-notice',
                'summary' => 'The conditions for reusing the contents of this website: texts, images and documents, copyright and how to request permission.',
                'model' => 'france/copyright',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => true,
            ],
            [
                'title' => 'Photographs licence',
                'slug' => 'photo-licence',
                'summary' => 'How the galleries\' photographs may be used: all rights reserved or a Creative Commons licence, crediting the author, requesting a licence, and prints.',
                'model' => 'france/photo-licence',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => true,
                'requiresClass' => 'c975L\\GalleryBundle\\c975LGalleryBundle',
            ],
        ];
    }

    // Same pages, said in Spanish
    private function spanishPages(): array
    {
        return [
            [
                'title' => 'Inicio',
                'slug' => 'home',
                'changeFrequency' => 'daily',
                'priority' => 10,
                'isPublished' => true,
            ],
            ...$this->spanishLegalPages(),
            [
                'title' => 'Crear una cuenta',
                'slug' => 'crear-una-cuenta',
                'summary' => 'Cree su cuenta en unos instantes para acceder a su espacio personal y hacer seguimiento de sus solicitudes.',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => true,
                'isIndexable' => false,
                'block' => ['kind' => 'form', 'data' => ['name' => 'register']],
            ],
            [
                'title' => 'Contraseña olvidada',
                'slug' => 'contrasena-olvidada',
                'summary' => '¿Ha olvidado su contraseña? Indique su correo electrónico para recibir un enlace de restablecimiento y recuperar el acceso.',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => true,
                'isIndexable' => false,
                'block' => ['kind' => 'form', 'data' => ['name' => 'reset_password_request']],
            ],
            [
                'title' => 'Contacto',
                'slug' => 'contacto',
                'summary' => 'Un formulario para escribirnos: una pregunta, una solicitud de información o de presupuesto. Le respondemos lo antes posible.',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => true,
                'block' => ['kind' => 'form', 'data' => ['name' => 'contact']],
            ],
        ];
    }

    // Same legal pages, said in Spanish
    private function spanishLegalPages(): array
    {
        return [
            [
                'title' => 'Aviso legal',
                'slug' => 'aviso-legal',
                'summary' => 'Aviso legal del sitio: editor, director de publicación, proveedor de alojamiento y datos de contacto, conforme a la normativa vigente.',
                'model' => 'france/legal-notice',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => true,
            ],
            [
                'title' => 'Política de privacidad',
                'slug' => 'politica-de-privacidad',
                'summary' => 'Cómo se recogen, utilizan y conservan sus datos personales en este sitio, y cómo ejercer sus derechos de acceso, rectificación y supresión.',
                'model' => 'france/privacy-policy',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => true,
            ],
            [
                'title' => 'Seguridad de los datos',
                'slug' => 'seguridad-de-los-datos',
                'summary' => 'Las medidas aplicadas para proteger sus datos en este sitio: conexión, contraseñas, copias de seguridad, actualizaciones y cómo avisar de un fallo.',
                'model' => 'france/data-security',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => true,
            ],
            [
                'title' => 'Condiciones de uso',
                'slug' => 'condiciones-de-uso',
                'summary' => 'Las condiciones de uso del sitio: acceso al servicio, derechos y obligaciones de cada parte, propiedad intelectual y responsabilidades.',
                'model' => 'france/terms-of-use',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => true,
            ],
            [
                'title' => 'Condiciones de venta',
                'slug' => 'condiciones-de-venta',
                'summary' => 'Las condiciones de venta: pedido, precios, pago, entrega, derecho de desistimiento y garantías aplicables a las compras en este sitio.',
                'model' => 'france/terms-of-sales',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => false,
                'requiresClass' => 'c975L\\PaymentBundle\\c975LPaymentBundle',
            ],
            [
                'title' => 'Uso de cookies',
                'slug' => 'uso-de-cookies',
                'summary' => 'Qué cookies deposita este sitio, para qué sirven, cuánto tiempo se conservan y cómo aceptar, rechazar o modificar su elección.',
                'model' => 'france/cookies',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => true,
            ],
            [
                'title' => 'Copyright',
                'slug' => 'aviso-de-copyright',
                'summary' => 'Las condiciones de reutilización de los contenidos de este sitio: textos, imágenes y documentos, derechos de autor y cómo pedir autorización.',
                'model' => 'france/copyright',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => true,
            ],
            [
                'title' => 'Licencia de las fotos',
                'slug' => 'licencia-de-las-fotos',
                'summary' => 'Cómo pueden usarse las fotos de las galerías: derechos reservados o licencia Creative Commons, crédito del autor, solicitud de licencia e impresiones.',
                'model' => 'france/photo-licence',
                'changeFrequency' => 'yearly',
                'priority' => 1,
                'isPublished' => true,
                'requiresClass' => 'c975L\\GalleryBundle\\c975LGalleryBundle',
            ],
        ];
    }
}

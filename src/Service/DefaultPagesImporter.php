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
    // name => [type, label, url], one set per locale - the generic "form" Block's FormSubmissionType renders FormField labels as literal text (translation_domain: false, an admin is expected to type real text, not a key) - so these have to be actual words, picked once for kernel.default_locale since Form::$name is unique site-wide (one "contact" Form, not one per locale). No placeholder is ever seeded, a field showing its label alone until an admin types one in the back-office. "url" is only ever set on REGISTER_CORE_FIELDS' "cgu" entry below, appended as a clickable link next to its label (see FormSubmissionType)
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

    // One EmailBlock tuple set per locale, unused positions left null; placeholders are resolved at send time
    // The languages this bundle ships a catalogue for. Listed rather than read from kernel.enabled_locales: the translator answers every locale by falling back on the default one, so iterating the site's languages would seed a Spanish row holding French sentences
    private const array EMAIL_LOCALES = ['fr', 'en', 'es'];

    /**
     * The e-mail the contact form sends, as blocks an admin composes.
     *
     * Its heading is the very sentence SendEmailFormAction puts in the subject line, read from the same key: an
     * admin opening their inbox saw a subject and an e-mail that had drifted apart the day one of the two was
     * rewritten. The catalogue parameter becomes the "{{ form_name }}" the template substitutes, the two placeholder
     * syntaxes having to meet somewhere.
     *
     * The fields the visitor filled in are a data block, which is why it cannot be deleted from the composed
     * template: an alert saying a message arrived, without the message, is not the e-mail this is for.
     *
     * @return array<string, list<array{0: string, 1: ?string, 2: ?string, 3: ?string, 4: ?string, 5: ?string}>>
     */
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

    // $onPage, if given, is called for each page not yet in database as fn(array $def): array{import: bool, isPublished: bool} and lets a command decide interactively whether to import it and with which isPublished value. Without it (default), every page is imported using the isPublished value from getDefinitions(). Returns ['created' => int, 'skipped' => int, 'summarised' => list<string>] - the slugs rather than a count for the last one, since it is the only case where the command rewrites content of a page that already existed, and a caller has to be able to name them back to whoever ran it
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

        // One set only, in the language the site is written in: a page is one page in every language - one row, one
        // set of blocks - and its other languages live beside it in the translation table (see PageTranslator). One
        // set per declared locale used to be imported, which gave a bilingual site two rows for one legal notice
        // ("mentions-legales" and "legal-notice", both pointing at the same model) and, on the one slug the French
        // and English sets happen to share, two rows for "contact" - a duplicate key that took the whole command down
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

    /**
     * The language the default pages are written in: the site's own, or the first one it declares this bundle ships
     * a set for.
     *
     * A site whose default language has no set here (say German) would otherwise be given no page at all, where it
     * used to get whichever declared locale came with one.
     *
     * @param array<string, list<array>> $definitions
     */
    private function definitionLocale(array $definitions): string
    {
        foreach ([$this->defaultLocale, ...$this->enabledLocales] as $locale) {
            if (isset($definitions[$locale])) {
                return $locale;
            }
        }

        return array_key_first($definitions);
    }

    // Fills in the meta/og description of a page that already existed, and says whether it did. Outside the legal pages it only ever writes into an empty or whitespace-only field, a description an admin typed never being overwritten. Pages are matched on their slug alone by the caller, so one renamed in the back-office simply matches no definition and is left alone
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

    // The counters import() must increment for this definition, empty when it contributes nothing
    // @return list<string>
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

    // What each default page says in the site's other languages, read off the English and Spanish sets it was seeded from and matched on what each page is rather than on a slug every language spells its own way. Written only where that language says nothing yet, a legal page's description aside, a translation an admin typed staying theirs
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

    // The translations of the texts a seeded page still carries as they were seeded, a title an admin rewrote staying theirs. The title is written even where it reads the same ("Contact"), a page counting as written in a language the moment its title is (see PageTranslator::translatedLocales)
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
            // The meta description AND og:description of the page, see layout.html.twig. Seeded for every default page whose content is standardized enough to describe once here - the legal ones, "contact", and the account ones: left empty they render no description at all, which is one of the reasons a search engine crawls a page and then declines to index it. The account pages get one despite being non-indexable, since og:description is what a messaging app or a social network renders when someone shares the link, and "noindex" does nothing to stop that. Every text is kept within ContentQualityAnalyzer's own 50-160 character window, so a freshly created site doesn't start with a health check warning on the very pages it just seeded. Only "home" is left null: its description belongs to the site itself, not to a bundle default
            ->setSummarySocialNetwork($def['summary'] ?? null)
            // Only the account-related pages opt out (see the definitions below), every other default page is seeded indexable. It only holds for the pages seeded published: Page::unreferenceWhenUnpublished() unreferences the others at this very flush (the ones defined 'isPublished' => false, and any page the interactive command was answered "no" for above), and publishing one later is where its referencing is decided again - by hand, like for any other page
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

    // Returns the Form name a "form"-kind page definition points at ("contact"/"register"/"reset_password_request"), or null for any other Block kind - shared by buildPage() (page being newly created) and import()'s "page already exists" branch, so a Form/EmailTemplate gets backfilled either way
    private function formBlockNameFromPageDef(array $def): ?string
    {
        if ('form' !== ($def['block']['kind'] ?? null)) {
            return null;
        }

        return $def['block']['data']['name'] ?? null;
    }

    // Public wrapper around ensureFormAndEmailTemplateExist(), for a single {kind, data} block array (as found in a Page content export - see PageImportProvider) rather than this class' own $def['block'] shape. Lets a Page pushed from another environment keep a working "contact"/"register"/"reset_password_request" Form even though only the Page+Blocks themselves were exported, not the Form/EmailTemplate content
    public function ensureFormBlockDependenciesExist(array $blockData): void
    {
        $formName = 'form' === ($blockData['kind'] ?? null) ? ($blockData['data']['name'] ?? null) : null;
        if (null !== $formName) {
            $this->ensureFormAndEmailTemplateExist($formName);
        }
    }

    // Idempotent - there's no per-app scaffold controller calling this on every request anymore (register/reset_password_request/contact are all rendered by UiBundle's generic FormController, not a dedicated controller), so import() itself is the only thing that can seed/backfill a Form+EmailTemplate, on both the "page newly created" and "page already exists" paths - otherwise a site whose page already existed before a given Form/EmailTemplate was introduced would never get backfilled, no matter how many times the import command is re-run
    private function ensureFormAndEmailTemplateExist(string $formName): void
    {
        match ($formName) {
            'contact' => $this->ensureContactFormExists(),
            'register' => $this->userFormSeeder->ensureRegisterForm(),
            'reset_password_request' => $this->userFormSeeder->ensureResetPasswordRequestForm(),
            default => null,
        };
    }

    // The only Form this bundle declares itself - "register"/"reset_password_request" belong to the account flow, so ConfigBundle seeds them (see UserFormSeeder), an app without a site foundation needing them just as much
    private function ensureContactFormExists(): void
    {
        $this->formSeeder->ensureForm('contact', self::CONTACT_CORE_FIELDS, 'send_email', ['senderEmailField' => 'email', 'offerReceiveCopy' => true, 'template' => '@c975LSite/emails/contact_notification.html.twig']);
        $this->formSeeder->ensureEmailTemplate('contact_notification', $this->contactNotificationBlocks());
    }

    // Returns the default-locale legal pages' slugs, keyed by model and in the fixed display order below - used by SiteCreateCommand to offer them as footer menu items. A definition whose bundle isn't installed (e.g. terms-of-sales without PaymentBundle, photo-licence without GalleryBundle) is skipped.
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

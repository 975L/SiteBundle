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
use c975L\ConfigBundle\Service\CatalogueLocalesInterface;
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
        'pt' => [
            'name' => [FormField::TYPE_TEXT, 'Nome', null],
            'email' => [FormField::TYPE_EMAIL, 'Email', null],
            'subject' => [FormField::TYPE_TEXT, 'Assunto', null],
            'message' => [FormField::TYPE_TEXTAREA, 'Mensagem', null],
        ],
        'it' => [
            'name' => [FormField::TYPE_TEXT, 'Nome', null],
            'email' => [FormField::TYPE_EMAIL, 'Email', null],
            'subject' => [FormField::TYPE_TEXT, 'Oggetto', null],
            'message' => [FormField::TYPE_TEXTAREA, 'Messaggio', null],
        ],
        'no' => [
            'name' => [FormField::TYPE_TEXT, 'Navn', null],
            'email' => [FormField::TYPE_EMAIL, 'E-post', null],
            'subject' => [FormField::TYPE_TEXT, 'Emne', null],
            'message' => [FormField::TYPE_TEXTAREA, 'Melding', null],
        ],
        'sv' => [
            'name' => [FormField::TYPE_TEXT, 'Namn', null],
            'email' => [FormField::TYPE_EMAIL, 'E-post', null],
            'subject' => [FormField::TYPE_TEXT, 'Ämne', null],
            'message' => [FormField::TYPE_TEXTAREA, 'Meddelande', null],
        ],
        'nl' => [
            'name' => [FormField::TYPE_TEXT, 'Naam', null],
            'email' => [FormField::TYPE_EMAIL, 'E-mail', null],
            'subject' => [FormField::TYPE_TEXT, 'Onderwerp', null],
            'message' => [FormField::TYPE_TEXTAREA, 'Bericht', null],
        ],
        'de' => [
            'name' => [FormField::TYPE_TEXT, 'Name', null],
            'email' => [FormField::TYPE_EMAIL, 'E-Mail', null],
            'subject' => [FormField::TYPE_TEXT, 'Betreff', null],
            'message' => [FormField::TYPE_TEXTAREA, 'Nachricht', null],
        ],
        'fi' => [
            'name' => [FormField::TYPE_TEXT, 'Nimi', null],
            'email' => [FormField::TYPE_EMAIL, 'Sähköposti', null],
            'subject' => [FormField::TYPE_TEXT, 'Aihe', null],
            'message' => [FormField::TYPE_TEXTAREA, 'Viesti', null],
        ],
        'da' => [
            'name' => [FormField::TYPE_TEXT, 'Navn', null],
            'email' => [FormField::TYPE_EMAIL, 'E-mail', null],
            'subject' => [FormField::TYPE_TEXT, 'Emne', null],
            'message' => [FormField::TYPE_TEXTAREA, 'Besked', null],
        ],
        'pl' => [
            'name' => [FormField::TYPE_TEXT, 'Imię i nazwisko', null],
            'email' => [FormField::TYPE_EMAIL, 'E-mail', null],
            'subject' => [FormField::TYPE_TEXT, 'Temat', null],
            'message' => [FormField::TYPE_TEXTAREA, 'Wiadomość', null],
        ],
        'el' => [
            'name' => [FormField::TYPE_TEXT, 'Όνομα', null],
            'email' => [FormField::TYPE_EMAIL, 'Email', null],
            'subject' => [FormField::TYPE_TEXT, 'Θέμα', null],
            'message' => [FormField::TYPE_TEXTAREA, 'Μήνυμα', null],
        ],
        'cs' => [
            'name' => [FormField::TYPE_TEXT, 'Jméno', null],
            'email' => [FormField::TYPE_EMAIL, 'E-mail', null],
            'subject' => [FormField::TYPE_TEXT, 'Předmět', null],
            'message' => [FormField::TYPE_TEXTAREA, 'Zpráva', null],
        ],
        'hu' => [
            'name' => [FormField::TYPE_TEXT, 'Név', null],
            'email' => [FormField::TYPE_EMAIL, 'E-mail', null],
            'subject' => [FormField::TYPE_TEXT, 'Tárgy', null],
            'message' => [FormField::TYPE_TEXTAREA, 'Üzenet', null],
        ],
        'ro' => [
            'name' => [FormField::TYPE_TEXT, 'Nume', null],
            'email' => [FormField::TYPE_EMAIL, 'E-mail', null],
            'subject' => [FormField::TYPE_TEXT, 'Subiect', null],
            'message' => [FormField::TYPE_TEXTAREA, 'Mesaj', null],
        ],
        'sk' => [
            'name' => [FormField::TYPE_TEXT, 'Meno', null],
            'email' => [FormField::TYPE_EMAIL, 'E-mail', null],
            'subject' => [FormField::TYPE_TEXT, 'Predmet', null],
            'message' => [FormField::TYPE_TEXTAREA, 'Správa', null],
        ],
        'bg' => [
            'name' => [FormField::TYPE_TEXT, 'Име', null],
            'email' => [FormField::TYPE_EMAIL, 'Имейл', null],
            'subject' => [FormField::TYPE_TEXT, 'Тема', null],
            'message' => [FormField::TYPE_TEXTAREA, 'Съобщение', null],
        ],
        'hr' => [
            'name' => [FormField::TYPE_TEXT, 'Ime', null],
            'email' => [FormField::TYPE_EMAIL, 'E-pošta', null],
            'subject' => [FormField::TYPE_TEXT, 'Predmet', null],
            'message' => [FormField::TYPE_TEXTAREA, 'Poruka', null],
        ],
        'sl' => [
            'name' => [FormField::TYPE_TEXT, 'Ime', null],
            'email' => [FormField::TYPE_EMAIL, 'E-pošta', null],
            'subject' => [FormField::TYPE_TEXT, 'Zadeva', null],
            'message' => [FormField::TYPE_TEXTAREA, 'Sporočilo', null],
        ],
        'et' => [
            'name' => [FormField::TYPE_TEXT, 'Nimi', null],
            'email' => [FormField::TYPE_EMAIL, 'E-post', null],
            'subject' => [FormField::TYPE_TEXT, 'Teema', null],
            'message' => [FormField::TYPE_TEXTAREA, 'Sõnum', null],
        ],
        'lv' => [
            'name' => [FormField::TYPE_TEXT, 'Vārds', null],
            'email' => [FormField::TYPE_EMAIL, 'E-pasts', null],
            'subject' => [FormField::TYPE_TEXT, 'Temats', null],
            'message' => [FormField::TYPE_TEXTAREA, 'Ziņa', null],
        ],
        'lt' => [
            'name' => [FormField::TYPE_TEXT, 'Vardas ir pavardė', null],
            'email' => [FormField::TYPE_EMAIL, 'El. paštas', null],
            'subject' => [FormField::TYPE_TEXT, 'Tema', null],
            'message' => [FormField::TYPE_TEXTAREA, 'Žinutė', null],
        ],
        'is' => [
            'name' => [FormField::TYPE_TEXT, 'Nafn', null],
            'email' => [FormField::TYPE_EMAIL, 'Netfang', null],
            'subject' => [FormField::TYPE_TEXT, 'Efni', null],
            'message' => [FormField::TYPE_TEXTAREA, 'Skilaboð', null],
        ],
    ];

    // What each default page is, whatever its language, by the role PAGE_WORDS names it under, in the order they are created
    private const array PAGES = [
        'home' => ['changeFrequency' => 'daily', 'priority' => 10],
        'legal-notice' => ['model' => 'france/legal-notice'],
        'privacy-policy' => ['model' => 'france/privacy-policy'],
        'data-security' => ['model' => 'france/data-security'],
        'terms-of-use' => ['model' => 'france/terms-of-use'],
        'terms-of-sales' => ['model' => 'france/terms-of-sales', 'isPublished' => false, 'requiresClass' => 'c975L\\PaymentBundle\\c975LPaymentBundle'],
        'cookies' => ['model' => 'france/cookies'],
        'copyright' => ['model' => 'france/copyright'],
        'photo-licence' => ['model' => 'france/photo-licence', 'requiresClass' => 'c975L\\GalleryBundle\\c975LGalleryBundle'],
        'register' => ['isIndexable' => false, 'block' => ['kind' => 'form', 'data' => ['name' => 'register']]],
        'reset_password_request' => ['isIndexable' => false, 'block' => ['kind' => 'form', 'data' => ['name' => 'reset_password_request']]],
        'contact' => ['block' => ['kind' => 'form', 'data' => ['name' => 'contact']]],
    ];

    // What every default page is unless PAGES says otherwise
    private const array PAGE_DEFAULTS = ['changeFrequency' => 'yearly', 'priority' => 1, 'isPublished' => true];

    // role => [title, slug, summary] per locale; the "home" slug is the same everywhere, PageController looking it up literally
    private const array PAGE_WORDS = [
        'fr' => [
            'home' => ['Accueil', 'home'],
            'legal-notice' => ['Mentions légales', 'mentions-legales', 'Mentions légales du site : éditeur, directeur de la publication, hébergeur et coordonnées de contact, conformément à la réglementation en vigueur.'],
            'privacy-policy' => ['Règles de confidentialité', 'regles-de-confidentialite', 'Comment vos données personnelles sont collectées, utilisées et conservées, et comment exercer vos droits d\'accès, de rectification et de suppression.'],
            'data-security' => ['Sécurité des données', 'securite-des-donnees', 'Les mesures en place pour protéger vos données sur ce site : connexion, mots de passe, sauvegardes, mises à jour, et comment signaler une faille.'],
            'terms-of-use' => ['Conditions générales d\'utilisation', 'conditions-generales-d-utilisation', 'Les conditions générales d\'utilisation du site : accès au service, droits et obligations de chacun, propriété intellectuelle et responsabilités.'],
            'terms-of-sales' => ['Conditions générales de vente', 'conditions-generales-de-vente', 'Les conditions générales de vente : commande, prix, paiement, livraison, droit de rétractation et garanties applicables aux achats sur ce site.'],
            'cookies' => ['Utilisation des cookies', 'cookies', 'Quels cookies ce site dépose, à quoi ils servent, combien de temps ils sont conservés, et comment accepter, refuser ou modifier votre choix.'],
            'copyright' => ['Copyright', 'copyright', 'Les conditions de réutilisation des contenus de ce site : textes, images et documents, droits d\'auteur et démarche pour demander une autorisation.'],
            'photo-licence' => ['Licence des photos', 'licence-des-photos', 'Comment les photos des galeries peuvent être utilisées : tous droits réservés ou licence Creative Commons, crédit de l\'auteur, demande d\'une licence et tirages.'],
            'register' => ['Créer un compte', 'creer-un-compte', 'Créez votre compte en quelques instants pour accéder à votre espace personnel et suivre vos demandes.'],
            'reset_password_request' => ['Mot de passe oublié', 'mot-de-passe-oublie', 'Mot de passe oublié ? Indiquez votre adresse email pour recevoir un lien de réinitialisation et retrouver l\'accès à votre compte.'],
            'contact' => ['Contact', 'contact', 'Un formulaire pour nous écrire : question, demande d\'information ou de devis. Nous vous répondons dans les meilleurs délais.'],
        ],
        'en' => [
            'home' => ['Home', 'home'],
            'legal-notice' => ['Legal notice', 'legal-notice', 'Legal notice for this website: publisher, publication director, hosting provider and contact details, as required by applicable regulations.'],
            'privacy-policy' => ['Privacy policy', 'privacy-policy', 'How your personal data is collected, used and stored on this website, and how to exercise your rights of access, correction and deletion.'],
            'data-security' => ['Data security', 'data-security', 'The measures in place to protect your data on this website: connection, passwords, backups, updates, and how to report a vulnerability.'],
            'terms-of-use' => ['Terms of use', 'terms-of-use', 'The terms of use of this website: access to the service, rights and obligations of each party, intellectual property and liability.'],
            'terms-of-sales' => ['Terms of sales', 'terms-of-sales', 'The terms of sale: ordering, prices, payment, delivery, right of withdrawal and warranties applying to purchases made on this website.'],
            'cookies' => ['Cookies usage', 'cookies-usage', 'Which cookies this website sets, what they are used for, how long they are kept, and how to accept, refuse or change your choice.'],
            'copyright' => ['Copyright', 'copyright-notice', 'The conditions for reusing the contents of this website: texts, images and documents, copyright and how to request permission.'],
            'photo-licence' => ['Photographs licence', 'photo-licence', 'How the galleries\' photographs may be used: all rights reserved or a Creative Commons licence, crediting the author, requesting a licence, and prints.'],
            'register' => ['Register', 'register', 'Create your account in a few moments to access your personal area and keep track of your requests.'],
            'reset_password_request' => ['Forgot password', 'forgot-password', 'Forgot your password? Enter your email address to receive a reset link and get back into your account.'],
            'contact' => ['Contact', 'contact', 'A form to write to us: a question, a request for information or a quote. We answer as quickly as we can.'],
        ],
        'es' => [
            'home' => ['Inicio', 'home'],
            'legal-notice' => ['Aviso legal', 'aviso-legal', 'Aviso legal del sitio: editor, director de publicación, proveedor de alojamiento y datos de contacto, conforme a la normativa vigente.'],
            'privacy-policy' => ['Política de privacidad', 'politica-de-privacidad', 'Cómo se recogen, utilizan y conservan sus datos personales en este sitio, y cómo ejercer sus derechos de acceso, rectificación y supresión.'],
            'data-security' => ['Seguridad de los datos', 'seguridad-de-los-datos', 'Las medidas aplicadas para proteger sus datos en este sitio: conexión, contraseñas, copias de seguridad, actualizaciones y cómo avisar de un fallo.'],
            'terms-of-use' => ['Condiciones de uso', 'condiciones-de-uso', 'Las condiciones de uso del sitio: acceso al servicio, derechos y obligaciones de cada parte, propiedad intelectual y responsabilidades.'],
            'terms-of-sales' => ['Condiciones de venta', 'condiciones-de-venta', 'Las condiciones de venta: pedido, precios, pago, entrega, derecho de desistimiento y garantías aplicables a las compras en este sitio.'],
            'cookies' => ['Uso de cookies', 'uso-de-cookies', 'Qué cookies deposita este sitio, para qué sirven, cuánto tiempo se conservan y cómo aceptar, rechazar o modificar su elección.'],
            'copyright' => ['Copyright', 'aviso-de-copyright', 'Las condiciones de reutilización de los contenidos de este sitio: textos, imágenes y documentos, derechos de autor y cómo pedir autorización.'],
            'photo-licence' => ['Licencia de las fotos', 'licencia-de-las-fotos', 'Cómo pueden usarse las fotos de las galerías: derechos reservados o licencia Creative Commons, crédito del autor, solicitud de licencia e impresiones.'],
            'register' => ['Crear una cuenta', 'crear-una-cuenta', 'Cree su cuenta en unos instantes para acceder a su espacio personal y hacer seguimiento de sus solicitudes.'],
            'reset_password_request' => ['Contraseña olvidada', 'contrasena-olvidada', '¿Ha olvidado su contraseña? Indique su correo electrónico para recibir un enlace de restablecimiento y recuperar el acceso.'],
            'contact' => ['Contacto', 'contacto', 'Un formulario para escribirnos: una pregunta, una solicitud de información o de presupuesto. Le respondemos lo antes posible.'],
        ],
        'pt' => [
            'home' => ['Início', 'home'],
            'legal-notice' => ['Aviso legal', 'aviso-legal', 'Aviso legal do site: editor, diretor da publicação, fornecedor de alojamento e contactos, em conformidade com a regulamentação em vigor.'],
            'privacy-policy' => ['Política de privacidade', 'politica-de-privacidade', 'Como os seus dados pessoais são recolhidos, utilizados e conservados, e como exercer os seus direitos de acesso, de retificação e de apagamento.'],
            'data-security' => ['Segurança dos dados', 'seguranca-dos-dados', 'As medidas que protegem os seus dados neste site: início de sessão, palavras-passe, cópias de segurança, atualizações, e como comunicar uma falha.'],
            'terms-of-use' => ['Condições gerais de utilização', 'condicoes-gerais-de-utilizacao', 'As condições gerais de utilização do site: acesso ao serviço, direitos e obrigações de cada um, propriedade intelectual e responsabilidades.'],
            'terms-of-sales' => ['Condições gerais de venda', 'condicoes-gerais-de-venda', 'As condições gerais de venda: encomenda, preços, pagamento, entrega, direito de livre resolução e garantias aplicáveis às compras neste site.'],
            'cookies' => ['Utilização de cookies', 'utilizacao-de-cookies', 'Que cookies este site instala, para que servem, durante quanto tempo são conservados, e como aceitar, recusar ou alterar a sua escolha.'],
            'copyright' => ['Direitos de autor', 'direitos-de-autor', 'As condições de reutilização dos conteúdos deste site: textos, imagens e documentos, direitos de autor e como pedir uma autorização.'],
            'photo-licence' => ['Licença das fotografias', 'licenca-das-fotografias', 'Como podem ser utilizadas as fotografias das galerias: direitos reservados ou licença Creative Commons, crédito do autor, pedido de licença e impressões.'],
            'register' => ['Criar uma conta', 'criar-uma-conta', 'Crie a sua conta em poucos instantes para aceder à sua área pessoal e acompanhar os seus pedidos.'],
            'reset_password_request' => ['Esqueceu-se da palavra-passe', 'esqueceu-se-da-palavra-passe', 'Esqueceu-se da palavra-passe? Indique o seu endereço de email para receber um link de redefinição e recuperar o acesso à sua conta.'],
            'contact' => ['Contacto', 'contacto', 'Um formulário para nos escrever: pergunta, pedido de informações ou de orçamento. Respondemos-lhe com a maior brevidade.'],
        ],
        'it' => [
            'home' => ['Home', 'home'],
            'legal-notice' => ['Note legali', 'note-legali', 'Note legali del sito: editore, direttore della pubblicazione, fornitore di hosting e contatti, in conformità alla normativa vigente.'],
            'privacy-policy' => ['Informativa sulla privacy', 'informativa-sulla-privacy', 'Come i tuoi dati personali vengono raccolti, usati e conservati, e come esercitare i tuoi diritti di accesso, rettifica e cancellazione.'],
            'data-security' => ['Sicurezza dei dati', 'sicurezza-dei-dati', 'Le misure adottate per proteggere i tuoi dati su questo sito: accesso, password, backup, aggiornamenti, e come segnalare una vulnerabilità.'],
            'terms-of-use' => ['Condizioni generali d\'uso', 'condizioni-generali-d-uso', 'Le condizioni generali d\'uso del sito: accesso al servizio, diritti e obblighi di ciascuno, proprietà intellettuale e responsabilità.'],
            'terms-of-sales' => ['Condizioni generali di vendita', 'condizioni-generali-di-vendita', 'Le condizioni generali di vendita: ordine, prezzi, pagamento, consegna, diritto di recesso e garanzie applicabili agli acquisti su questo sito.'],
            'cookies' => ['Uso dei cookie', 'uso-dei-cookie', 'Quali cookie installa questo sito, a cosa servono, per quanto tempo vengono conservati, e come accettare, rifiutare o modificare la tua scelta.'],
            'copyright' => ['Copyright', 'copyright', 'Le condizioni di riutilizzo dei contenuti di questo sito: testi, immagini e documenti, diritti d\'autore e come chiedere un\'autorizzazione.'],
            'photo-licence' => ['Licenza delle foto', 'licenza-delle-foto', 'Come si possono usare le foto delle gallerie: tutti i diritti riservati o licenza Creative Commons, citazione dell\'autore, richiesta di licenza e stampe.'],
            'register' => ['Crea un account', 'crea-un-account', 'Crea il tuo account in pochi istanti per accedere al tuo spazio personale e seguire le tue richieste.'],
            'reset_password_request' => ['Password dimenticata', 'password-dimenticata', 'Password dimenticata? Indica il tuo indirizzo email per ricevere un link di reimpostazione e tornare ad accedere al tuo account.'],
            'contact' => ['Contatti', 'contatti', 'Un modulo per scriverci: domande, richieste di informazioni o di preventivo. Ti rispondiamo nel più breve tempo possibile.'],
        ],
        'no' => [
            'home' => ['Forside', 'home'],
            'legal-notice' => ['Juridisk informasjon', 'juridisk-informasjon', 'Juridisk informasjon om nettstedet: utgiver, ansvarlig utgiver, driftsleverandør og kontaktopplysninger, i samsvar med gjeldende regelverk.'],
            'privacy-policy' => ['Personvernerklæring', 'personvernerklaering', 'Hvordan personopplysningene dine samles inn, brukes og oppbevares, og hvordan du bruker retten din til innsyn, retting og sletting.'],
            'data-security' => ['Datasikkerhet', 'datasikkerhet', 'Tiltakene som beskytter dataene dine på dette nettstedet: innlogging, passord, sikkerhetskopier, oppdateringer, og hvordan du melder fra om en sårbarhet.'],
            'terms-of-use' => ['Bruksvilkår', 'bruksvilkar', 'Bruksvilkårene for nettstedet: tilgang til tjenesten, rettigheter og plikter for hver part, immaterielle rettigheter og ansvar.'],
            'terms-of-sales' => ['Salgsvilkår', 'salgsvilkar', 'Salgsvilkårene: bestilling, priser, betaling, levering, angrerett og garantier som gjelder for kjøp på dette nettstedet.'],
            'cookies' => ['Bruk av informasjonskapsler', 'bruk-av-informasjonskapsler', 'Hvilke informasjonskapsler nettstedet setter, hva de brukes til, hvor lenge de lagres, og hvordan du godtar, avslår eller endrer valget ditt.'],
            'copyright' => ['Opphavsrett', 'opphavsrett', 'Vilkårene for gjenbruk av innholdet på dette nettstedet: tekster, bilder og dokumenter, opphavsrett og hvordan du ber om tillatelse.'],
            'photo-licence' => ['Lisens for bildene', 'lisens-for-bildene', 'Hvordan bildene i galleriene kan brukes: alle rettigheter forbeholdt eller Creative Commons-lisens, kreditering, forespørsel om lisens og trykk.'],
            'register' => ['Opprett en konto', 'opprett-en-konto', 'Opprett kontoen din på et øyeblikk for å få tilgang til ditt personlige område og følge henvendelsene dine.'],
            'reset_password_request' => ['Glemt passord', 'glemt-passord', 'Har du glemt passordet? Oppgi e-postadressen din for å få en lenke til tilbakestilling og komme inn på kontoen din igjen.'],
            'contact' => ['Kontakt', 'kontakt', 'Et skjema for å skrive til oss: spørsmål, forespørsel om informasjon eller pristilbud. Vi svarer deg så raskt som mulig.'],
        ],
        'sv' => [
            'home' => ['Startsida', 'home'],
            'legal-notice' => ['Juridisk information', 'juridisk-information', 'Webbplatsens juridiska information: utgivare, ansvarig utgivare, webbhotell och kontaktuppgifter, i enlighet med gällande regler.'],
            'privacy-policy' => ['Integritetspolicy', 'integritetspolicy', 'Hur dina personuppgifter samlas in, används och lagras, och hur du utövar din rätt till tillgång, rättelse och radering.'],
            'data-security' => ['Datasäkerhet', 'datasakerhet', 'Åtgärderna som skyddar dina uppgifter på webbplatsen: inloggning, lösenord, säkerhetskopior, uppdateringar och hur du rapporterar en säkerhetsbrist.'],
            'terms-of-use' => ['Allmänna användarvillkor', 'allmanna-anvandarvillkor', 'Webbplatsens allmänna användarvillkor: åtkomst till tjänsten, allas rättigheter och skyldigheter, immateriella rättigheter och ansvar.'],
            'terms-of-sales' => ['Allmänna försäljningsvillkor', 'allmanna-forsaljningsvillkor', 'De allmänna försäljningsvillkoren: beställning, priser, betalning, leverans, ångerrätt och garantier som gäller för köp på webbplatsen.'],
            'cookies' => ['Användning av cookies', 'anvandning-av-cookies', 'Vilka cookies webbplatsen lagrar, vad de används till, hur länge de sparas och hur du godkänner, nekar eller ändrar ditt val.'],
            'copyright' => ['Upphovsrätt', 'upphovsratt', 'Villkoren för att återanvända webbplatsens innehåll: texter, bilder och dokument, upphovsrätt och hur du begär tillstånd.'],
            'photo-licence' => ['Fotolicens', 'fotolicens', 'Hur galleriernas foton får användas: med ensamrätt eller Creative Commons-licens, angivande av upphovsperson, begäran om licens och fototryck.'],
            'register' => ['Skapa ett konto', 'skapa-ett-konto', 'Skapa ditt konto på några ögonblick för att komma åt dina personliga sidor och följa dina ärenden.'],
            'reset_password_request' => ['Glömt lösenordet', 'glomt-losenordet', 'Har du glömt lösenordet? Ange din e-postadress så får du en återställningslänk och kan komma åt ditt konto igen.'],
            'contact' => ['Kontakt', 'kontakt', 'Ett formulär för att skriva till oss: fråga, begäran om information eller offert. Vi svarar dig så snart som möjligt.'],
        ],
        'nl' => [
            'home' => ['Startpagina', 'home'],
            'legal-notice' => ['Juridische informatie', 'juridische-informatie', 'Juridische informatie over de site: uitgever, verantwoordelijke voor de publicatie, hostingprovider en contactgegevens, volgens de geldende regels.'],
            'privacy-policy' => ['Privacybeleid', 'privacybeleid', 'Hoe uw persoonsgegevens worden verzameld, gebruikt en bewaard, en hoe u uw rechten op inzage, rectificatie en verwijdering uitoefent.'],
            'data-security' => ['Gegevensbeveiliging', 'gegevensbeveiliging', 'De maatregelen die uw gegevens op deze site beschermen: verbinding, wachtwoorden, back-ups, updates, en hoe u een beveiligingslek meldt.'],
            'terms-of-use' => ['Algemene gebruiksvoorwaarden', 'algemene-gebruiksvoorwaarden', 'De algemene gebruiksvoorwaarden van de site: toegang tot de dienst, rechten en plichten van iedereen, intellectuele eigendom en aansprakelijkheid.'],
            'terms-of-sales' => ['Algemene verkoopvoorwaarden', 'algemene-verkoopvoorwaarden', 'De algemene verkoopvoorwaarden: bestelling, prijs, betaling, levering, herroepingsrecht en garanties voor aankopen op deze site.'],
            'cookies' => ['Gebruik van cookies', 'gebruik-van-cookies', 'Welke cookies deze site plaatst, waarvoor ze dienen, hoelang ze worden bewaard, en hoe u ze accepteert, weigert of uw keuze wijzigt.'],
            'copyright' => ['Copyright', 'copyright', 'De voorwaarden voor hergebruik van de inhoud van deze site: teksten, afbeeldingen en documenten, auteursrecht en hoe u toestemming vraagt.'],
            'photo-licence' => ['Licentie van de foto’s', 'licentie-van-de-fotos', 'Hoe u de foto’s van de galerijen mag gebruiken: alle rechten voorbehouden of Creative Commons, naamsvermelding, licentie aanvragen en afdrukken.'],
            'register' => ['Account aanmaken', 'account-aanmaken', 'Maak in enkele ogenblikken uw account aan om uw persoonlijke omgeving te openen en uw aanvragen te volgen.'],
            'reset_password_request' => ['Wachtwoord vergeten', 'wachtwoord-vergeten', 'Wachtwoord vergeten? Geef uw e-mailadres op om een herstellink te ontvangen en weer toegang tot uw account te krijgen.'],
            'contact' => ['Contact', 'contact', 'Een formulier om ons te schrijven: een vraag, een verzoek om informatie of een offerte. We antwoorden u zo snel mogelijk.'],
        ],
        'de' => [
            'home' => ['Startseite', 'home'],
            'legal-notice' => ['Impressum', 'impressum', 'Impressum der Website: Herausgeber, Verantwortlicher für die Veröffentlichung, Hosting-Anbieter und Kontaktdaten gemäß den geltenden Vorschriften.'],
            'privacy-policy' => ['Datenschutzerklärung', 'datenschutzerklaerung', 'Wie Ihre personenbezogenen Daten erhoben, verwendet und gespeichert werden und wie Sie Ihr Recht auf Auskunft, Berichtigung und Löschung ausüben.'],
            'data-security' => ['Datensicherheit', 'datensicherheit', 'Die Maßnahmen zum Schutz Ihrer Daten auf dieser Website: Anmeldung, Passwörter, Backups, Updates und wie Sie eine Schwachstelle melden.'],
            'terms-of-use' => ['Allgemeine Nutzungsbedingungen', 'allgemeine-nutzungsbedingungen', 'Die Allgemeinen Nutzungsbedingungen der Website: Zugang zum Dienst, Rechte und Pflichten aller Beteiligten, geistiges Eigentum und Haftung.'],
            'terms-of-sales' => ['Allgemeine Verkaufsbedingungen', 'allgemeine-verkaufsbedingungen', 'Die Allgemeinen Verkaufsbedingungen: Bestellung, Preise, Zahlung, Lieferung, Widerrufsrecht und Gewährleistung für Käufe auf dieser Website.'],
            'cookies' => ['Verwendung von Cookies', 'verwendung-von-cookies', 'Welche Cookies diese Website setzt, wozu sie dienen, wie lange sie gespeichert werden und wie Sie Ihre Wahl treffen oder ändern.'],
            'copyright' => ['Copyright', 'copyright', 'Die Bedingungen für die Weiterverwendung der Inhalte dieser Website: Texte, Bilder und Dokumente, Urheberrecht und Antrag auf Genehmigung.'],
            'photo-licence' => ['Fotolizenz', 'fotolizenz', 'Wie die Fotos der Galerien genutzt werden dürfen: alle Rechte vorbehalten oder Creative Commons, Urhebernennung, Lizenzanfrage und Abzüge.'],
            'register' => ['Konto erstellen', 'konto-erstellen', 'Erstellen Sie in wenigen Augenblicken Ihr Konto, um auf Ihren persönlichen Bereich zuzugreifen und Ihre Anfragen zu verfolgen.'],
            'reset_password_request' => ['Passwort vergessen', 'passwort-vergessen', 'Passwort vergessen? Geben Sie Ihre E-Mail-Adresse an, um einen Link zum Zurücksetzen zu erhalten und wieder Zugang zu Ihrem Konto zu haben.'],
            'contact' => ['Kontakt', 'kontakt', 'Ein Formular, um uns zu schreiben: Fragen, Informations- oder Angebotsanfragen. Wir antworten Ihnen so schnell wie möglich.'],
        ],
        'fi' => [
            'home' => ['Etusivu', 'home'],
            'legal-notice' => ['Oikeudelliset tiedot', 'oikeudelliset-tiedot', 'Sivuston oikeudelliset tiedot: julkaisija, vastaava julkaisija, palvelintilan tarjoaja ja yhteystiedot voimassa olevien säännösten mukaisesti.'],
            'privacy-policy' => ['Tietosuojaseloste', 'tietosuojaseloste', 'Miten henkilötietojasi kerätään, käytetään ja säilytetään ja miten voit käyttää oikeuttasi saada pääsy tietoihin, oikaista ne ja poistaa ne.'],
            'data-security' => ['Tietoturva', 'tietoturva', 'Miten tietosi suojataan tällä sivustolla: kirjautuminen, salasanat, varmuuskopiot, päivitykset ja haavoittuvuudesta ilmoittaminen.'],
            'terms-of-use' => ['Käyttöehdot', 'kayttoehdot', 'Sivuston käyttöehdot: palvelun käyttö, kunkin oikeudet ja velvollisuudet, immateriaalioikeudet ja vastuut.'],
            'terms-of-sales' => ['Yleiset myyntiehdot', 'yleiset-myyntiehdot', 'Yleiset myyntiehdot: tilaus, hinnat, maksaminen, toimitus, peruuttamisoikeus ja tämän sivuston ostoksiin sovellettavat takuut.'],
            'cookies' => ['Evästeiden käyttö', 'evasteiden-kaytto', 'Mitä evästeitä tämä sivusto tallentaa, mihin niitä käytetään, kauanko ne säilyvät ja miten voit hyväksyä tai hylätä ne tai muuttaa valintaasi.'],
            'copyright' => ['Tekijänoikeudet', 'tekijanoikeudet', 'Tämän sivuston sisältöjen uudelleenkäytön ehdot: tekstit, kuvat ja asiakirjat, tekijänoikeudet ja luvan pyytäminen.'],
            'photo-licence' => ['Valokuvien lisenssi', 'valokuvien-lisenssi', 'Miten gallerioiden kuvia saa käyttää: kaikki oikeudet pidätetään tai Creative Commons -lisenssi, tekijän mainitseminen, lisenssin pyytäminen ja vedokset.'],
            'register' => ['Luo tili', 'luo-tili', 'Luo tili hetkessä, niin pääset omaan tilaasi ja voit seurata pyyntöjäsi.'],
            'reset_password_request' => ['Unohtuiko salasana?', 'unohtuiko-salasana', 'Unohtuiko salasana? Anna sähköpostiosoitteesi, niin saat palautuslinkin ja pääset taas tilillesi.'],
            'contact' => ['Yhteystiedot', 'yhteystiedot', 'Kirjoita meille lomakkeella: kysymys, tietopyyntö tai tarjouspyyntö. Vastaamme mahdollisimman pian.'],
        ],
        'da' => [
            'home' => ['Forside', 'home'],
            'legal-notice' => ['Juridiske oplysninger', 'juridiske-oplysninger', 'Webstedets juridiske oplysninger: udgiver, ansvarshavende udgiver, host og kontaktoplysninger i overensstemmelse med gældende regler.'],
            'privacy-policy' => ['Privatlivspolitik', 'privatlivspolitik', 'Hvordan dine personoplysninger indsamles, bruges og opbevares, og hvordan du udøver din ret til indsigt, berigtigelse og sletning.'],
            'data-security' => ['Datasikkerhed', 'datasikkerhed', 'Sådan beskyttes dine data på dette websted: login, adgangskoder, sikkerhedskopier, opdateringer, og hvordan du melder en sårbarhed.'],
            'terms-of-use' => ['Brugsvilkår', 'brugsvilkar', 'Webstedets brugsvilkår: adgang til tjenesten, hver parts rettigheder og pligter, immaterielle rettigheder og ansvar.'],
            'terms-of-sales' => ['Handelsbetingelser', 'handelsbetingelser', 'Handelsbetingelserne: ordre, priser, betaling, levering, fortrydelsesret og de garantier, der gælder for køb på dette websted.'],
            'cookies' => ['Brug af cookies', 'brug-af-cookies', 'Hvilke cookies dette websted sætter, hvad de bruges til, hvor længe de gemmes, og hvordan du accepterer, afviser eller ændrer dit valg.'],
            'copyright' => ['Ophavsret', 'ophavsret', 'Vilkårene for genbrug af indholdet på dette websted: tekster, billeder og dokumenter, ophavsret, og hvordan du beder om tilladelse.'],
            'photo-licence' => ['Fotolicens', 'fotolicens', 'Hvordan galleriernes fotos må bruges: alle rettigheder forbeholdes eller Creative Commons-licens, kreditering, anmodning om licens og print.'],
            'register' => ['Opret en konto', 'opret-en-konto', 'Opret din konto på få øjeblikke for at få adgang til dit personlige område og følge dine henvendelser.'],
            'reset_password_request' => ['Glemt adgangskode', 'glemt-adgangskode', 'Har du glemt din adgangskode? Angiv din e-mailadresse for at få et link til nulstilling og igen få adgang til din konto.'],
            'contact' => ['Kontakt', 'kontakt', 'En formular til at skrive til os: spørgsmål, ønske om oplysninger eller et tilbud. Vi svarer dig hurtigst muligt.'],
        ],
        'pl' => [
            'home' => ['Strona główna', 'home'],
            'legal-notice' => ['Nota prawna', 'nota-prawna', 'Nota prawna witryny: wydawca, osoba odpowiedzialna za publikację, firma hostingowa i dane kontaktowe, zgodnie z obowiązującymi przepisami.'],
            'privacy-policy' => ['Polityka prywatności', 'polityka-prywatnosci', 'Jak zbieramy, wykorzystujemy i przechowujemy Twoje dane osobowe oraz jak skorzystać z prawa dostępu, sprostowania i usunięcia.'],
            'data-security' => ['Bezpieczeństwo danych', 'bezpieczenstwo-danych', 'Środki chroniące Twoje dane w tej witrynie: logowanie, hasła, kopie zapasowe, aktualizacje oraz sposób zgłaszania luk w zabezpieczeniach.'],
            'terms-of-use' => ['Regulamin', 'regulamin', 'Regulamin witryny: dostęp do usługi, prawa i obowiązki każdej ze stron, własność intelektualna i odpowiedzialność.'],
            'terms-of-sales' => ['Ogólne warunki sprzedaży', 'ogolne-warunki-sprzedazy', 'Ogólne warunki sprzedaży: zamówienie, ceny, płatność, dostawa, prawo odstąpienia od umowy i gwarancje dotyczące zakupów w tej witrynie.'],
            'cookies' => ['Korzystanie z plików cookie', 'korzystanie-z-plikow-cookie', 'Jakie pliki cookie zapisuje ta witryna, do czego służą, jak długo są przechowywane oraz jak zaakceptować, odrzucić lub zmienić swój wybór.'],
            'copyright' => ['Copyright', 'copyright', 'Warunki ponownego wykorzystania treści tej witryny: teksty, obrazy i dokumenty, prawa autorskie oraz sposób uzyskania zgody.'],
            'photo-licence' => ['Licencja na zdjęcia', 'licencja-na-zdjecia', 'Jak można korzystać ze zdjęć z galerii: wszelkie prawa zastrzeżone lub licencja Creative Commons, podanie autora, wniosek o licencję i odbitki.'],
            'register' => ['Utwórz konto', 'utworz-konto', 'Utwórz konto w kilka chwil, aby uzyskać dostęp do swojej strefy i śledzić swoje zgłoszenia.'],
            'reset_password_request' => ['Nie pamiętam hasła', 'nie-pamietam-hasla', 'Nie pamiętasz hasła? Podaj swój adres e-mail, aby otrzymać link do resetowania i odzyskać dostęp do konta.'],
            'contact' => ['Kontakt', 'kontakt', 'Formularz kontaktowy: pytanie, prośba o informacje lub wycenę. Odpowiadamy najszybciej, jak to możliwe.'],
        ],
        'el' => [
            'home' => ['Αρχική', 'home'],
            'legal-notice' => ['Νομικές πληροφορίες', 'nomikes-plirofories', 'Νομικές πληροφορίες του ιστότοπου: εκδότης, υπεύθυνος δημοσίευσης, πάροχος φιλοξενίας και στοιχεία επικοινωνίας, σύμφωνα με την ισχύουσα νομοθεσία.'],
            'privacy-policy' => ['Πολιτική απορρήτου', 'politiki-aporritou', 'Πώς συλλέγονται, χρησιμοποιούνται και διατηρούνται τα προσωπικά σας δεδομένα και πώς ασκείτε τα δικαιώματα πρόσβασης, διόρθωσης και διαγραφής.'],
            'data-security' => ['Ασφάλεια δεδομένων', 'asfalia-dhedhomenon', 'Τα μέτρα που προστατεύουν τα δεδομένα σας εδώ: σύνδεση, κωδικοί πρόσβασης, αντίγραφα ασφαλείας, ενημερώσεις, και πώς αναφέρετε μια ευπάθεια.'],
            'terms-of-use' => ['Όροι χρήσης', 'oroi-khrisis', 'Οι όροι χρήσης του ιστότοπου: πρόσβαση στην υπηρεσία, δικαιώματα και υποχρεώσεις κάθε πλευράς, πνευματική ιδιοκτησία και ευθύνες.'],
            'terms-of-sales' => ['Γενικοί όροι πώλησης', 'yenikoi-oroi-polisis', 'Οι γενικοί όροι πώλησης: παραγγελία, τιμές, πληρωμή, παράδοση, δικαίωμα υπαναχώρησης και εγγυήσεις για τις αγορές σε αυτόν τον ιστότοπο.'],
            'cookies' => ['Χρήση των cookies', 'khrisi-ton-cookies', 'Ποια cookies χρησιμοποιεί αυτός ο ιστότοπος, σε τι χρησιμεύουν, πόσο διατηρούνται και πώς αποδέχεστε, απορρίπτετε ή αλλάζετε την επιλογή σας.'],
            'copyright' => ['Πνευματικά δικαιώματα', 'pnevmatika-dhikaiomata', 'Οι όροι για την περαιτέρω χρήση του περιεχομένου του ιστότοπου: κείμενα, εικόνες και έγγραφα, πνευματικά δικαιώματα και αίτηση άδειας.'],
            'photo-licence' => ['Άδεια χρήσης φωτογραφιών', 'adhia-khrisis-fotografion', 'Πώς χρησιμοποιούνται οι φωτογραφίες: με επιφύλαξη παντός δικαιώματος ή άδεια Creative Commons, αναφορά του δημιουργού, αίτηση άδειας, εκτυπώσεις.'],
            'register' => ['Δημιουργία λογαριασμού', 'dhimiouryia-logariasmou', 'Δημιουργήστε τον λογαριασμό σας σε λίγα λεπτά, για να έχετε πρόσβαση στον προσωπικό σας χώρο και να παρακολουθείτε τα αιτήματά σας.'],
            'reset_password_request' => ['Ξεχασμένος κωδικός πρόσβασης', 'xekhasmenos-kodhikos-prosvasis', 'Ξεχάσατε τον κωδικό πρόσβασης; Δώστε το email σας για να λάβετε έναν σύνδεσμο επαναφοράς και να αποκτήσετε ξανά πρόσβαση στον λογαριασμό σας.'],
            'contact' => ['Επικοινωνία', 'epikoinonia', 'Μια φόρμα για να μας γράψετε: ερώτηση, αίτημα για πληροφορίες ή για προσφορά. Σας απαντάμε το συντομότερο δυνατό.'],
        ],
        'cs' => [
            'home' => ['Domů', 'home'],
            'legal-notice' => ['Právní informace', 'pravni-informace', 'Právní informace o webu: vydavatel, osoba odpovědná za obsah, poskytovatel hostingu a kontaktní údaje v souladu s platnými předpisy.'],
            'privacy-policy' => ['Zásady ochrany osobních údajů', 'zasady-ochrany-osobnich-udaju', 'Jak se vaše osobní údaje shromažďují, používají a uchovávají a jak uplatnit svá práva na přístup, opravu a výmaz.'],
            'data-security' => ['Zabezpečení údajů', 'zabezpeceni-udaju', 'Opatření na ochranu vašich údajů na tomto webu: připojení, hesla, zálohy, aktualizace a postup, jak nahlásit bezpečnostní chybu.'],
            'terms-of-use' => ['Podmínky používání', 'podminky-pouzivani', 'Podmínky používání webu: přístup ke službě, práva a povinnosti obou stran, duševní vlastnictví a odpovědnost.'],
            'terms-of-sales' => ['Všeobecné obchodní podmínky', 'vseobecne-obchodni-podminky', 'Všeobecné obchodní podmínky: objednávka, ceny, platba, doručení, právo na odstoupení od smlouvy a záruky pro nákupy na tomto webu.'],
            'cookies' => ['Používání cookies', 'pouzivani-cookies', 'Které soubory cookie tento web ukládá, k čemu slouží, jak dlouho se uchovávají a jak je přijmout, odmítnout nebo svou volbu změnit.'],
            'copyright' => ['Copyright', 'copyright', 'Podmínky dalšího použití obsahu tohoto webu: texty, obrázky a dokumenty, autorská práva a postup, jak požádat o svolení.'],
            'photo-licence' => ['Licence fotografií', 'licence-fotografii', 'Jak lze používat fotografie z galerií: všechna práva vyhrazena nebo licence Creative Commons, uvedení autora, žádost o licenci a výtisky.'],
            'register' => ['Vytvořit účet', 'vytvorit-ucet', 'Vytvořte si během chvilky účet, získejte přístup do svého osobního prostoru a sledujte své žádosti.'],
            'reset_password_request' => ['Zapomenuté heslo', 'zapomenute-heslo', 'Zapomněli jste heslo? Zadejte svou e-mailovou adresu, pošleme vám odkaz pro obnovení a ke svému účtu se znovu dostanete.'],
            'contact' => ['Kontakt', 'kontakt', 'Formulář, kterým nám můžete napsat: dotaz, žádost o informace nebo cenovou nabídku. Odpovíme vám co nejdříve.'],
        ],
        'hu' => [
            'home' => ['Kezdőlap', 'home'],
            'legal-notice' => ['Impresszum', 'impresszum', 'A webhely impresszuma: kiadó, a közzétételért felelős személy, tárhelyszolgáltató és kapcsolattartási adatok, a hatályos jogszabályoknak megfelelően.'],
            'privacy-policy' => ['Adatvédelmi tájékoztató', 'adatvedelmi-tajekoztato', 'Hogyan gyűjtjük, használjuk és őrizzük meg a személyes adatait, és hogyan gyakorolhatja a hozzáféréshez, helyesbítéshez és törléshez való jogát.'],
            'data-security' => ['Adatbiztonság', 'adatbiztonsag', 'Az adatait védő intézkedések ezen a webhelyen: kapcsolat, jelszavak, biztonsági mentések, frissítések, és hogyan jelenthet be egy sebezhetőséget.'],
            'terms-of-use' => ['Felhasználási feltételek', 'felhasznalasi-feltetelek', 'A webhely felhasználási feltételei: hozzáférés a szolgáltatáshoz, a felek jogai és kötelezettségei, szellemi tulajdon és felelősség.'],
            'terms-of-sales' => ['Általános szerződési feltételek', 'altalanos-szerzodesi-feltetelek', 'Az általános szerződési feltételek: rendelés, árak, fizetés, szállítás, elállási jog és az ezen a webhelyen vásárolt termékekre vonatkozó jótállás.'],
            'cookies' => ['Cookie-k használata', 'cookie-k-hasznalata', 'Milyen cookie-kat helyez el ez a webhely, mire szolgálnak, meddig őrizzük meg őket, és hogyan fogadhatja el, utasíthatja el vagy módosíthatja a választását.'],
            'copyright' => ['Szerzői jog', 'szerzoi-jog', 'A webhely tartalmainak újrafelhasználási feltételei: szövegek, képek és dokumentumok, szerzői jog, és az engedélykérés menete.'],
            'photo-licence' => ['A fényképek licence', 'a-fenykepek-licence', 'Hogyan használhatók a galériák fényképei: minden jog fenntartva vagy Creative Commons-licenc, a szerző feltüntetése, licenc kérése és nyomatok.'],
            'register' => ['Fiók létrehozása', 'fiok-letrehozasa', 'Hozza létre a fiókját néhány pillanat alatt, hogy elérje személyes felületét, és nyomon követhesse a kéréseit.'],
            'reset_password_request' => ['Elfelejtett jelszó', 'elfelejtett-jelszo', 'Elfelejtette a jelszavát? Adja meg az e-mail-címét, és küldünk egy visszaállítási linket, amellyel újra hozzáférhet a fiókjához.'],
            'contact' => ['Kapcsolat', 'kapcsolat', 'Űrlap, amelyen írhat nekünk: kérdés, tájékoztatás vagy árajánlat kérése. A lehető leghamarabb válaszolunk.'],
        ],
        'ro' => [
            'home' => ['Acasă', 'home'],
            'legal-notice' => ['Mențiuni legale', 'mentiuni-legale', 'Mențiunile legale ale site-ului: operatorul, directorul publicației, furnizorul de găzduire și datele de contact, conform reglementărilor în vigoare.'],
            'privacy-policy' => ['Politica de confidențialitate', 'politica-de-confidentialitate', 'Cum sunt colectate, folosite și păstrate datele dumneavoastră personale și cum vă exercitați drepturile de acces, rectificare și ștergere.'],
            'data-security' => ['Securitatea datelor', 'securitatea-datelor', 'Măsurile care vă protejează datele pe acest site: conectare, parole, copii de rezervă, actualizări și cum puteți semnala o vulnerabilitate.'],
            'terms-of-use' => ['Condiții generale de utilizare', 'conditii-generale-de-utilizare', 'Condițiile generale de utilizare ale site-ului: accesul la serviciu, drepturile și obligațiile fiecăruia, proprietatea intelectuală și răspunderea.'],
            'terms-of-sales' => ['Condiții generale de vânzare', 'conditii-generale-de-vanzare', 'Condițiile generale de vânzare: comandă, prețuri, plată, livrare, drept de retragere și garanții aplicabile achizițiilor de pe acest site.'],
            'cookies' => ['Utilizarea cookie-urilor', 'utilizarea-cookie-urilor', 'Ce cookie-uri plasează acest site, la ce folosesc, cât timp sunt păstrate și cum puteți accepta, refuza sau modifica alegerea făcută.'],
            'copyright' => ['Drepturi de autor', 'drepturi-de-autor', 'Condițiile de reutilizare a conținuturilor acestui site: texte, imagini și documente, drepturi de autor și cum se cere o autorizație.'],
            'photo-licence' => ['Licența fotografiilor', 'licenta-fotografiilor', 'Cum pot fi folosite fotografiile din galerii: toate drepturile rezervate sau licență Creative Commons, menționarea autorului, cererea unei licențe și printuri.'],
            'register' => ['Creează un cont', 'creeaza-un-cont', 'Creați-vă contul în câteva clipe pentru a accesa spațiul personal și a vă urmări solicitările.'],
            'reset_password_request' => ['Parolă uitată', 'parola-uitata', 'Ați uitat parola? Indicați adresa de e-mail pentru a primi un link de resetare și a vă recăpăta accesul la cont.'],
            'contact' => ['Contact', 'contact', 'Un formular pentru a ne scrie: întrebare, cerere de informații sau de ofertă de preț. Vă răspundem în cel mai scurt timp.'],
        ],
        'sk' => [
            'home' => ['Domov', 'home'],
            'legal-notice' => ['Právne informácie', 'pravne-informacie', 'Právne informácie o webe: vydavateľ, osoba zodpovedná za obsah, poskytovateľ hostingu a kontaktné údaje v súlade s platnými predpismi.'],
            'privacy-policy' => ['Zásady ochrany osobných údajov', 'zasady-ochrany-osobnych-udajov', 'Ako sa vaše osobné údaje zhromažďujú, používajú a uchovávajú a ako si uplatniť právo na prístup, opravu a vymazanie.'],
            'data-security' => ['Bezpečnosť údajov', 'bezpecnost-udajov', 'Opatrenia na ochranu vašich údajov na tomto webe: pripojenie, heslá, zálohy, aktualizácie a spôsob, ako nahlásiť zraniteľnosť.'],
            'terms-of-use' => ['Podmienky používania', 'podmienky-pouzivania', 'Podmienky používania webu: prístup k službe, práva a povinnosti každej strany, duševné vlastníctvo a zodpovednosť.'],
            'terms-of-sales' => ['Všeobecné obchodné podmienky', 'vseobecne-obchodne-podmienky', 'Všeobecné obchodné podmienky: objednávka, ceny, platba, dodanie, právo na odstúpenie od zmluvy a záruky pri nákupoch na tomto webe.'],
            'cookies' => ['Používanie súborov cookie', 'pouzivanie-suborov-cookie', 'Aké súbory cookie tento web ukladá, na čo slúžia, ako dlho sa uchovávajú a ako ich prijať, odmietnuť alebo zmeniť svoju voľbu.'],
            'copyright' => ['Autorské práva', 'autorske-prava', 'Podmienky opätovného použitia obsahu tohto webu: texty, obrázky a dokumenty, autorské práva a postup, ako požiadať o povolenie.'],
            'photo-licence' => ['Licencia na fotografie', 'licencia-na-fotografie', 'Ako možno používať fotografie z galérií: všetky práva vyhradené alebo licencia Creative Commons, uvedenie autora, žiadosť o licenciu a tlač.'],
            'register' => ['Vytvoriť účet', 'vytvorit-ucet', 'Vytvorte si za pár okamihov účet a získajte prístup do svojho osobného priestoru aj prehľad o svojich žiadostiach.'],
            'reset_password_request' => ['Zabudnuté heslo', 'zabudnute-heslo', 'Zabudli ste heslo? Zadajte svoju e-mailovú adresu, pošleme vám odkaz na jeho obnovenie a znova získate prístup k účtu.'],
            'contact' => ['Kontakt', 'kontakt', 'Formulár, ktorým nám môžete napísať: otázka, žiadosť o informácie alebo o cenovú ponuku. Odpovieme vám čo najskôr.'],
        ],
        'bg' => [
            'home' => ['Начало', 'home'],
            'legal-notice' => ['Правна информация', 'pravna-informatsiya', 'Правна информация за сайта: издател, отговорен редактор, доставчик на хостинг и данни за контакт съгласно действащата нормативна уредба.'],
            'privacy-policy' => ['Политика за поверителност', 'politika-za-poveritelnost', 'Как личните ви данни се събират, използват и съхраняват и как да упражните правата си на достъп, коригиране и изтриване.'],
            'data-security' => ['Сигурност на данните', 'sigurnost-na-dannite', 'Мерките за защита на данните ви в този сайт: връзка, пароли, резервни копия, обновявания, както и как да съобщите за уязвимост.'],
            'terms-of-use' => ['Общи условия за ползване', 'obshti-usloviya-za-polzvane', 'Общите условия за ползване на сайта: достъп до услугата, права и задължения на всяка страна, интелектуална собственост и отговорност.'],
            'terms-of-sales' => ['Общи условия за продажба', 'obshti-usloviya-za-prodazhba', 'Общите условия за продажба: поръчка, цени, плащане, доставка, право на отказ и гаранции, приложими за покупките в този сайт.'],
            'cookies' => ['Използване на бисквитки', 'izpolzvane-na-biskvitki', 'Какви бисквитки използва този сайт, за какво служат, колко дълго се съхраняват и как да ги приемете, откажете или да промените избора си.'],
            'copyright' => ['Copyright', 'copyright', 'Условията за повторно използване на съдържанието на този сайт: текстове, изображения и документи, авторски права и как да поискате разрешение.'],
            'photo-licence' => ['Лиценз за снимките', 'litsenz-za-snimkite', 'Как могат да се използват снимките от галериите: всички права запазени или лиценз Creative Commons, посочване на автора, заявка за лиценз и отпечатъци.'],
            'register' => ['Създаване на акаунт', 'suzdavane-na-akaunt', 'Създайте акаунта си за няколко мига, за да получите достъп до личното си пространство и да следите заявките си.'],
            'reset_password_request' => ['Забравена парола', 'zabravena-parola', 'Забравихте паролата си? Посочете имейл адреса си, за да получите линк за задаване на нова парола и отново да влизате в акаунта си.'],
            'contact' => ['Контакт', 'kontakt', 'Формуляр, чрез който да ни пишете: въпрос, искане за информация или за оферта. Ще ви отговорим възможно най-скоро.'],
        ],
        'hr' => [
            'home' => ['Početna', 'home'],
            'legal-notice' => ['Pravne informacije', 'pravne-informacije', 'Pravne informacije o web-mjestu: izdavač, odgovorna osoba za objavu, pružatelj usluge hostinga i podaci za kontakt, u skladu s važećim propisima.'],
            'privacy-policy' => ['Pravila o privatnosti', 'pravila-o-privatnosti', 'Kako se vaši osobni podaci prikupljaju, upotrebljavaju i čuvaju te kako ostvariti pravo na pristup, ispravak i brisanje.'],
            'data-security' => ['Sigurnost podataka', 'sigurnost-podataka', 'Mjere zaštite vaših podataka na ovom web-mjestu: prijava, lozinke, sigurnosne kopije, ažuriranja i način prijave sigurnosnog propusta.'],
            'terms-of-use' => ['Uvjeti korištenja', 'uvjeti-koristenja', 'Uvjeti korištenja web-mjesta: pristup usluzi, prava i obveze svake strane, intelektualno vlasništvo i odgovornosti.'],
            'terms-of-sales' => ['Opći uvjeti prodaje', 'opci-uvjeti-prodaje', 'Opći uvjeti prodaje: narudžba, cijene, plaćanje, dostava, pravo odustajanja i jamstva za kupnje na ovom web-mjestu.'],
            'cookies' => ['Upotreba kolačića', 'upotreba-kolacica', 'Koje kolačiće ovo web-mjesto postavlja, čemu služe, koliko se dugo čuvaju i kako ih prihvatiti, odbiti ili promijeniti svoj odabir.'],
            'copyright' => ['Copyright', 'copyright', 'Uvjeti ponovne upotrebe sadržaja ovog web-mjesta: tekstovi, slike i dokumenti, autorska prava i postupak traženja odobrenja.'],
            'photo-licence' => ['Licencija za fotografije', 'licencija-za-fotografije', 'Kako se smiju upotrebljavati fotografije iz galerija: sva prava pridržana ili licencija Creative Commons, navođenje autora, traženje licencije i otisci.'],
            'register' => ['Izradi račun', 'izradi-racun', 'Izradite račun u nekoliko trenutaka kako biste pristupili svojem osobnom prostoru i pratili svoje zahtjeve.'],
            'reset_password_request' => ['Zaboravljena lozinka', 'zaboravljena-lozinka', 'Zaboravili ste lozinku? Navedite svoju adresu e-pošte, primite poveznicu za ponovno postavljanje i vratite pristup svojem računu.'],
            'contact' => ['Kontakt', 'kontakt', 'Obrazac putem kojeg nam možete pisati: pitanje, upit za informacije ili ponudu. Odgovaramo u najkraćem mogućem roku.'],
        ],
        'sl' => [
            'home' => ['Domov', 'home'],
            'legal-notice' => ['Pravno obvestilo', 'pravno-obvestilo', 'Pravno obvestilo spletnega mesta: izdajatelj, odgovorna oseba za objavo, ponudnik gostovanja in kontaktni podatki v skladu z veljavnimi predpisi.'],
            'privacy-policy' => ['Politika zasebnosti', 'politika-zasebnosti', 'Kako se vaši osebni podatki zbirajo, uporabljajo in hranijo ter kako uveljavljate pravice do dostopa, popravka in izbrisa.'],
            'data-security' => ['Varnost podatkov', 'varnost-podatkov', 'Ukrepi za zaščito vaših podatkov na tem spletnem mestu: povezava, gesla, varnostne kopije, posodobitve in kako prijaviti ranljivost.'],
            'terms-of-use' => ['Pogoji uporabe', 'pogoji-uporabe', 'Pogoji uporabe spletnega mesta: dostop do storitve, pravice in obveznosti vsake strani, intelektualna lastnina in odgovornost.'],
            'terms-of-sales' => ['Splošni pogoji prodaje', 'splosni-pogoji-prodaje', 'Splošni pogoji prodaje: naročilo, cene, plačilo, dostava, pravica do odstopa in jamstva za nakupe na tem spletnem mestu.'],
            'cookies' => ['Uporaba piškotkov', 'uporaba-piskotkov', 'Katere piškotke uporablja to spletno mesto, čemu služijo, kako dolgo se hranijo ter kako jih sprejmete, zavrnete ali spremenite svojo izbiro.'],
            'copyright' => ['Avtorske pravice', 'avtorske-pravice', 'Pogoji za ponovno uporabo vsebin tega spletnega mesta: besedila, slike in dokumenti, avtorske pravice in kako zaprositi za dovoljenje.'],
            'photo-licence' => ['Licenca za fotografije', 'licenca-za-fotografije', 'Kako se smejo uporabljati fotografije iz galerij: vse pravice pridržane ali licenca Creative Commons, navedba avtorja, prošnja za licenco in odtisi.'],
            'register' => ['Ustvari račun', 'ustvari-racun', 'Ustvarite račun v nekaj trenutkih, dostopajte do svojega osebnega prostora in spremljajte svoje zahteve.'],
            'reset_password_request' => ['Pozabljeno geslo', 'pozabljeno-geslo', 'Ste pozabili geslo? Vnesite svoj e-poštni naslov, da prejmete povezavo za ponastavitev in spet dostopate do svojega računa.'],
            'contact' => ['Stik', 'stik', 'Obrazec, prek katerega nam lahko pišete: vprašanje, prošnja za informacije ali ponudbo. Odgovorimo vam v najkrajšem možnem času.'],
        ],
        'et' => [
            'home' => ['Avaleht', 'home'],
            'legal-notice' => ['Õigusteave', 'oigusteave', 'Saidi õigusteave: väljaandja, vastutav väljaandja, majutusteenuse pakkuja ja kontaktandmed vastavalt kehtivatele õigusaktidele.'],
            'privacy-policy' => ['Privaatsuspoliitika', 'privaatsuspoliitika', 'Kuidas teie isikuandmeid kogutakse, kasutatakse ja säilitatakse ning kuidas kasutada õigust andmetega tutvuda, neid parandada ja kustutada.'],
            'data-security' => ['Andmete turvalisus', 'andmete-turvalisus', 'Meetmed, mis kaitsevad teie andmeid sellel saidil: ühendus, paroolid, varukoopiad, uuendused ja see, kuidas turvaaugust teatada.'],
            'terms-of-use' => ['Kasutustingimused', 'kasutustingimused', 'Saidi kasutustingimused: juurdepääs teenusele, poolte õigused ja kohustused, intellektuaalomand ja vastutus.'],
            'terms-of-sales' => ['Müügitingimused', 'muugitingimused', 'Müügitingimused: tellimine, hinnad, maksmine, kohaletoimetamine, taganemisõigus ja garantiid, mis kehtivad sellel saidil tehtud ostudele.'],
            'cookies' => ['Küpsiste kasutamine', 'kupsiste-kasutamine', 'Milliseid küpsiseid see sait salvestab, milleks need on, kui kaua neid säilitatakse ning kuidas nendega nõustuda, neist keelduda või valikut muuta.'],
            'copyright' => ['Autoriõigus', 'autorioigus', 'Selle saidi sisu taaskasutamise tingimused: tekstid, pildid ja dokumendid, autoriõigus ning kuidas luba küsida.'],
            'photo-licence' => ['Fotode litsents', 'fotode-litsents', 'Kuidas tohib galeriide fotosid kasutada: kõik õigused kaitstud või Creative Commonsi litsents, autori nimetamine, litsentsi taotlemine ja trükid.'],
            'register' => ['Loo konto', 'loo-konto', 'Looge mõne hetkega konto, et pääseda oma isiklikule alale ja jälgida oma päringuid.'],
            'reset_password_request' => ['Unustasite parooli?', 'unustasite-parooli', 'Unustasite parooli? Sisestage oma e-posti aadress, et saada lähtestamislink ja pääseda uuesti oma kontole.'],
            'contact' => ['Kontakt', 'kontakt', 'Vorm meile kirjutamiseks: küsimus, teabe- või hinnapäring. Vastame teile esimesel võimalusel.'],
        ],
        'lv' => [
            'home' => ['Sākums', 'home'],
            'legal-notice' => ['Juridiskā informācija', 'juridiska-informacija', 'Vietnes juridiskā informācija: izdevējs, par publikāciju atbildīgā persona, mitināšanas pakalpojuma sniedzējs un saziņas dati, kā to prasa likums.'],
            'privacy-policy' => ['Privātuma politika', 'privatuma-politika', 'Kā jūsu personas dati tiek vākti, izmantoti un glabāti un kā izmantot tiesības tiem piekļūt, tos labot un dzēst.'],
            'data-security' => ['Datu drošība', 'datu-drosiba', 'Pasākumi jūsu datu aizsardzībai šajā vietnē: savienojums, paroles, dublējumi, atjauninājumi un kā ziņot par ievainojamību.'],
            'terms-of-use' => ['Lietošanas noteikumi', 'lietosanas-noteikumi', 'Vietnes lietošanas noteikumi: piekļuve pakalpojumam, katras puses tiesības un pienākumi, intelektuālais īpašums un atbildība.'],
            'terms-of-sales' => ['Pārdošanas noteikumi', 'pardosanas-noteikumi', 'Pārdošanas noteikumi: pasūtīšana, cenas, maksājums, piegāde, atteikuma tiesības un garantijas pirkumiem šajā vietnē.'],
            'cookies' => ['Sīkdatņu izmantošana', 'sikdatnu-izmantosana', 'Kādas sīkdatnes šī vietne izmanto, kam tās vajadzīgas, cik ilgi tās glabā un kā tās pieņemt, noraidīt vai mainīt izvēli.'],
            'copyright' => ['Autortiesības', 'autortiesibas', 'Šīs vietnes satura atkārtotas izmantošanas nosacījumi: teksti, attēli un dokumenti, autortiesības un kā lūgt atļauju.'],
            'photo-licence' => ['Fotoattēlu licence', 'fotoattelu-licence', 'Kā drīkst izmantot galeriju fotoattēlus: visas tiesības aizsargātas vai Creative Commons licence, autora norāde, licences pieprasīšana un izdrukas.'],
            'register' => ['Izveidot kontu', 'izveidot-kontu', 'Dažos mirkļos izveidojiet kontu, lai piekļūtu savai personiskajai telpai un sekotu saviem pieprasījumiem.'],
            'reset_password_request' => ['Aizmirsta parole', 'aizmirsta-parole', 'Aizmirsāt paroli? Norādiet savu e-pasta adresi, lai saņemtu atiestatīšanas saiti un atgūtu piekļuvi kontam.'],
            'contact' => ['Saziņa', 'sazina', 'Veidlapa, lai mums rakstītu: jautājums, informācijas vai tāmes pieprasījums. Atbildēsim, cik ātri vien iespējams.'],
        ],
        'lt' => [
            'home' => ['Pradžia', 'home'],
            'legal-notice' => ['Teisinė informacija', 'teisine-informacija', 'Svetainės teisinė informacija: leidėjas, už leidybą atsakingas asmuo, prieglobos paslaugų teikėjas ir kontaktai pagal galiojančius teisės aktus.'],
            'privacy-policy' => ['Privatumo politika', 'privatumo-politika', 'Kaip renkami, naudojami ir saugomi jūsų asmens duomenys ir kaip pasinaudoti teise su jais susipažinti, juos ištaisyti ar ištrinti.'],
            'data-security' => ['Duomenų sauga', 'duomenu-sauga', 'Priemonės jūsų duomenims šioje svetainėje apsaugoti: prisijungimas, slaptažodžiai, atsarginės kopijos, naujinimai ir kaip pranešti apie spragą.'],
            'terms-of-use' => ['Naudojimo sąlygos', 'naudojimo-salygos', 'Svetainės naudojimo sąlygos: prieiga prie paslaugos, visų šalių teisės ir pareigos, intelektinė nuosavybė ir atsakomybė.'],
            'terms-of-sales' => ['Pardavimo sąlygos', 'pardavimo-salygos', 'Pardavimo sąlygos: užsakymas, kainos, mokėjimas, pristatymas, teisė atsisakyti sutarties ir pirkiniams šioje svetainėje taikomos garantijos.'],
            'cookies' => ['Slapukų naudojimas', 'slapuku-naudojimas', 'Kokius slapukus įrašo ši svetainė, kam jie skirti, kiek laiko saugomi ir kaip su jais sutikti, jų atsisakyti ar pakeisti savo pasirinkimą.'],
            'copyright' => ['Autorių teisės', 'autoriu-teises', 'Šios svetainės turinio pakartotinio naudojimo sąlygos: tekstai, vaizdai ir dokumentai, autorių teisės ir kaip prašyti leidimo.'],
            'photo-licence' => ['Nuotraukų licencija', 'nuotrauku-licencija', 'Kaip galima naudoti galerijų nuotraukas: visos teisės saugomos arba „Creative Commons“ licencija, autoriaus nurodymas, licencijos prašymas ir atspaudai.'],
            'register' => ['Sukurti paskyrą', 'sukurti-paskyra', 'Per kelias akimirkas susikurkite paskyrą: pasieksite savo asmeninę erdvę ir galėsite sekti savo užklausas.'],
            'reset_password_request' => ['Pamiršote slaptažodį?', 'pamirsote-slaptazodi', 'Pamiršote slaptažodį? Nurodykite savo el. pašto adresą: atsiųsime atkūrimo nuorodą ir vėl galėsite naudotis savo paskyra.'],
            'contact' => ['Kontaktai', 'kontaktai', 'Forma mums parašyti: klausimas, informacijos ar kainos pasiūlymo prašymas. Atsakysime kuo greičiau.'],
        ],
        'is' => [
            'home' => ['Forsíða', 'home'],
            'legal-notice' => ['Lagalegar upplýsingar', 'lagalegar-upplysingar', 'Lagalegar upplýsingar vefsins: útgefandi, ábyrgðarmaður útgáfu, hýsingaraðili og samskiptaupplýsingar, í samræmi við gildandi reglur.'],
            'privacy-policy' => ['Persónuverndarstefna', 'personuverndarstefna', 'Hvernig persónuupplýsingum þínum er safnað, þær notaðar og geymdar og hvernig þú nýtir rétt þinn til aðgangs, leiðréttingar og eyðingar.'],
            'data-security' => ['Gagnaöryggi', 'gagnaoryggi', 'Ráðstafanir sem vernda gögnin þín á þessum vef: innskráning, lykilorð, öryggisafrit, uppfærslur og hvernig á að tilkynna öryggisgalla.'],
            'terms-of-use' => ['Notkunarskilmálar', 'notkunarskilmalar', 'Notkunarskilmálar vefsins: aðgangur að þjónustunni, réttindi og skyldur hvers og eins, hugverkaréttur og ábyrgð.'],
            'terms-of-sales' => ['Söluskilmálar', 'soluskilmalar', 'Söluskilmálarnir: pöntun, verð, greiðsla, afhending, réttur til að falla frá samningi og ábyrgð sem gildir um kaup á þessum vef.'],
            'cookies' => ['Notkun á vafrakökum', 'notkun-a-vafrakokum', 'Hvaða vafrakökur þessi vefur notar, til hvers, hversu lengi þær eru geymdar og hvernig þú samþykkir þær, hafnar þeim eða breytir valinu.'],
            'copyright' => ['Höfundarréttur', 'hofundarrettur', 'Skilyrði fyrir endurnotkun efnis á þessum vef: textar, myndir og skjöl, höfundarréttur og hvernig sótt er um leyfi.'],
            'photo-licence' => ['Notkunarleyfi ljósmynda', 'notkunarleyfi-ljosmynda', 'Hvernig nota má ljósmyndir úr myndasöfnunum: öll réttindi áskilin eða Creative Commons-leyfi, nafn höfundar, umsókn um leyfi og prent.'],
            'register' => ['Stofna aðgang', 'stofna-adgang', 'Stofnaðu aðgang á örskotsstundu til að komast á þitt eigið svæði og fylgjast með beiðnum þínum.'],
            'reset_password_request' => ['Gleymt lykilorð', 'gleymt-lykilord', 'Gleymt lykilorð? Sláðu inn netfangið þitt til að fá tengil til að endurstilla það og komast aftur inn á aðganginn þinn.'],
            'contact' => ['Hafa samband', 'hafa-samband', 'Eyðublað til að skrifa okkur: spurning, beiðni um upplýsingar eða tilboð. Við svörum eins fljótt og auðið er.'],
        ],
    ];

    // Contact e-mail blocks, heading from the same key as the subject; fields data block is undeletable
    /** @return array<string, list<array{0: string, 1: ?string, 2: ?string, 3: ?string, 4: ?string, 5: ?string}>> */
    private function contactNotificationBlocks(): array
    {
        $blocks = [];
        foreach ($this->catalogueLocales->shipping('ui') as $locale) {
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
        private readonly CatalogueLocalesInterface $catalogueLocales,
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

    // The default pages by locale, a language being added to PAGE_WORDS alone
    /** @return array<string, list<array<string, mixed>>> */
    private function getDefinitions(): array
    {
        return array_map(
            static fn (array $words): array => array_map(
                static fn (string $role): array => array_filter(['title' => $words[$role][0], 'slug' => $words[$role][1], 'summary' => $words[$role][2] ?? null], \is_string(...)) + self::PAGES[$role] + self::PAGE_DEFAULTS,
                array_keys(self::PAGES),
            ),
            self::PAGE_WORDS,
        );
    }
}

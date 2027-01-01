# Changelog

## v8.54.1

Languages added to a site shown at once on its pages

- Pages already translated into a language added to the site: linked and declared in the sitemap without emptying the cache (01/01/2027)

## v8.54.0

Twelve more languages, default pages included

- Interface in Greek, Romanian, Czech, Slovak, Hungarian, Bulgarian, Croatian, Slovenian, Estonian, Latvian, Lithuanian and Icelandic, the spoken narrations staying in English, French and Spanish (01/01/2027)
- Default pages and contact form: created in the same languages (01/01/2027)

## v8.53.1

CI actions up to date

- CI actions bumped: setup-php 2.41.0, codeql-action v4.39.7 (01/01/2027)

## v8.53.0

Danish and Polish, default pages included

- Interface in Danish and Polish, the spoken narrations staying in English, French and Spanish (31/12/2026)
- Default pages and contact form: created in Danish and Polish (31/12/2026)
- Menus and legal pages: translated titles read in one query, no longer one per link (31/12/2026)
- Procedures: page creation quoting the buttons under their real names, "Duplicate" replacing the removed "Templates" (31/12/2026)

## v8.52.0

Seven more languages, default pages included

- Interface in Italian, German, Portuguese, Dutch, Swedish, Norwegian and Finnish, the spoken narrations staying in English, French and Spanish (31/12/2026)
- Default pages and contact form: created in the ten languages (31/12/2026)
- Procedures: collections menu quoted under its real name (31/12/2026)

## v8.51.5

Seeded e-mails follow the languages of the site

- E-mails: seeded in the languages the site offers and the bundle ships, no longer always in French, English and Spanish (30/12/2026)
- Requires `c975l/core-bundle` ^1.129.14 (30/12/2026)

## v8.51.4

Page titles escaped and item pages of a hidden collection closed

- Back office: page title escaped on the edit screen and in the "publish in place of" list (30/12/2026)
- Item pages of a collection block hidden or out of its dates no longer served, a preview excepted (30/12/2026)
- License header on every source file (30/12/2026)
- Comments: shortened, one line each, in English (30/12/2026)

## v8.51.3

Guided translation of a page speaking of videos too

- Guided project "page_translation": step of a language's file worded for a picture or a video (28/12/2026)
- `c975l/core-bundle` ^1.129.9 required (28/12/2026)

## v8.51.2

CI no longer failing on an outage of Codacy

- CI: upload of the coverage to Codacy no longer blocking (26/12/2026)

## v8.51.1

Sections of a template as wide as those of a composed page

- `.container`: no gutter nor bottom room of its own around a content made only of `.blocks` and `.block-section` (26/12/2026)

## v8.51.0

Data security page among the default pages

- Data security page added to the default legal pages (fr, en, es) and to the footer items offered by `c975l:site:create` (25/12/2026)
- Locations of the blocks telling a page kept for the members (25/12/2026)
- Mozilla Observatory grade left out of the Health check panel of the home page (25/12/2026)
- Spanish description of the photo licence page brought under 160 characters (25/12/2026)
- `c975l/core-bundle` ^1.129 required (25/12/2026)

## v8.50.5

Contact address of the 975L Community

- Contact address of the 975L Community author given in `composer.json` (25/12/2026)

## v8.50.4

Navbar button no longer underlined on its own page

- Navbar: a "primary" button takes no underline on the page it leads to (24/12/2026)

## v8.50.3

Fewer queries for the links between pages

- Link targets: the nested blocks of every page read in one query per level, no longer one per container (24/12/2026)
- Page links in another language: the pages read once per request, no longer once per block (24/12/2026)
- Page links typed with a capital followed into the language being read, in a rich text as elsewhere (24/12/2026)
- MCP: `site_page_publish` indexes the draft it publishes unless `indexable` is false, and returns the state obtained (24/12/2026)
- MCP: `site_page_list` and `site_page_get` tell whether search engines index a page (24/12/2026)

## v8.50.2

Tables that fit a phone's width

- Head and foot cells of a table at the text's size with narrower gutters under 768px, the last columns no longer cut off on a phone (23/12/2026)

## v8.50.1

CSS reset in a cascade layer

- `modern-normalize` in the `site-reset` layer, so UiBundle's form rules win over it: a select keeps its margin and font size, its help no longer overlaps it (22/12/2026)

## v8.50.0

Blocks shown between two dates

- `c975l/core-bundle` required at `^1.124` (22/12/2026)
- Navbar, footer and articles slider: a block out of its dates is left out like a hidden one, through the `block_shown` test (22/12/2026)
- `ArticlesSliderCacheTagProvider`: the slider is not cached while an article of its page, not hidden, waits for a date (22/12/2026)
- Page copy: a block keeps its display dates (22/12/2026)
- Essential actions for pages, menus and fonts shown only to `site-role-editor`, the role of their screens (22/12/2026)
- Guided project "block": a step on the display dates (22/12/2026)

## v8.49.8

Back-office pages on EasyAdmin 5.12 components

- `easycorp/easyadmin-bundle` required at `^5.12` (22/12/2026)
- Tutorial films and translation pages: title and description rendered by `<twig:ea:PageHeader>`, the guided projects link as a header action (22/12/2026)

## v8.49.7

One-line comment in the scaffold theme provider

- Scaffold `ThemeStylesheetProvider`: stacked comments merged into one line (21/12/2026)

## v8.49.6

Composer stability settings removed

- Removed `minimum-stability: dev` and `prefer-stable` from `composer.json`, every dependency resolving to a stable release (21/12/2026)

## v8.49.5

Sticky navbar only on a screen tall enough

- Sticky navbar scrolling away with the page below 500px of height, a phone held in landscape (21/12/2026)

## v8.49.4

Guided projects and shared code moved onto CoreBundle's bases

- Moved the guided projects onto CoreBundle's `AbstractGuidedProjectProvider` (19/12/2026)
- Moved the narration test onto CoreBundle's `NarrationCatalogueTestCase` (19/12/2026)
- Moved the block forms onto CoreBundle's `AbstractBlockType` (19/12/2026)
- Moved the user field of `Page` onto CoreBundle's trait (19/12/2026)
- Required `c975l/core-bundle` ^1.123 (19/12/2026)

## v8.49.3

Content access checks held by the bundle

- `ContentAccessTestTrait` holding the page and redirect checks the scaffolded `ContentAccessTest` now only uses (19/12/2026)

## v8.49.2

Page management fields split into smaller methods

- `PageCrudController::configureFields()` split into private methods, fields unchanged (18/12/2026)

## v8.49.1

Redirects to a renamed page leading straight to its new url

- Redirects leading to a page's old url pointing straight to its new one when the page is renamed (17/12/2026)

## v8.49.0

Page title and description translated by an AI agent

- MCP tools `site_page_translation` and `site_page_translate` reading and writing a page's title and description in another language of the site (17/12/2026)
- `PageTranslator::write()` storing a page's texts in a language at once (17/12/2026)

## v8.48.4

Fewer queries on the dashboard and the menu translation screen

- Dashboard reading the published home page alone, without its block tree (17/12/2026)
- `MenuRepository::findWithBlockTree()` reading a menu with its whole block tree (17/12/2026)
- Menu translation screen reading its block tree and what is already written in a few queries (17/12/2026)

## v8.48.3

Page no longer shifting sideways by half a scrollbar

- `body` clipping the full-bleeds across the whole page, `--body-max-width` kept by its padding instead of its `max-width` (14/12/2026)

## v8.48.2

Page form tabs given fixed ids

- The page form tabs carry fixed ids (`PageCrudController::TAB_DATA`, `TAB_HEALTH_CHECK`), the guided tour pointing at the health check tab by its id (12/12/2026)
- `easycorp/easyadmin-bundle` ^5.11 required (12/12/2026)

## v8.48.1

Members' menu links no longer followed by crawlers

- `rel="nofollow"` on a members' menu link, sign-out included, no longer reported as a 403 by search engines (07/12/2026)
- `rel="nofollow"` on every link of a members' dropdown, its back-office link included (`menu_links_nofollow`) (07/12/2026)

## v8.48.0

A page's share image set by an agent from a collection item

- `site_page_og_image`, an agent setting a page's share image from a collection item's picture, or removing it (05/12/2026)
- `PageOgImage` replacing a page's share image, shared by `PageImportProvider` and the MCP tool (05/12/2026)

## v8.47.2

Tutorial film no longer starts on its own when its dialog opens

- Tutorial dialog opening on the film's poster, played only by the visitor (05/12/2026)

## v8.47.1

Smoke test throttled by the hosting's proxy warns rather than fails

- Run whose every failure is a 429 from the hosting's front proxy reported as inconclusive, no longer failing the hourly task (05/12/2026)

## v8.47.0

Tutorial films located by the app, for a site showing them on pages of its own

- `TutorialFilmLocatorInterface` and its default `TutorialFilmLocator`, telling where a film is shown (05/12/2026)
- Film link, report form and guided projects' film link going through it, a report on a film shown elsewhere no longer answering 404 (05/12/2026)

## v8.46.1

W3C CSS check excuses the validator's crash on light-dark() with var()

- Validator crash on a `var()` inside `light-dark()` counted apart as benign (05/12/2026)

## v8.46.0

Visitors report a problem on a page or a tutorial film

- `SiteReportTargetProvider` offering pages (closed by default) and tutorial films (open by default) to visitors' reports (05/12/2026)
- "Report a problem" fold under a page, and under each step and the whole film of a tutorial (05/12/2026)
- Page report level on the page edit screen (05/12/2026)
- `site_tutorial_report` sending on to the report form, the contact form prefill and `TutorialCollectionSourceProvider::CONTACT_FORM` removed (05/12/2026)
- `c975l/core-bundle` ^1.112.1 required (05/12/2026)

## v8.45.7

Rector and PHPStan no longer pinned

- Rector and PHPStan no longer pinned, the CI installing Rector in its latest release again (05/12/2026)

## v8.45.6

Quality tools updated

- Quality tools updated to PHPStan 2.4.0 and Rector 2.9.3 (04/12/2026)

## v8.45.5

Rector and PHPStan pinned

- Rector and PHPStan pinned in require-dev to the versions checked on every c975L bundle, Rector no longer installed by the CI (04/12/2026)

## v8.45.4

OpenSSF Scorecard

- OpenSSF Scorecard run weekly, its badge in the README (04/12/2026)

## v8.45.3

CI actions bumped, Dependabot grouped in one pull request

- CI actions bumped: checkout v7.0.1, setup-php 2.40.0, setup-python v7.1.0 (04/12/2026)
- Dependabot groups the action updates in one monthly pull request (04/12/2026)

## v8.45.2

Security policy, CI actions pinned by SHA

- Added `SECURITY.md`, vulnerabilities reported privately through GitHub (03/12/2026)
- CI actions pinned by SHA, kept up to date by Dependabot (03/12/2026)

## v8.45.1

CSS health check excuses a value written with unresolved variables

- A value the CSS validator rejects for its property while written with a `var()` of a sheet whose variables it declared unresolved counts as benign, no longer as an actionable error (01/12/2026)

## v8.45.0

Members-only home page, MCP tools for every page, menu and collection

- The home page can be kept for members, an anonymous visitor sent to the login form as on any other page (01/12/2026)
- Added `Service\PageTrash`, the recycle bin of the pages shared by their screen and the MCP tools (30/11/2026)
- Added `site_page_settings`, `site_page_publish`, `site_page_trashed`, `site_page_trash`, `site_page_restore`, `site_page_purge`, `site_menus`, `site_menu_save`, `site_collection_save`, `site_collection_item_move` and `site_collection_delete` (`Mcp\SiteAdminTools`) (30/11/2026)
- `SiteBlockOwnerResolver` tells the MCP block tools the editor's role and the picker context of pages, navbars and other menus (`BlockOwnerScreenInterface`) (30/11/2026)
- Requires `c975l/core-bundle` ^1.108 for `McpGuard` and `BlockOwnerScreenInterface` (30/11/2026)

## v8.44.1

Navbar hover underline in the colour of its label

- A hovered navbar link underlined in `--navbar-active-color`, the colour of its label, no longer in the navbar's text colour (26/11/2026)

## v8.44.0

Menus of their own for the parts of a site

- `MenuVariantProviderInterface`: an app declares the parts of its site, each given a `navbar.<key>` and a `footer.<key>` menu composed on the Menus screen (26/11/2026)
- `MenuLocations`: the bundle's locations and the variants' in one list, read by the Menus screen, its translation screen and the translation health check (26/11/2026)
- `menu_location()` and the `location` prop of `Navbar` and `Footer`: a template setting `menuVariant` draws its part's menus, the site's own while they are empty (26/11/2026)

## v8.43.0

New sites keep their members signed in thirty days

- `.markdownlint.json` allows the `p` and `img` elements the centred banner uses (23/11/2026)
- `c975l:site:create` adds a thirty-day `remember_me` to the `main` firewall (23/11/2026)

## v8.42.2

README banner centred, showcase film shown

- The contents of the README shown as a plain list again under its reference (23/11/2026)
- README banner centred, the showcase film's poster under the links, opening its YouTube video (23/11/2026)
- README support tip moved under its "Why" section (23/11/2026)

## v8.42.1

README opened on a short overview for humans

- README opened on a short overview for humans, the reference folded below it (23/11/2026)

## v8.42.0

Collection tools on the site's MCP endpoint

- `SiteCollectionTools`: an agent lists the collections, reads one with its items in order, adds an item and writes its title, description and link, with the rights of its token's account (23/11/2026)
- `SiteMcpAccess`: the editor check shared by the page and collection tools (23/11/2026)
- `CollectionItemSlugs`: the item slug kept unique in its collection, taken out of `CollectionItemCrudController` and shared with the agent's tools (23/11/2026)
- `CollectionItemRepository::countByCollectionGroups()`: the item count of every collection in one query (23/11/2026)
- `SiteMcpProvider`: instructions and `site_page_edit` say that an edit of a published page shows at once (23/11/2026)

## v8.41.2

Health check reads kept to the site's own host

- `W3cValidatorClient`: a stylesheet on another host than the page's is read off the private network, the page's own never redirected (21/11/2026)
- `MixedContentClient`: a page on another host than `site-url`'s is read off the private network (21/11/2026)

## v8.41.1

php-http/discovery plugin allowed

- `php-http/discovery` plugin allowed in `allow-plugins` instead of declared disabled (21/11/2026)

## v8.41.0

Page tools on the site's MCP endpoint

- `SiteMcpProvider`: an agent lists and reads the pages with their blocks' texts, adds a draft and writes its title and SEO description, with the rights of its token's account (21/11/2026)
- `PageSlugs`: the page's slug and the redirects a rename leaves, taken out of `PageCrudController` and shared with the agent's tools (21/11/2026)
- `php-http/discovery` plugin declared disabled in `allow-plugins`, so `composer qa` no longer stops on its prompt (21/11/2026)

## v8.40.2

Vich uploader helper alias left to CoreBundle

- `UploaderHelperInterface` alias removed, now declared by c975l/core-bundle ^1.95.1 (21/11/2026)

## v8.40.1

Smoke test skipped while a deployment runs

- `c975l:site:smoke-test` exits 0 while the deployment's `var/maintenance` flag exists, at the start or before reporting a failure (19/11/2026)
- A `var/maintenance` flag older than 30 minutes is ignored and the 503s behind it reported (19/11/2026)

## v8.40.0

[BC-Break] Page dates stored as immutable dates

- [BC-Break] `Page::getCreation()` and `getModification()` return `\DateTimeImmutable`, the columns being `datetime_immutable` (17/11/2026)
- Page setters still accept any `\DateTimeInterface`, stored immutable (17/11/2026)

## v8.39.3

CI replay runs the other PHP versions in parallel

- `bin/ci.sh`: tests on the other PHP versions run in parallel with `composer qa`, each in its own copy, its log shown only on failure (12/11/2026)
- `bin/ci.sh`: identical in every bundle, the versions printed are those of the binaries `composer qa` runs (12/11/2026)

## v8.39.2

Pages and menus found by a block read all their blocks at once

- Legal-model, block-kind, form and block-id lookups read every block of their pages and menus in the same query (12/11/2026)
- Menu links with an anchor read their target page's blocks in one query (`PageRepository::findByIdsWithBlocks()`) (12/11/2026)

## v8.39.1

Audit fixes: redirects, slugs, caches, imports and docs

- README and `c975l-site-layout` skill name `<twig:c975LUi:Analytics:Tracker>` and the `analytics-matomo-*` keys (11/11/2026)
- A page saved under a slug removes the redirect or gone row left on its urls (12/11/2026)
- Renaming or deleting a page redirects or marks gone its url in every translated language (12/11/2026)
- A slug another page holds gets `-2`, `-3`... on save instead of a 500 (12/11/2026)
- *Publish as replacement* refused for the home page and a published or trashed copy (12/11/2026)
- Duplicating or replacing a page keeps title and slug within 100 characters (12/11/2026)
- Page routes accept a slug starting with `pdf` (12/11/2026)
- Importing a trashed page takes it out of the trash (12/11/2026)
- Collection item imports read each file through `ArchivePath::resolve()` with an allowed extension, never deleting the source (12/11/2026)
- `site_page()` returns a public page alone, the articles slider skips hidden articles and links in the language read (12/11/2026)
- Articles slider invalidated on an article, its image, its page or the page's title translation (12/11/2026)
- Legal models invalidated when a page changes, their annexes never listing a members-only page (12/11/2026)
- Cache listeners invalidate in `postFlush` (12/11/2026)
- `findByBlockIds()`, `findOneByBlockKind()` and legal-model lookups filter through `EXISTS`, pages and menus keeping all their blocks (12/11/2026)
- `LinkTargetChoices::linkTargets()` built once per request (12/11/2026)
- Translation health check errors only for a page translated in no language (12/11/2026)
- Footer prints the copyright notice when the copyright link is hidden or its page unpublished (12/11/2026)
- E-mail menus leave out links to members-only pages, `menu_group` links included (`menu_email_blocks()`) (12/11/2026)
- README documents that menu synchronisation assumes identical page ids (12/11/2026)
- `Assert\Length` on `Menu::$location`, `Menu::$style`, `Page::$archivedSlug`, `CollectionItem::$filename` and `$mimeType` (12/11/2026)
- Home page JSON-LD printed from a `{% set %}` capture instead of `|raw` (12/11/2026)
- `CodeRulesTest` replays ConfigBundle's audit rules (12/11/2026)
- `c975l/core-bundle` required in ^1.90 (12/11/2026)

## v8.39.0

Trash, delete and duplicate confirmations name the page

- Trash, permanent delete and duplicate confirmations name the page they act on (11/11/2026)
- `easycorp/easyadmin-bundle` required in ^5.10 (11/11/2026)

## v8.38.11

Site scaffold counts failed logins over 15 minutes

- `c975l:site:create`: `login_throttling` counts attempts over 15 minutes instead of one (10/11/2026)
- `c975l:site:create` upgrades the `login_throttling` line an earlier run wrote to the 15-minute window (10/11/2026)

## v8.38.10

Tutorial films stay out of EasyAdmin's prose

- The tutorial films page stays out of EasyAdmin 5.9's prose (05/11/2026)
- Changed the buttons' colors to EasyAdmin 5.9's `color` prop, EasyAdmin required in ^5.9 (05/11/2026)

## v8.38.9

Smoke test tries a transient failure again before reporting it

- `SmokeTestClient::check()`: a url answering 0, 502, 503 or 504 gets a second and last try after two seconds (05/11/2026)
- `SmokeTestClient::findAssets()`: the same second try on the home page (05/11/2026)

## v8.38.8

CI tests PHP 8.5 and 8.6, bin/ci.sh replays them locally

- CI runs the tests on PHP 8.5 and 8.6 besides the quality job on 8.4 (03/11/2026)
- `bin/ci.sh` runs the tests on each other PHP version installed locally (03/11/2026)
- `bin/ci.sh`: Composer states why a PHP version failed to resolve (03/11/2026)
- `bin/ci.sh`: lizard takes its latest release, as the CI does (03/11/2026)

## v8.38.7

Corrected stale comments

- `collection/TutorialItem`: comment no longer cites the removed `<base href>` (02/11/2026)
- Corrected `bin/ci.sh` comment and message: vendor follows composer.lock, no symlinks (02/11/2026)

## v8.38.6

Page buttons carry a CSRF token, offline detail pages answer 404

- `PageCrudController::duplicate()`, `publishAsReplacement()`: a CSRF token checked, sent by their buttons, as `restore()` and `deletePermanently()` (01/11/2026)
- `PageCrudController::duplicate()`, `publishAsReplacement()`: signature now takes the `Request` second, required (01/11/2026)
- `PageController`: a collection item whose detail page is unpublished or deleted answers 404, a preview still drawing a draft (01/11/2026)
- `emails/fullLayout.html.twig`: `site-owner` printed through `sanitize_html('c975l.rich')` rather than `|raw` (01/11/2026)
- `CollectionItem::$url`: `SafeUrl`, a path of the site still passing (01/11/2026)
- `CollectionItemImportProvider`: an imported `url` that would not pass the constraints of `CollectionItem::$url` dropped, the item still imported (01/11/2026)
- `c975l:site:collection-item:import`: such a `url` dropped with a warning, the item still imported (01/11/2026)
- Added `CollectionItemUrlWriter`, shared by both (01/11/2026)
- Requires `c975l/core-bundle` ^1.85.0 (01/11/2026)

## v8.38.5

Trash emptied through ConfigBundle's TrashBatchDeleteTrait

- `PageCrudController`: trash batch checks the admin role first and flashes one message for the whole selection (31/10/2026)
- `PageCrudController::deleteEntity()`: denies an editor removing a trashed page for good instead of skipping it (31/10/2026)
- Requires `c975l/core-bundle` ^1.84.0 (31/10/2026)

## v8.38.4

Trash emptied in a batch, and titled as such

- `PageCrudController`: the batch "Delete" reads "Move to the recycle bin" on the pages and "Delete permanently" in the trash (31/10/2026)
- `PageCrudController`: the trash's batch "Delete" removes the selection for good, `site-role-admin` only (31/10/2026)
- `PageCrudController`: `deleteEntity()` decides by the screen, skipping a row no longer there or below admin (31/10/2026)
- `PageCrudController`: the trash is titled "Trash" rather than "Pages" (31/10/2026)
- `PageCrudController`: removing a page for good shared by its row button and the batch action (31/10/2026)
- `PageCrudController`: a language's share image takes only jpeg, png or webp up to 2 MB (31/10/2026)
- `PageCrudController`: the share image's language texts and file staged through `MediaTranslator::stageSubmitted()` (31/10/2026)
- Trash guided project and its narrations mention the batch gestures (31/10/2026)
- `action.move_to_trash` and `action.delete_permanently` read from ConfigBundle's `config` catalog, shared with the batch action, and removed from the `site` one (31/10/2026)
- Requires `c975l/core-bundle` ^1.83.0 (31/10/2026)

## v8.38.3

Demo pictures copied through UiBundle's DemoFixtureMediaCopier

- `SiteDemoFixtureProvider`: pictures copied through UiBundle's `DemoFixtureMediaCopier`, its own copy removed (30/10/2026)
- Requires `c975l/core-bundle` ^1.81.3 (30/10/2026)

## v8.38.2

Only the footer's "©" leads to the login form

- The `edit-shortcut` controller counts clicks on its `trigger` target alone, the footer's "©" (30/10/2026)
- The footer band carries `--footer-text`, so plain text printed in it is readable (30/10/2026)

## v8.38.1

A legal page never enters a social series

- `findSocialCandidates()` excludes a page holding a `legal_model` block beside other blocks (29/10/2026)
- Added `PageRepositoryTest`, run on SQLite in memory (29/10/2026)

## v8.38.0

A page shares a picture of its own in each language

- Added the `page_og_image()` Twig function, the layout reading the share image through it (28/10/2026)
- A page's language screen offers its share image's alternative text and a picture of its own for that language (28/10/2026)

## v8.37.0

The navbar folds into its burger when its links no longer fit

- Added `menu-collapse.js`, folding the navbar whenever its links overflow one line (27/10/2026)
- Magnifier, language pill and burger grouped in `.menu-tools`, kept on the bar at any width (27/10/2026)
- The navbar's language menu is a pill showing the language code (27/10/2026)
- The language pill's `aria-label` starts with the visible code (27/10/2026)
- `menu-dropdown.js` reads `.menu--collapsed` alone, dropping its own breakpoint (27/10/2026)
- A long site name ends in an ellipsis on a phone's navbar (27/10/2026)

## v8.36.2

Sign-out ends a members' dropdown

- `menu_dropdown` draws its `route:app_logout` link last, after the back-office link (27/10/2026)

## v8.36.1

CI installs the latest lizard

- `.github/workflows/ci.yml` no longer pins lizard to 1.17.31 (25/10/2026)

## v8.36.0

Social column shared through UiBundle

- Requires `c975l/core-bundle` ^1.73 for UiBundle's `SocialStatusCrudTrait` (23/10/2026)
- The pages' social column asks SocialBundle about the rows shown only, dated in the site's time zone (23/10/2026)
- Removed `PageRepository::findAllIds()`, which the column alone read (23/10/2026)
- The trash of the pages has no social column (23/10/2026)

## v8.35.7

The CSS health check excuses container query units

- CSS health check excuses the container query units on the line writing them (22/10/2026)
- CSS health check excuses the container properties (22/10/2026)
- CSS health check excuses the deprecation warning of background-clip: text (22/10/2026)

## v8.35.6

Made the remaining row actions of the lists icon-only

- Collection, collection item and menu lists use iconOnlyDefaults() for Edit and Delete (21/10/2026)
- Page list shows translate, restore and permanent delete as icons (21/10/2026)
- Menu list shows translate as an icon (21/10/2026)
- Requires c975l/core-bundle ^1.72.2 (21/10/2026)
- Guided steps on translation name the action rather than the button text (21/10/2026)

## v8.35.5

c975l:site:create wires the user provider and form login

- c975l:site:create swaps the skeleton's in-memory provider for App\Entity\User (21/10/2026)
- c975l:site:create adds form_login and logout to the main firewall (21/10/2026)
- The readme tells to allow Flex contrib recipes before installing (21/10/2026)
- The pages skill tells which locale the guided project steps come in (21/10/2026)

## v8.35.4

The readme camera films a project at its own level

- The bare-bones camera takes the guided project's level as third argument (21/10/2026)
- The readme names the locale and level constraints of a film (21/10/2026)
- The bare-bones camera hides the Symfony debug toolbar (21/10/2026)
- The bare-bones camera bounds the highlight scroll wait (21/10/2026)
- The pages skill tells the tutorial account takes the project's own level (21/10/2026)

## v8.35.3

The readme tells how to film any installed guided project

- The bare-bones camera of the readme names where to find a guided project's slug (21/10/2026)

## v8.35.2

Documented how the c975L tutorial films are shot

- Added "How the c975L films are shot" to the readme, with a bare-bones camera (21/10/2026)
- The pages skill points to the film shooting mechanism (21/10/2026)

## v8.35.1

The smoke test checks the sitemap urls a slice at a time

- The smoke test checks a slice of 100 titled sitemap urls per run, picked by the hour (15/10/2026)
- Added the `--slice` option to `c975l:site:smoke-test` (15/10/2026)
- Added a test of the slice rotation (15/10/2026)
- Updated the readme and the SEO skill (15/10/2026)

## v8.35.0

Back-office screens drawn with EasyAdmin 5.7 components

- Requires `easycorp/easyadmin-bundle` ^5.7 (14/10/2026)
- Back-office screens drawn with EasyAdmin Twig components (14/10/2026)
- Custom actions no longer add the `btn` classes EasyAdmin already sets (14/10/2026)
- Cancel actions built with core-bundle's `EasyAdminActionHelper::cancel()` (15/10/2026)
- Removed the `action.cancel` key of the `site` domain, EasyAdmin's own being used (15/10/2026)
- Requires `c975l/core-bundle` ^1.69.1 (15/10/2026)

## v8.34.0

A menu entry can be left out of the installed app

- Added a "Hide in the installed app" checkbox to `menu_link` and `menu_dropdown` (13/10/2026)
- The built-in account menu takes over in the app when the members' dropdown is hidden there (13/10/2026)
- The app's "About" dropdown shows on any PWA site and links the downloads (13/10/2026)
- The `site-page-menu` guided project mentions the new checkbox (13/10/2026)
- Requires `c975l/core-bundle` ^1.59 (13/10/2026)

## v8.33.3

A primary menu button keeps its label on hover

- The primary menu item's label keeps the button colour on hover and focus (12/10/2026)

## v8.33.2

A long single-word title fits on a phone

- The `h1` size is fluid on narrow screens (12/10/2026)
- A title wider than the screen wraps instead of widening the page (12/10/2026)

## v8.33.1

The tutorials list the filmed guided tour first

- The filmed guided tour leads the tutorials, under the `guided-tour` slug (09/10/2026)
- Tutorial items carry their film's slug for a `collection_entry` block (09/10/2026)
- A film without steps shows no walkthrough on a site where nothing can be reported (09/10/2026)

## v8.33.0

The pages' list shows which pages a social post holds

- Added a "Social networks" column to the pages' list, reserved or published with its date (09/10/2026)
- The social column asks SocialBundle once for the whole list and is not sortable (09/10/2026)
- The social badge's date format is translatable (09/10/2026)
- `PageSocialContentSource` implements `BrowsableSocialContentSourceInterface` (09/10/2026)
- Added `PageRepository::findSocialCandidates()`, filtering the postable pages in SQL (09/10/2026)
- Added `PageRepository::findAllIds()` (09/10/2026)
- A page without a public url no longer blocks the social publication nor takes a place in the selector (09/10/2026)
- Pages created together are offered by id order (09/10/2026)
- `CollectionItem::$user` is joined `ON DELETE SET NULL`, so deleting a user is no longer blocked by their collection items (09/10/2026) [Needs db update]

## v8.32.3

The demo collection shows the real sites' screenshots

- Removed the `alert-*.svg` icons (09/10/2026)
- Removed the demo home page's alert (09/10/2026)
- Demo collection items show the screenshot the site declares as `site/<slug>` (09/10/2026)
- Demo collection block uses the `portfolio` variant (09/10/2026)
- Updated the demo history figures (09/10/2026)

## v8.32.2

The demo services and story pages are laid out in sections

- The demo services and story pages are laid out in sections, each closing on a call-to-action (08/10/2026)
- The demo content is 975L's own, its collection items leading to real sites (08/10/2026)
- The demo home page opens with an alert saying the demo is shared and reset (08/10/2026)
- Added guided steps for the "Members only" switch and a collection item's title (08/10/2026)
- The page SEO guided project walks its fields down the screen (08/10/2026)
- The guided slug step says a redirect is created on its own (08/10/2026)

## v8.32.1

The demo home page is laid out as a real home page

- The demo home page holds a hero and five sections instead of two alerts (08/10/2026)
- The demo home page hides its title behind the hero's heading (08/10/2026)
- The demo hero and call-to-action buttons point at their pages as `page:ID` (08/10/2026)

## v8.32.0

A page can be kept for members from the back office

- Added the "Members only" switch to a page: an anonymous visitor is sent to the login form (08/10/2026) [Needs db update]
- A page kept for members is left out of the sitemap, robots and social posts, and referenced again once opened (08/10/2026)
- Added `Page::isReferenced()`, read by the sitemap, the robots meta and the social posts (08/10/2026)
- Added the `site-pages-members-only` setting, the default of a page created in the back office (08/10/2026)
- The home page can never be kept for members (08/10/2026)
- A collection item rendered through a members-only detail page denies an anonymous visitor (08/10/2026)
- A page kept for members asked for in another case denies an anonymous visitor before the redirect to its stored slug (08/10/2026)
- Both page screens lock the sitemap switch of a page kept for members without unchecking it (08/10/2026)
- The members switch is hidden from the trash's index (08/10/2026)
- A menu link to a page kept for members is hidden from guests, through `menu_link_members_only()` (08/10/2026)
- The installed app's "About" menu leaves members-only legal pages out for guests (08/10/2026)
- The smoke test and the health checks skip the pages kept for members (08/10/2026)
- A page's export, import and duplication carry the switch (08/10/2026)
- The page creation and SEO guided steps mention the members switch (08/10/2026)
- Added the `label.is_members_only`, `label.is_members_only_help`, `label.site_pages_members_only` and `description.site_pages_members_only` translations (08/10/2026)
- Added the members-only cases to the page, controller, sitemap, social, health check, menu and JS behaviour tests (08/10/2026)
- README, UPGRADE.md and the `c975l-site-pages`, `c975l-site-seo` and `c975l-site-menus` skills describe the switch (08/10/2026)

## v8.31.7

The installed app's About menu lists the legal pages

- The installed app's "About" dropdown lists the published legal pages instead of the footer's blocks (08/10/2026)
- `site_legal_pages()` without argument returns every legal model in display order (08/10/2026)
- The navbar carries an install button, shown once the browser offers to install the site (08/10/2026)
- The mobile menu panel scrolls within the screen under the bar (08/10/2026)
- Added the `label.install` and `label.install_app` translations (08/10/2026)
- Added the no-argument case to `PageExtensionTest` (08/10/2026)
- README and the `c975l-site-menus` skill describe the install button and the legal pages dropdown (08/10/2026)

## v8.31.6

Readable ink on a light primary

- The footer band and the mobile dropdown write with the ink derived from the primary instead of a stated white (07/10/2026)
- The mobile dropdown's links, separators, active line and primary pill follow that ink (07/10/2026)
- A hovered or focused line of the mobile dropdown is washed instead of turning invisible (07/10/2026)
- `DarkThemeTextTokensTest` and the scaffolded theme follow (07/10/2026)
- The back office's films page is linked from the "Advanced" submenu (07/10/2026)
- Added the `label.info_tutorial_films` and `narration.tutorial_films` translations (07/10/2026)
- The guided page health step says how to run a first check (07/10/2026)
- The guided footer project mentions the installed app's "About" menu (07/10/2026)
- The es translations name the "Colección" block as the block picker does (07/10/2026)

## v8.31.5

PageSpeed no longer scores a maintenance page

- `PageSpeedInsightsClient` reports the HTTP status Lighthouse met loading the page (07/10/2026)
- A page measured while it answered an error (a deployment's 503) is skipped rather than scored (07/10/2026)
- Added the `label.health_check_pagespeed_page_unavailable` translation (07/10/2026)
- Added the cases to `PageSpeedInsightsClientTest` and `SitePageHealthCheckProviderTest` (07/10/2026)
- The `c975l-site-seo` skill notes the error pages skipped by `pagespeed` (07/10/2026)

## v8.31.4

Health checks leave out the pages kept for members

- `PageHealthCheckTargets` leaves out the pages the firewall's access_control keeps for members (07/10/2026)
- Added the members' page cases to `PageHealthCheckTargetsTest` (07/10/2026)
- The `c975l-site-seo` skill notes the members' pages left out (07/10/2026)

## v8.31.3

The installed app keeps the footer's links in its navbar

- The navbar carries an "About" dropdown with the footer's blocks, shown in the installed app only (07/10/2026)
- Added the `label.about` translation (07/10/2026)
- `MixedContentClient` now sends the health check's own User-Agent (07/10/2026)
- A failed mixed-content call is now a warning row rather than an error (07/10/2026)
- The first tutorial poster is fetched eagerly with high priority, the next ones lazily (07/10/2026)
- Added the matching cases to `MixedContentClientTest` and `MixedContentHealthCheckProviderTest` (07/10/2026)

## v8.31.2

Legal pages carry the same description on every site

- `c975l:site:pages:import-defaults` now realigns a legal page's description on the bundle's own, even once filled in, in every language the site is written in (07/10/2026)
- A description typed on any other page is still never overwritten (07/10/2026)
- Added the matching cases to `DefaultPagesImporterTest` (07/10/2026)

## v8.31.1

Health check warnings that were not the site's doing

- W3C validations now run four at a time instead of all at once (07/10/2026)
- A W3C validation turned down with a 429 is now a skipped row rather than a warning (07/10/2026)
- Added the `label.health_check_w3c_rate_limited` translation (07/10/2026)
- `PageSpeedInsightsClient` now reports a page blocked from indexing, from Lighthouse's `is-crawlable` audit (07/10/2026)
- A page blocked from indexing is no longer judged on its PageSpeed SEO gauge (07/10/2026)
- Added the matching cases to `W3cHtmlHealthCheckProviderTest`, `PageSpeedInsightsClientTest` and `SitePageHealthCheckProviderTest` (07/10/2026)

## v8.31.0

Films only the back office shows get a page of their own

- `/management/tutorial-films` shows the back office's films with the cards and dialog of the public tutorials page, only those of the parcours the reader may follow (06/10/2026)
- `TutorialFilmUrlProvider::getFilmUrl()` links a private film to its card there; `getFilmPlayer()` removed, requires `c975l/core-bundle` ^1.57 (06/10/2026)
- A private film is linked only for a reader allowed to watch it, else the public film or the ecosystem's (06/10/2026)
- A public film in the reader's language outranks a private one found in the site's language (06/10/2026)
- `TutorialCatalog::allPrivate()` lists the private films, `TutorialCollectionSourceProvider::items()` takes `public: false` to leave out the report links and the JSON-LD (06/10/2026)
- `TutorialCatalog::isFilmedIn()` added, one locale fallback rule for every lookup (06/10/2026)
- [BC-Break] `TutorialFilmController::ROUTE` removed, film routes named after the dashboard through EasyAdmin's `AdminRouteGenerator` (06/10/2026)
- `management-tutorials.min.css` linked by the films' page only, `tutorial` controller loaded in the back office (06/10/2026)

## v8.30.2

Scaffolded access test fills route placeholders their requirements accept

- Scaffolded `ManagementAccessTest` fills each route placeholder with a value its requirement accepts (06/10/2026)

## v8.30.1

Requires the core bundle that actually exists

- Requires `c975l/core-bundle` ^1.55 instead of the never released ^1.56, which left Composer on v8.29.1 without `getFilmPlayer()` (06/10/2026)

## v8.30.0

Tutorial films only the back office shows

- Films left in `private/medias/films` are played in place on the guided projects' page (06/10/2026)
- New `management_tutorial_film` route serving them to whoever holds the project's role (06/10/2026)
- `private/medias/films` declared to the backup (06/10/2026)
- Requires `c975l/core-bundle` ^1.56 (06/10/2026)
- Navbar dropdown rounded like a card, not a button (06/10/2026)

## v8.29.1

A tutorial film says the version it was shot on

- Tutorial cards print the optional `shotOn` version beside the shooting date (03/10/2026)
- Menus screen moved out of the "Advanced" submenu (03/10/2026)

## v8.29.0

A guided project for the e-mails' header and footer

- [BC-Break] `site-menu-link-copyright-auto` setting removed: a Copyright link's own label overrides the notice (03/10/2026)
- `MenuExtension` no longer takes a `ConfigServiceInterface` (03/10/2026)
- The menu translation screen offers the AI toolbar under each label, pinned to its language (03/10/2026)
- New `site-email-menus` guided project (03/10/2026)
- Page revision guided project saves before previewing (03/10/2026)
- Menu guided project opens and saves the baseline row, and targets the navbar row's edit button (03/10/2026)

## v8.28.0

A signed-in visitor always finds their account links in the navbar

- New `AccountMenu` component: a built-in "My space" dropdown for a navbar holding no members' dropdown (02/10/2026)
- The fallback bar shows the signed-in visitor's links as a row (02/10/2026)
- A members' `menu_dropdown` receives the back-office link, shown through the new `has-back-office` body class (02/10/2026)
- Guided steps on dropdown menus and link visibility describe the built-in "My space" menu (02/10/2026)

## v8.27.1

A rich text's page links read in one query

- `PageLinkLocalizer` reads every page a rich text links to in a single query (29/09/2026)

## v8.27.0

The whole site handed to the translate command, films as VideoObject

- New `SiteTextProvider`: hands UiBundle's `c975l:translate:content` the pages, their blocks, the menus and the collection items (28/09/2026)
- `SiteSnippetBuilder` encodes through UiBundle's `JsonLdBuilder` (28/09/2026)
- The publisher's `@id` is built by `JsonLdBuilder::publisherId()`, shared with the contact block (28/09/2026)
- Each tutorial film is published as a `VideoObject`, dated by the day it was shot (28/09/2026)
- `c975l:site:create` sets ConfigBundle's `LoginEntryPoint` on the `main` firewall, so the login form opens in the language of the page asked for (28/09/2026)
- Requires `c975l/core-bundle` ^1.47 (28/09/2026)
- New "come back from the site" step in the `site-footer` guided project (28/09/2026)
- Guided steps pointing at a list's first row say to click the one on your own row (28/09/2026)
- The `site-tutorials-page` guided project says where the films come from (28/09/2026)
- The dropdown step of `site-page-menu` highlights the block kind picker (28/09/2026)

## v8.26.0

A navbar dropdown menu, and a bundle links to its own block

- **New `menu_dropdown` block, offered in the navbar only: a title whose links unfold under it, with a visibility for guests or members** (27/09/2026)
- Always open on a phone, closed on an outside click or on Escape on a desktop (`menu-dropdown.js`) (27/09/2026)
- `menu_group` and the menus saved before are left as they were (27/09/2026)
- The navbar's language menu is drawn as a dropdown (27/09/2026)
- New "group links under a title" step in the `site-page-menu` guided project (27/09/2026)
- New `SiteBlockPageUrlProvider`: answers UiBundle's `block_page_url()` with the page carrying a block of that kind, anchor included (27/09/2026)
- New `PageRepository::findOneByBlockKind()` (27/09/2026)
- Requires `c975l/core-bundle` ^1.45 (27/09/2026)

## v8.25.1

A narrated tutorial film says it has a voice

- A narrated film reads "avec voix off" instead of "commenté" (26/09/2026)

## v8.25.0

Tutorial films, shown on a page of the site

- **New `site.collection.tutorials` source showing the guided projects' films published in `public/medias/films/<locale>/`** (26/09/2026)
- New `/tutorials/film/{slug}` and `/tutorials/{slug}/report/{step}` routes (26/09/2026)
- A guided project filmed on the site links its film there from the dashboard (`TutorialFilmUrlProvider`) (26/09/2026)
- `public/medias/films` declared to the backup (`SiteBackupPathProvider`) (26/09/2026)
- New `PageRepository::findOneByCollectionSource()` (26/09/2026)
- New `site-tutorials-page` guided project (26/09/2026)

## v8.24.3

The copyright's "©" is the footer's edit shortcut again

- A copyright menu link writes its "©" off the link, where the edit shortcut catches its clicks (26/09/2026)

## v8.24.2

The smoke test fires its requests ten at a time

- `c975l:site:smoke-test` fires its requests by batches of ten, a shared host answering 503 to all at once (26/09/2026)
- Body font and color are set on `body` rather than `*`, an icon taking its parent's color again (26/09/2026)
- Form controls inherit their parent's text color (26/09/2026)

## v8.24.1

The smoke test also checks an app's own routes, every hour

- `c975l:site:smoke-test` also checks the titled urls the sitemap providers declare, such as an app's own routes (26/09/2026)
- The smoke test runs hourly instead of nightly (26/09/2026)

## v8.24.0

A menu link can be shown to signed-out visitors only, or to signed-in ones only

- A `menu_link` has a `visibility` option: everyone (default), guests only or members only (26/09/2026)
- The layout adds `is-guest` or `is-member` to the body classes, from the visitor's security state (26/09/2026)
- An email's header and footer leave a guests or members only link out (26/09/2026)
- The "site-page-menu" guided project has a step on who sees the link (26/09/2026)

## v8.23.0

A screen of the app's own shows the blocks of a page edited in the back office

- `<twig:c975LSite:Page:Blocks slug="…"/>` renders the blocks of the Page of that slug, published or not (26/09/2026)
- An editor is offered a link creating the missing page, its slug prefilled on the new page screen (26/09/2026)
- Adds the `site_content_page()` and `site_page_new_url()` Twig functions (26/09/2026)
- The page index filters on its published status (26/09/2026)

## v8.22.0

A photo licence page is imported whenever GalleryBundle is installed

- The default pages include a photo licence page, imported only with GalleryBundle (26/09/2026)
- SiteCreateCommand offers the photo licence page as a footer menu item (26/09/2026)
- Requires c975l/core-bundle ^1.41.0 (26/09/2026)

## v8.21.2

The browser language test skips a localized url a redirect row covers

- The scaffolded browser language test skips a localized url a redirect row covers (26/09/2026)

## v8.21.1

The browser language test runs on single-language sites too

- The scaffolded browser language test checks a single-language site ignores it instead of being skipped (26/09/2026)

## v8.21.0

Three clicks on the footer lead to the login form and back to the page

- Three quick clicks on the footer, off its links, lead to the login form and back to the page (26/09/2026)
- The `edit-shortcut:open` event is cancelable, so a site can redirect it elsewhere (26/09/2026)

## v8.20.1

Terms of sales are imported whenever PaymentBundle is installed

- The default terms of sales page requires PaymentBundle instead of ShopBundle (25/09/2026)
- The en and es terms of sales pages are no longer imported without PaymentBundle (25/09/2026)

## v8.20.0

The demo site gets a navbar, and QR codes come from UiBundle

- The README opens on its bundle page, tutorials, block kinds and live demo with its back-office (25/09/2026)
- The license badge links to `main`, the branch `master` became (25/09/2026)
- The page translation parcours no longer says a picture's file is the same in every language, and walks the upload of its own (25/09/2026)
- QR codes are drawn by UiBundle's `QrCodeGenerator`, cached, and no longer require `endroid/qr-code` directly (25/09/2026)
- A page's QR code image url carries its version, so a renamed slug is never served from cache (25/09/2026)
- The demo site gets a navbar, unless the database already holds one (25/09/2026)
- A page's language screen can neither add nor remove a block (25/09/2026)
- Requires `c975l/core-bundle` ^1.38.0 (25/09/2026)
- Rector turns Symfony, Doctrine and Sensio annotations into attributes (25/09/2026)

## v8.19.1

Map Page::$version as an explicit integer column

- `Page::$version` declares its `INTEGER` column type (25/09/2026)

## v8.19.0

Two tabs on the same page can no longer overwrite each other

- `Page::$version` is an optimistic lock, a stale edit screen's save is refused (25/09/2026)
- The page edit screen's title names the page and the language written in (25/09/2026)
- An exported page carries its translations, always under a `translations` key (25/09/2026)
- An imported page's translations replace the existing ones (25/09/2026)
- The content export guided project mentions translations (25/09/2026)
- Requires `c975l/core-bundle` `^1.36` (25/09/2026)
- CI uses `actions/setup-python@v6` (25/09/2026)
- `--button-background-primary-dark`/`-secondary-dark` mix towards the label's inverse, as UiBundle (25/09/2026)

## v8.18.0

A block's link field offers the site's pages and sections

- `LinkTargetChoices` lists the link targets, for `MenuLinkType` and UiBundle's `LinkTargetType` (24/09/2026)
- `PageLinkLocalizer` turns a `page:`/`route:` target into its url in every language (24/09/2026)
- Requires `c975l/core-bundle` `^1.34` (24/09/2026)

## v8.17.0

The menus and a page's blocks are cached

- `menu_link` and `menu_group` are cacheable, tagged by `MenuBlockCacheTagProvider` (23/09/2026)
- The active menu item is marked in the browser by the `menu-active` controller (23/09/2026)
- A menu link stays live for the copyright notice, an untagged row route, or a language its route doesn't carry (23/09/2026)
- A menu item pointing at a database row is cached under its provider's tags (23/09/2026)
- `menu_blocks()` no longer preloads the target pages up front (23/09/2026)
- `menu_link_is_copyright()` compares the copyright page's cached id (23/09/2026)
- `PageTranslator::translatedLocales()` is cached, emptied by `PageLocalesCacheListener` (23/09/2026)
- [BC-Break] `PageTranslator` takes a cache as one more constructor argument (23/09/2026)
- A page's blocks are rendered as one cache entry through `render_owned_blocks()` (23/09/2026)
- `findOneBySlugForDisplay()` reads the page row alone (23/09/2026)
- [BC-Break] `PageServiceInterface::findWithBlocks()` added, for the preview and a collection's detail page (23/09/2026)
- The home page is looked up like any other page (23/09/2026)
- `PageSocialContentSource` offers the site's pages to SocialBundle's publication (23/09/2026)
- The page change frequency and the footer style are native selects (23/09/2026)
- `site-page-creation` shows the title switch before the blocks (23/09/2026)
- The guided block collection steps leave a container's slots out (23/09/2026)
- The `site-block` add step says the page's first block is the one shown (23/09/2026)
- Requires `c975l/core-bundle` `^1.33.0` (23/09/2026)

## v8.16.0

The navbar opens the site search, and a guided project translates a collection

- The navbar carries UiBundle's site search magnifier, beside the burger on a phone and after the links on a desktop - nothing is drawn while the search is off (22/09/2026)
- `c975l/core-bundle` is required at `^1.32.0`, where `AiSearch:Trigger` comes from (22/09/2026)
- The magnifier's rules are scoped under `.menu`, so they hold whatever order the stylesheets load in (22/09/2026)
- A `site-collection-translation` guided project walks translating a collection's items (22/09/2026)
- The `site-collection` project gains its missing "save the item" step (22/09/2026)
- A `site-page-creation` step walks the "Display the page title" switch (22/09/2026)
- The footer project highlights the footer's own edit button, the menu index marking its rows by location (22/09/2026)
- The menu translation project highlights the save button through a marker of its own (22/09/2026)
- The steps pointing at a page's row say the highlighted button is the first one (22/09/2026)
- The menu steps no longer enumerate the locations, and name the "Under the site name" one (22/09/2026)
- The SQL, CSV and JSON page exports are restricted to `site-role-admin`, as their actions already were (22/09/2026)

## v8.15.10

Declare symfony/validator as a direct dependency

- Requires `symfony/validator` ^8.0, already used by entities and forms (21/09/2026)

## v8.15.9

An imported page's og-image is converted like an uploaded one

- A page's imported og-image is marked as such, so an SVG gets converted (12/09/2026)
- An imported og-image the SVG conversion refuses leaves the page's current one in place (12/09/2026)
- Requires `c975l/core-bundle` ^1.30.3 (12/09/2026)

## v8.15.8

An overflowing navbar wraps, and a guided project walks page blocks

- From 768px up, navbar items wrap onto a second line instead of being clipped (12/09/2026)
- A `site-block` guided project walks a page's blocks: adding one, choosing its kind, setting its own options (12/09/2026)

## v8.15.7

The bundle's Stimulus controllers join the one application of the page

- `controllers.js` and `controllers-admin.js` join the one Stimulus application of the page instead of starting their own, so `live` is no longer registered once per barrel (12/09/2026)
- The site's own `assets/stimulus_bootstrap.js` has to join that application too, one line to change (see README) (12/09/2026)
- `html` no longer carries `scroll-behavior: smooth`, which also animated the jump Turbo makes to an anchor (12/09/2026)
- phpmd dropped from the quality gate, PDepend no longer parsing PHP 8.4 (12/09/2026)
- The debug calls phpmd used to look for are now a `phpcs` rule, `eval` and Symfony's `dump`/`dd` included (12/09/2026)
- A fifth agent skill, `c975l-site-assets`, covers the barrels, the shared Stimulus application and the stylesheets (12/09/2026)

## v8.15.6

Probe requests all go out under the same recognisable agent

- `SmokeTestClient` sends a `c975LHealthCheck` agent, which `HealthCheck::isProbe()` matches, instead of `c975l-smoke-test` (12/09/2026)
- `W3cValidatorClient` sends the same agent on both endpoints, `requestCss()` having sent none (12/09/2026)

## v8.15.5

A menu block of any kind now invalidates the cached menus

- Saving or removing a `Block` of any kind invalidates the `menus_all` cache tag, not only `menu_link`/`menu_group` (11/09/2026)

## v8.15.4

A page slug in another case redirects to the stored one

- A published page url whose slug differs from the stored one only by its case is redirected (301) to the stored slug (11/09/2026)

## v8.15.3

Doctrine deprecations now fail PHPStan and the test suite

- Sort directions passed to Doctrine use `SortDirection::Ascending` instead of `'ASC'` (11/09/2026)
- Requires `doctrine/orm` `^3.7`, which ships `SortDirection` (11/09/2026)
- Requires `c975l/core-bundle` `^1.29.0`, which ships `Block::__serialize()` (11/09/2026)
- PHPStan reports calls to deprecated code through `phpstan/phpstan-deprecation-rules`, now in require-dev (11/09/2026)
- The test suite sets `DOCTRINE_DEPRECATIONS`, so Doctrine's deprecations fail it (11/09/2026)
- The CI takes PHPStan from require-dev instead of installing it apart (11/09/2026)

## v8.15.2

The scaffold's page tests hold on a site publishing no page

- The scaffold's `ContentAccessTest` fabricates a published page instead of failing on a site publishing none (11/09/2026)
- Its draft and deleted checks leave `home` out, which always redirects to the site root (11/09/2026)
- It checks a browser asking for a language reaches that language's url once the page is written in it, skipped on a site declaring a single language (11/09/2026)

## v8.15.1

The scaffold tests that a plain member gets a 403 on /management

- The scaffold's `ManagementAccessTest` checks a signed-in member without back-office access gets a 403 on `/management` (11/09/2026)

## v8.15.0

Every page, item, check and link follows the language being read

- **A collection item is translatable**, `CollectionItemTranslator` naming its rows `site_collection_item`: its title and its description are laid over the card a "collection" block prints and over the detail page it opens, its image, link, slug and place being the same in every language (11/09/2026)
- Its screen gains the language tabs and a "Translate" action, through CoreBundle's `ContentLocaleScreen` (11/09/2026)
- A translation written there empties the collection's cached cards, `CollectionCacheInvalidationListener` watching the translation row the screen writes rather than the item it leaves untouched (11/09/2026)
- `PageTranslationPurgeListener` takes an item's translations away with the item (11/09/2026)
- **It purges for real**, the id read on `preRemove`: Doctrine nulls it before `postRemove`, so a deleted page always left its translations behind (11/09/2026)
- **A duplicated page carries its translations**: the page's own texts, every block and every picture say in the copy what they said in the original, through CoreBundle's `TranslationCopier` (11/09/2026)
- **The default pages are written in every language the site declares**, the English and Spanish sets `DefaultPagesImporter` already held being stored as the translations of the pages it seeds - matched on the legal model or the form a page holds, a slug being spelled differently in each language (11/09/2026)
- Written only on a page still carrying the words it was seeded with and saying nothing yet in that language: a title an admin rewrote stays theirs, and so does a translation they typed (11/09/2026)
- Requires `c975l/core-bundle` `^1.28.0`, which is what ships the translatable json collections (10/09/2026)
- The translation health check counts the repeated texts of a block too - a FAQ's questions, a grid's cards (10/09/2026)
- A menu's translation screen offers those repeated texts as well, one field per entry: a text the health check reported untranslated had no field to be translated in (11/09/2026)
- The page translation walkthrough names those repeated texts as well, written entry by entry inside the block rather than on a screen of their own (10/09/2026)
- **A language screen carries the whole edit screen**, not the texts alone: the group acting on every language is reproduced on it, mapped, so writing a slug or a priority from the English screen writes it for the French one too (10/09/2026)
- That group is painted apart, on the `fieldset-all-languages` class CoreBundle's back-office stylesheet draws (10/09/2026)
- The QR code is now the last field of the "in this language" group on both screens, rather than the last of the common one on the writing screen (10/09/2026)
- **Every language file of a domain is checked against the one the bundle is written in**, `CatalogueCompletenessCase` catching the three ways a catalogue drifts: a key added without its translations, a translation left blank, a key renamed on one side only - Symfony's own fallback makes all three silent, which is what lets them live for months (10/09/2026)
- **A demo site is seeded in every language it declares**: its pages, their titles, the two alerts, the hero, the text sections and the collection block are written from "site" keys the bundle already ships in French, English and Spanish (see CoreBundle's `DemoFixtureTranslator`) (10/09/2026)
- A rich text is stored inside the very box the block holds it in, so a translation and the text it stands for are the same shape (10/09/2026)
- A collection item is seeded in the writing language alone, the demo dataset holding no "site" key for one (10/09/2026)
- **The language menu is one field rather than a row of links**, on the shape run.as has carried for years: a GET form whose select names the language, the shared path being its action - a site declaring a third language used to take a line of the bar with it, and a fourth would take two (10/09/2026)
- It works with no javascript at all - pick, then press the button; where javascript runs, the "languages" Stimulus controller sends the choice on the change and takes the button away (10/09/2026)
- What the visitor is reading under - a page number, a filter, a sort order - rides along as fields, a GET submission dropping the action's own query string (10/09/2026)
- It takes back the measure UiBundle gives every form - `min(--form-width, 100%)` and an auto margin: three words in a navigation bar were being given 70vw of it, which pushed the menu off the right edge it is aligned on (10/09/2026)
- A crawler is handed nothing to follow, where it used to be handed one query-string variant per language and told not to follow it (10/09/2026)
- **The language menu and the language tabs name a language as a label names it** - "Français", "Español" - reading CoreBundle's `language_name` where they read Twig's `locale_name`, which gives the lowercase form a sentence uses (10/09/2026)
- The "in this language" group names the language on screen rather than the one the site is written in (10/09/2026)
- **The front-end "edit this block" button opens the language being read**, `/en/pages/...` leading to `?contenu=en` rather than to the writing language's screen - where the editor would have overwritten the source text (10/09/2026)
- A block owned by another bundle - a share-buttons panel, a form, a legal model - keeps opening its own screen, none of them having a language yet (10/09/2026)
- **The language menu now shows on a screen with no `Page` behind it**: a shop listing, a product sheet, a campaign, a basket - `General:Languages` falls back on `screen_languages()`, a page keeping the languages it was really translated into (10/09/2026)
- **A menu item pointing at another bundle's route is written in the language being read only where that route answers in it**: a shop category or a campaign not translated yet has a localised route that matches and answers 404, and the item kept pointing at it (10/09/2026)
- The rule the page items already followed, now read off the `locales` a linkable route declares (10/09/2026)
- A route with no localised twin - a basket, a token url - is generated exactly as it always was (10/09/2026)
- **This site's own page links follow the language being read**, `PageLinkLocalizer` applying to a card, a call to action and a word linked inside a rich text the rule `MenuExtension` already applied to a menu item (10/09/2026)
- Only a page really written in that language: a localised url answers for nothing else, so an untranslated page keeps the writing language's link rather than one the visitor lands on a 404 from (10/09/2026)
- A query string and an anchor travel with the link; an external url, a mailto, a bare anchor and another bundle's path are given back untouched (10/09/2026)
- `PagePublicUrlResolver::resolve()` takes a language, and `resolveAll()` gives one url per language a page was written in - what a health check walks (10/09/2026)
- `PageEditUrlResolver::resolve()` takes a language too, opening the screen that language is written on (10/09/2026)
- **Every page-level check now walks one row per page and per language it was written in**, `PageHealthCheckTargets` holding that walk once for the five providers that shared it (10/09/2026)
- A page read at `/en/pages/...` is another title, another prose and another set of links, so it earns a row of its own (10/09/2026)
- PageSpeed, mixed content, W3C HTML, W3C CSS and the dev-profile paths all read from it (10/09/2026)
- Each row is labelled with the language in its own words, "Nos ateliers" and "Our workshops (English)" being two rows of the same dashboard (10/09/2026)
- And each links back to the screen that language is written on, `?contenu=en`, rather than to the writing language's (10/09/2026)
- The unconfigured-site-url guard is said once there rather than in four providers (10/09/2026)
- **A language screen carries that language's own bilan**, `PageHealthCheckPanelType` taking a `content_locale` the way `PageQrCodeType` already did - the rows being stored by url, and that language read at one of its own (10/09/2026)
- Only PageSpeed's quota grows with the number of languages (10/09/2026)
- The translation bilan itself stays one row per page, stored under the writing language's url: how far a page has been translated is one answer for the whole page, not one per language (10/09/2026)
- `PageController` delegates its three language rules to CoreBundle's `LocalizedRouteNegotiator`, and its routes read `c975l_config.locales_pattern` (10/09/2026)
- `PageRepository::findAllOrdered()` states what it gives back (10/09/2026)
- The "edit this block" button reads the `_locale` route attribute rather than `getLocale()`, so a preview no longer opens the session's language (10/09/2026)
- A localised link to the home page lands on the site root, `PageLinkLocalizer` going through `PagePublicUrlResolver` rather than through the router (10/09/2026)
- `PageHealthCheckTargets` and `PageDevProfilePathProvider` preload the translations, one query per language rather than one per page (10/09/2026)
- A content-quality row carries the language it was read in (`PageLocaleSource`), so its "go to the block" links open that language's screen (10/09/2026)
- **The page translation parcours walks the group acting on every language**, one step between the language bar and the title (10/09/2026)
- It walks the sharing summary too, a page's fourth translatable field (10/09/2026)
- The language screen's help text says which fields reach beyond the language on screen (10/09/2026)
- The health-check step says each language screen carries the bilan of its own url (10/09/2026)
- The translation parcours names the site's own "edit this block" button as a way in (10/09/2026)
- The README and the `c975l-site-pages`/`c975l-site-seo`/`c975l-site-menus` skills describe the localised links and the per-language rows (10/09/2026)
- **An item detail confirms its language before its blocks render**, so their links are read in it (10/09/2026)
- `PageController`'s gates and language negotiation move to one `gate()` both the page and the item detail pass through (10/09/2026)
- `PageTranslator::value()` reads one translated field through the cache `preload()` fills, where `all()` cost a query per page and per language (10/09/2026)
- `PageLinkLocalizer` remembers the page behind a slug for the request, a rich text paying one query per internal link before (10/09/2026)
- The guided visit narration is shipped in Spanish, `site_narration.es.xlf` carrying the 84 keys (10/09/2026)
- A test ties the "in this language" step's `highlight` to the class the controller sets, the only selector of the bundle nothing checked (10/09/2026)
- Tests cover the language a block locator is given, the language a health-check panel is asked for, and a block's repeated texts (10/09/2026)
- The page translation walkthrough's blocks step points at a marker `PageCrudController` sets (11/09/2026)
- The collection walkthrough names the list's "Translate" button (11/09/2026)
- Tests tie both language bars' markers to the templates writing them, and cover `CollectionItemTranslator` (11/09/2026)

## v8.14.0

The bar offers the languages a page was written in

- New `General:Languages` component in the navbar, one link per language the page was written in, drawn from `page_languages()` (10/09/2026)
- Shown on both bars: inside the menu's items, so it follows the mobile dropdown, and on the fallback one (10/09/2026)
- Each link is the bare url carrying `?_locale=xx`, kept in session by ConfigBundle's `LocaleListener`, never that language's own `/en/...` (10/09/2026)
- Nothing is rendered on a site declaring one language, on a page nobody translated, and on any screen with no `Page` behind it (10/09/2026)
- No menu on a collection item's detail view, nor in preview (10/09/2026)
- `sass/_menu.scss` draws the menu with classes of its own rather than the `menu-item`/`menu-link` pair (10/09/2026)
- The layout hands a `navbarPage` over to the navbar, declared by the template (10/09/2026)
- The `c975l-site-menus` skill and the README describe the menu and the url it links to (10/09/2026)
- `PageController::writingLanguage()` reads `_locale` from the query as well as the session, so the first click moves the visitor (10/09/2026)
- **`TranslationHealthCheckProvider` counts the texts a media carries**, `label`, `description` and `alt`, which CoreBundle now stores as `ui_media` - a page whose grid was translated and whose every card is still in the writing language used to be reported as done (10/09/2026)
- Requires `c975l/core-bundle` `^1.27.0`, which is what ships `MediaTranslator` (10/09/2026)
- **The page translation parcours walks the pictures' texts**, one step between the blocks and the save (10/09/2026)
- It points at `[data-media-translation]`, the marker CoreBundle puts on each media translation sub-form (10/09/2026)
- Its label and description ship in `site.en/fr/es`, its narration in `site_narration.en/fr` (10/09/2026)
- **A language screen carries a QR code of its own**, last on the screen as on the one the page is written on, pointing at that language's url (`/en/pages/...`) rather than at the writing language's - the very reason a code is scanned being to open the page on a phone (10/09/2026)
- `PageQrCodeType` takes a `content_locale`, handed to its form theme block, a theme being given the form and nothing else (10/09/2026)
- `PageCrudController::pagePath()` delegates a published page to `PagePublicUrlResolver`, which already knew the home slug and the localised route - said in one place rather than in two (10/09/2026)

## v8.13.3

The QR code answers 404 on a page that is not there

- `PageCrudController::qrcode()` answers 404 when the url names a page that is gone (09/09/2026)
- `PageCrudControllerTest` covers the qrcode of a missing page (09/09/2026)

## v8.13.2

A label's ink follows the palette, not a fixed grey

- `--label-color` mixed out of `--text` and `--background` instead of a fixed grey (09/09/2026)
- The dark theme no longer restates `--label-color` (09/09/2026)
- The email footer states its grey instead of reading `--label-color` (09/09/2026)
- `c975l/core-bundle` required in `^1.26.4`, whose UiBundle no longer states `--label-color` (09/09/2026)
- README lists `--label-color` among the derived tokens (09/09/2026)
- `DarkThemeTextTokensTest` locks `--label-color` to a single mixed declaration (09/09/2026)
- `emails.css` recompiled, catching up the footer columns of v8.13.1 (09/09/2026)

## v8.13.1

A footer lays its links out in columns

- `Menu::STYLE_COLUMNS`, a third footer display style laying the menu out as a grid, one column per group of links (09/09/2026)
- `--footer-grid-columns`/`--footer-grid-rows` retune that grid's two track lists from a site's own theme (09/09/2026)
- The dashboard section carries an icon, drawn by a CoreBundle rendering its sections as submenus (09/09/2026)

## v8.13.0

A collection shows the items it holds

- `CollectionCrudController::configureResponseParameters()` hands the edit screen the collection's own items (08/09/2026)
- `collection_crud_edit.html.twig` lists them above the form, each row opening its item in `CollectionItemCrudController` (08/09/2026)
- The "Items" action is on the edit screen too, reordering and deleting staying on the items index (08/09/2026)
- New `action.add_collection_item` and `label.collection_items_empty` in the three locales (08/09/2026)
- `CollectionCrudControllerTest` covers the exposed items and the action on the edit page (08/09/2026)
- The panel caps the items it lists at 100 and links out to their index beyond that (09/09/2026)
- New `label.collection_items_truncated` in the three locales (09/09/2026)
- `Action::SAVE_AND_CONTINUE` is on the create screen, keeping a new collection on its own edit page (09/09/2026)
- The guided "Collections" project highlights `.action-saveAndContinue` rather than an items row of the index (09/09/2026)
- `CollectionCrudControllerTest` covers the cap, the total and the action on the create page (09/09/2026)
- README and `c975l-site-pages` describe the panel and its cap (09/09/2026)

## v8.12.1

The navbar carries the logo the dark page reads

- The navbar writes `logo-on-dark` beside `logo`, on the menu brand and on the fallback bar (08/09/2026)
- New `.menu-logo__on-light` and `.menu-logo__on-dark`, the stylesheet painting one per theme (08/09/2026)
- The dark logo is `loading="lazy"` and carries no `fetchpriority` (08/09/2026)
- Both logos of a pair carry the same `alt`, a hidden one being out of the accessibility tree (08/09/2026)
- A site carrying only one of the two logos paints it on either ground (08/09/2026)
- `NavbarBrandLinkTest` covers the pair and the switching classes (08/09/2026)
- New `NavbarDarkLogoTest` locks the switch in both compiled stylesheets (08/09/2026)

## v8.12.0

An ecosystem cannot hold two majors of the same uploader

- `vich/uploader-bundle` requires `^3.0` (08/09/2026)
- `c975l/core-bundle` requires `^1.25`, its Vich storage and namer having moved to the 3.0 signatures (08/09/2026)

## v8.11.1

A CSS verdict is excused on the sheet that earned it, not on the page

- `composer qa` runs `mess` and `lizard`, and `phpmd.xml.dist` drops `NPathComplexity` (07/09/2026)
- `.gitignore` the phpmd report naming how many files PDepend could not read (07/09/2026)
- New `scripts-descriptions` for `mess`, `lizard`, `lizard-ccn` and `lizard-nloc` (07/09/2026)
- `bin/ci.sh` and `.github/workflows/ci.yml` install phpmd and lizard, pinned to 1.17.31 (07/09/2026)
- New `--footer-group-flex`: a footer menu group takes a whole line by default, or a share of the row for a footer laid out in columns (07/09/2026)
- The *Block* footer style resets `--footer-group-flex`, a basis sitting on the main axis laying the groups out as tall as the width a theme gave them (07/09/2026)
- `W3cValidatorClient` counts the errors the validator's CSS3 profile predates apart as benign, under a new `benignErrors` key (07/09/2026)
- A CSS type verdict is excused per stylesheet `source`, one sheet using variables no longer covering the others (07/09/2026)
- The W3C summary names what each benign count counts, two identical "of which N actionable" having followed one another (07/09/2026)
- `PageSpeedInsightsClient` reports what Google's error body says, in place of a bare status code (07/09/2026)
- `c975l/core-bundle` requires `^1.24`, `HealthCheckErrorRow` having moved to `STATUS_WARNING` (07/09/2026)
- The five health check provider tests expect a warning where a call that never answered was ranked an error (07/09/2026)
- `W3cValidatorClientTest` and `PageSpeedInsightsClientTest` cover the per-sheet verdict and the error body (07/09/2026)
- `W3cCssHealthCheckProviderTest` covers the benign error breakdown in the summary (07/09/2026)

## v8.11.0

A translated title opens a language, and the site names its publisher

- Home page publishes a schema.org publisher/WebSite graph, `site_json_ld()` and `SiteSnippetBuilder` (04/09/2026)
- New `site-schema-type` config: `Organization`, `Person`, `ProfessionalService` or `LocalBusiness` (04/09/2026)
- `hreflang` names only the languages a page's title was translated into (04/09/2026)
- [BC-Break] `/{lang}/pages/{slug}` answers 404 for a page that language was not written in (04/09/2026)
- [BC-Break] `PagePublicUrlResolver::resolveAlternatesForSlug()` removed, a collection detail view declares no language (04/09/2026)
- [BC-Break] `PagePublicUrlResolver`, `SitePageSitemapProvider` and `PageTranslator` take one more constructor argument (04/09/2026)
- A menu keeps the writing language's url for a page nobody translated (04/09/2026)
- The site graph survives an invalid UTF-8 byte typed into a setting (04/09/2026)
- The four navbar and preconnect settings leave the *Général* drawer for a *Site* one of their own (04/09/2026) **Needs `c975l/core-bundle` ^1.22.1, then `c975l:config:load-all`**
- `healthcheck-pagespeed-api-key` moves from *Sécurité* to *Bilan de santé* (04/09/2026) **Needs `c975l/core-bundle` ^1.22.1, then `c975l:config:load-all`**
- New `translations/config.{en,es,fr}.xlf`, holding `label.group_site` and `label.group_health_check` (04/09/2026)

## v8.10.5

The brand ink is lightened once, not token by token

- Every rule painting brand-colored text reads UiBundle's `--primary-ink` rather than `--primary` (03/09/2026)
- `sass/_theme-dark.scss` lightens `--primary-ink` alone, in place of the four tokens it declared one by one (03/09/2026)
- The burger's focus ring, a `.jumbotron`'s border, a blockquote's bar and the table rules join them (03/09/2026)
- The scaffolded `site.css` offers the three tokens at their new default (03/09/2026)
- New `PrimaryInkRoleTest`, failing on any ink property under `sass/` that reads `--primary` (03/09/2026)
- `DarkThemeTextTokensTest` and `TextInkTokensTest` lock the token rather than each ink (03/09/2026)
- `TextInkTokensTest` locks the three inks in the scaffolded `site.css` too (03/09/2026)
- The Readme and `c975l-site-layout` state the ink/fill split (03/09/2026)
- `c975l/core-bundle` requires `^1.22` (03/09/2026)
- The print reset blacks out `border-color` (03/09/2026)

## v8.10.4

The lead line and the fallback site name follow the title weight

- `.lead` takes `--font-title-weight` rather than `bold`, like the headings it shares its family with - `normal` by default (03/09/2026)
- `.nav-simple-name` takes it too; `.menu-site-name` keeps `bold`, being set in the body family (03/09/2026)
- New `TitleWeightTest`, locking the three title-family rules on the token in the compiled stylesheets, and `.menu-site-name`'s `bold` beside them (03/09/2026)

## v8.10.3

Two guided steps and a language bar point at what is drawn

- The language bar of the translation screen is shown as soon as there is a language to translate into, `> 1` having hidden it on every bilingual site (03/09/2026)
- The blocks step of `site-page-translation` highlights `#Page_blocks`, a translation screen carrying no sort group (03/09/2026)
- The brand step of the page-menu project carries no highlight, its create button existing only for a location not created yet (03/09/2026)

## v8.10.2

The one-off that carried the old texts across is gone

- `c975l:site:content:adopt-config-texts` and its test removed (02/09/2026)
- The Readme and the two skills no longer name it (02/09/2026)

## v8.10.1

A check says what is true now, an e-mail speaks the reader's language

- **This bundle's own javascript is now run rather than read**, through the harness `c975L/UiBundle` ships (`Testing\JsCase`, hence the `c975l/core-bundle` floor at `^1.21` and `chrome-php/chrome` in `require-dev`): 18 scenarios over its three scripts, where it had none. All this bundle declares is where its assets are (`tests/Assets/JsCase`) - its controllers are then served beside UiBundle's in a real headless Chrome, and a scenario reads back what they made of the DOM (02/09/2026)
- The guarantee that earns it is the one `sitemap-fields.js` is written around: a locked field is `readonly` and never `disabled`, because a disabled control is not submitted and every save of a non-referenced page would wipe its frequency and its priority. A `FormData` built off the locked form now says so, where the file could only be read for the attribute it avoids (02/09/2026)
- `publication-switch.js` is held to the same over an index row: an unpublished row arrives unreferenced and locked whatever the database still holds, is given its switch back when published again without being answered for, and a list not showing the reference column is simply left alone (02/09/2026)
- `SitemapFieldsLockTest` was narrowed to what a scenario cannot see rather than kept alongside: the readonly, the aria, the tab order and the dimming are now proven by running the controller, and what stayed is the absence of any style written from script - dropped silently by the back-office nonce - the absence of a true `disabled`, and the one cross-bundle fact a scenario mounting its own markup can never establish, that `.ui-field-locked` is actually painted by UiBundle's `management.css` (02/09/2026)
- **The four sentences wrapping every e-mail leave the configuration**: `email-text-no-spam`, `email-text-hello`, `email-text-closing` and `email-text-sent-by` were config entries the layout read through `config()` - and a config entry carries no language, so a bilingual site said them in one language to everyone. Each is now an `EmailTemplate` of its own, one row per declared language (`EmailLayoutTemplateProvider`, seeded by `c975l:ui:email-templates:ensure`), written on the screen where the rest of a site's e-mails are written. `fullLayout.html.twig` reads them through `email_template_body()`, and the `%site%` placeholder becomes the `{{ site }}` a template resolves at render time (02/09/2026)
- They now ship with real wording in `fr`/`en`/`es`, where the config entries deliberately shipped empty: what made ready-made paragraphs wrong was that one value served every language, which one row per language answers. A site wanting none empties the row, and `ensure` never rewrites a template that already exists (02/09/2026)
- **The site's tagline leaves the configuration too**: `site-tagline` was a config entry the navigation bar read through `config()`, so it too said one thing in one language. It is now the blocks of a fifth menu location, `navbar-brand` - the line under the site's name - written in the menus screen and translated like every block. `.menu-site-tagline` keeps its markup and its place; the section gutter and the lead-in paragraph's own scale and accent bar are turned off there through their custom properties, a block arriving with a page section's markup (02/09/2026)
- **New `c975l:site:content:adopt-config-texts`**, which moves what a site already wrote into the row of its own language - and the tagline into the menu it creates for it - then deletes the entries. It never deletes a text with nowhere to go: run before `c975l:ui:email-templates:ensure` has created the rows, it reports and leaves them. A one-off, meant to be taken out with its line in the deployment once the fleet has run it (02/09/2026)
- **`c975l:site:pages:import-defaults` seeds one set of pages, not one per language**: a page is one page in every language - one row, one set of blocks, its other languages living beside it (see `PageTranslator`) - so a bilingual site was given two legal notices pointing at the same model, and, on `contact`, the one slug the French and English sets share, two rows the flush refused with a duplicate key. The whole command went down with it, on every site declaring two languages. The set imported is the site's own language's, falling back on the first declared one this bundle ships pages for; the legal models were already resolved per locale at render time, so nothing is lost (02/09/2026)
- **Two steps pointed at a TomSelect wrapper the back office never draws**: `#Page_changeFrequency` and `#Menu_style` are plain `ChoiceField`s, rendered as native selects - visible, and pointable directly. Only an association asking for `autocomplete()` is wrapped, and its id carries the suffix anyway; the guard test asserted the opposite and let the two through (02/09/2026)
- **One page is seeded already in the bin**: a bin that has never been used shows an empty screen, where the two things it is for - putting a page back, or removing it for good - both have nothing to act on. The guided project's last step pointed at a button no row carried, its own fourth step having emptied the bin one line above (01/09/2026)
- **Every provider listing the site's pages is now exhaustive** (`w3c-html`, `w3c-css`, `content-quality`, `mixed-content`, `pagespeed`, `translations`): a page moved to the bin or unpublished leaves `PageRepository::findAllOrdered()`, so nothing ever came to replace its last row and the dashboard kept showing that verdict as current, dated by a run that never checked it - `HealthCheckRunner` now drops the rows of a url the run no longer returns (01/09/2026)
- `SiteMediaUsageProvider` marks the usages held by a page in the bin, which is what lets UiBundle's media library leave those medias out of its gallery and `svg-fonts` skip them - reported rather than dropped, so the media stays undeletable (01/09/2026)
- A site url that is missing, or not https for `mixed-content`, throws instead of returning an empty list: an exhaustive kind reads an empty run as "every stored row is stale" and would have cleared its whole history on a misconfigured install (01/09/2026)
- The fixtures, the Readme's preconnect example and `CollectionItemImportCommand`'s comment no longer name the maintainer's own sites, `example.com` and a neutral project standing in their place (01/09/2026)
- **The four sentences wrapping an e-mail are `html` blocks, not `text` ones**, whose line breaks and bold site name used to go out as visible tags (`c975l/core-bundle` `^1.21.1`) (02/09/2026)
- `EmailLayoutProvider` passes the language the body was rendered in down to those four sentences, which followed whichever row the database returned first (02/09/2026)
- `c975l:site:content:adopt-config-texts` writes the old rich-text entries into `html` blocks, and leaves the tagline entry in place when the `navbar-brand` menu already carries blocks (02/09/2026)
- New guided projects `site-page-translation` and `site-menu-translation`, plus two steps writing the baseline under the site's name (02/09/2026)
- New `NarrationCatalogueTest`, a narration key missing from a locale showing nowhere until a film is shot (02/09/2026)
- `DefaultPagesImporter::getDefinitions()` split into one method per locale (02/09/2026)

## v8.10.0

A page and a menu are said again in another language

- A page is translated on its own edit screen, opened on another language: the same fields in the same places (31/08/2026)
- A field says what that language already holds, or the source text between brackets where it says nothing yet (31/08/2026)
- A language selector sits at the top of the edit screen, naming each language in its own (31/08/2026)
- New Translate action on the Pages index, opening the first declared language (31/08/2026)
- `PageCrudController::configureFields()` yields the page's own two texts and its blocks alone, unmapped and through `BlockType`'s `translation_locale` (31/08/2026)
- The page's two texts are staged rather than stored, written on the flush that saves the page (31/08/2026)
- A language screen offers neither "+" nor bin, and never prunes the page's blocks (31/08/2026)
- New `PageTranslator`, over UiBundle's `ContentTranslator` (31/08/2026)
- New `TranslationController`, writing a menu's own labels, and the Translate action of the Menus index (31/08/2026)
- The `menu_link` block declares its `label` translatable (31/08/2026)
- New `TranslationHealthCheckProvider`, kind `translations`: one row per published page, plus one per menu (31/08/2026)
- New `PageTranslationPurgeListener`: a page takes its translations with it (31/08/2026)
- New `PageTranslationExtension`: `page_title()`, `page_summary()` and `page_alternates()` (31/08/2026)
- `page.html.twig` reads its title and its summary in the language being served (31/08/2026)
- New `page_home_localized` and `page_display_localized` routes, prefixed by the language being read (31/08/2026)
- New `c975l_site.locales_pattern` parameter, leaving out the writing language, whose bare urls stay the only ones (31/08/2026)
- `PageController` answers the bare urls in the writing language (31/08/2026)
- A visitor asking a bare url in a translated language is redirected to that language's url, query string along (31/08/2026)
- A regional `Accept-Language` (`en-GB`) is recognised as its language, through `getPreferredLanguage()` (31/08/2026)
- The bare urls carry `Vary: Accept-Language` (31/08/2026)
- `MenuExtension` generates the localised routes when a page is read in another language (31/08/2026)
- `MenuExtension` reads a derived menu label through `PageTranslator` (31/08/2026)
- New `PagePublicUrlResolver::resolveAlternates()`, naming a page in every declared language (31/08/2026)
- New `PagePublicUrlResolver::resolveAlternatesForSlug()` for a collection item's detail view (31/08/2026)
- `PagePublicUrlResolver` and `PageController` read their languages from `SiteLocales` (31/08/2026)
- The page carries an `hreflang` group in its head, and the sitemap an `alternates` key per url (31/08/2026)
- The sitemap declares a translated page once per language, each entry carrying the whole group (31/08/2026)
- `c975l/core-bundle` requires `^1.20` (31/08/2026)
- Added the `action.translate`, `label.menu_translation`, `description.menu_translation`, `label.page_translation_help`, `label.page_translation_nothing`, `label.page_translation_saved`, `label.page_translation_missing` and `label.page_translation_complete` keys to the three locales (31/08/2026)
- `SkillsTest` now recognises a typed class constant (31/08/2026)
- Added `tests/LocalesPatternTest.php`, `tests/Service/PageTranslatorTest.php`, `tests/Twig/PageTranslationExtensionTest.php`, `tests/Listener/PageTranslationPurgeListenerTest.php`, `tests/Controller/Management/TranslationControllerTest.php` and `tests/Management/TranslationHealthCheckProviderTest.php` (31/08/2026)
- `PageCrudControllerTest` covers the language screen, its fields, the brackets and the blocks it never removes (31/08/2026)
- `PageControllerTest`, `MenuExtensionTest`, `PagePublicUrlResolverTest` and `SitePageSitemapProviderTest` cover the localised urls, the redirect and the groups (31/08/2026)
- Added `PageTranslationExtension` to `TwigFunctionRegistrationTest` (31/08/2026)
- The README gains a Languages section, and the four skills the urls, the Translate screens and the new check (31/08/2026)

## v8.9.0

`twig_content` only includes the site's own templates

- **`twig_content` no longer includes an arbitrary path**: only the site's own templates, under `templates/`, are accepted (30/08/2026) [Breaking change]
- New `TwigContentTemplateChecker`, and the `site_twig_content_allowed()` Twig function guarding `TwigContent.html.twig` (30/08/2026)
- `TwigContentType` refuses the path on the screen that writes it (30/08/2026)
- `@c975LSite/examples/` stays accepted, the only bundle path allowed (30/08/2026)
- Added the `label.template_path`, `label.template_path_help` and `label.template_path_refused` keys to the three locales (30/08/2026)
- Added `tests/Service/TwigContentTemplateCheckerTest.php` (30/08/2026)
- A refused path is logged and shown to the signed-in admin, instead of the section vanishing silently (31/08/2026)
- `TwigContentExtension` declares its function with `#[AsTwigFunction]`, like the bundle's other extensions (31/08/2026)
- Added `tests/Form/Block/TwigContentTypeTest.php` (31/08/2026)
- New `sass/block-thumbs.scss`: one silhouette per block kind for the visual picker (31/08/2026)
- `StylesheetProvider` implements `BundleStylesheetManagementProviderInterface` and contributes that sheet under `ui.management_stylesheet` (31/08/2026)
- The README shows the bundle's blocks as one image (31/08/2026)
- New guided step on ordering a collection's items (31/08/2026)
- New guided step on exporting the pages as SQL, CSV or JSON (31/08/2026)
- Added the `label.guided_step_collection_order` and `label.guided_step_content_export_formats` keys to the three locales (31/08/2026)
- Reworded `description.guided_step_page_creation_reopen` (31/08/2026)
- `exportSql()` and `exportJson()` align on `site-role-admin`, as `exportCsv()` and `exportSelection()` already do (31/08/2026)
- The `export` and `publishAsReplacement` action groups carry their class through `addCssClass()`, which EasyAdmin does not overwrite (31/08/2026)
- `c975l/social-bundle` leaves `suggest`, taken over by CoreBundle's own (31/08/2026)
- `OptionalBundleTemplateTest` only attests to the absence of the `require` (31/08/2026)
- New `phpmd.xml.dist`, and the `phpDoc.parseError` ignore its markers call for in both PHPStan configs (31/08/2026)
- `.codacy.yaml` excludes the repository root's own `public/`, `tests/` and `vendor/` (31/08/2026)
- `basic.js`'s console shim no longer shadows `window.console` (31/08/2026)
- `PageController::renderPage()` and `SkillsTest::ecosystemSources()` split out, under PHP Mess Detector's NPath threshold (31/08/2026)
- `MenuExtensionTest::createExtension()` resolves its collaborators through a defaults array (31/08/2026)

## v8.8.1

A page outlives whoever wrote it

- `PageCrudController` names the Pages screen with `label.page`/`label.pages` instead of the class name (30/08/2026)
- `Page::$user` is joined `ON DELETE SET NULL`, so deleting a user no longer is blocked by the pages they wrote (30/08/2026) [Needs db update]
- Duplicating a page keeps its hidden blocks hidden (30/08/2026)

## v8.8.0

A demo site is handed pages to browse and a collection to fill

- New `SiteDemoFixtureProvider` (`c975L\UiBundle\Contract\DemoFixtureProviderInterface`): three published pages carrying their blocks, and a collection of three items with their pictures (28/08/2026)
- The collection is read by a `collection` block on "nos-services" (28/08/2026)
- One page is slugged "home", which `PageController::home()` serves "/" from (28/08/2026)
- Menus are deliberately left out of the dataset (28/08/2026)
- The demo pages carry written-down creation dates (28/08/2026)
- The demo pages are left out of the index (28/08/2026)
- The pictures are handed over as a temporary copy of what `PlaceholderMediaProviderInterface` declares (28/08/2026)
- The home page says what a demo is through two `alert` blocks, editable like the rest (28/08/2026)
- Added the `label.site_sample_*` keys to the three locales (28/08/2026)
- Requires `c975l/core-bundle` `^1.18` for `DemoFixtureProviderInterface` (28/08/2026)
- "Export selection" now leads the index's batch bar, delete reading last (28/08/2026)
- Added `--calculator-gutter` and `--bs-font-monospace` to `ScaffoldThemeTest`'s known tokens (28/08/2026)
- Added `tests/Service/SiteDemoFixtureProviderTest.php` (28/08/2026)

## v8.7.6

MenuCrudController uses null-coalescing assignment

- `MenuCrudController` normalizes an absent `blocks` key with `??=` (28/08/2026)

## v8.7.5

Logo modified

## v8.7.4

Emails name the host their pictures and links hang from

- `fullLayout.html.twig` pipes the rendered email through `absolute_urls(config('site-url'))` (26/08/2026)
- Requires `c975l/core-bundle` `^1.17.5`, which declares the `absolute_urls` filter (26/08/2026)
- The README, the layout skill and the menus skill state that an email's paths are made absolute (26/08/2026)
- The content-quality tests hand the analyzer its external-link check schedule (26/08/2026)

## v8.7.3

Fixes the page share image and the redirect left by a renamed draft

- Fixed `PageCrudController` breaking the edit screen of a page whose share image had been uploaded (25/08/2026)
- The share image is drawn by CoreBundle's `OgImageField`, on the write screens alone (25/08/2026)
- `PageCrudController` only creates a redirect from the old slug when the page was already published before the save (25/08/2026)
- Requires `c975l/core-bundle` `^1.17.2`, which declares `OgImageField` (25/08/2026)

## v8.7.2

The tooling is CoreBundle's

- `eslint.config.mjs` aligned on CoreBundle's, five globals more (25/08/2026)
- `.codacy.yaml` and `.stylelintrc.json` aligned on CoreBundle's (25/08/2026)
- `**/public/**` ignored rather than `public/**` by eslint, Codacy and stylelint (25/08/2026)
- Codacy also excludes `**/tests/**` and `**/*.tpl.php` (25/08/2026)
- Added `.markdownlint.json`, export-ignored from the dist archive (25/08/2026)
- Rector caches in `.rector.cache`, inside the repository (25/08/2026)
- `composer rector` drops `--clear-cache` (25/08/2026)
- `bin/ci.sh` aligned on CoreBundle's, leaving `.rector.cache` out of the copy (25/08/2026)

## v8.7.1

Requires the core-bundle release declaring the privacy settings

- Requires `c975l/core-bundle` `^1.16`, which declares `url-privacy-policy` and `site-has-accounts` (24/08/2026)

## v8.7.0

The e-mail footer carries what the law asks by default

- The e-mail footer prints the identification read from `site-owner` (24/08/2026)
- It prints under it a link to the page `url-privacy-policy` names, skipped while that setting is empty (24/08/2026)
- `fullLayout.html.twig` gains an empty `emailUnsubscribe` block where a prospection e-mail places its way out (24/08/2026)
- The `email-footer` Menu built in the back-office is rendered above those blocks instead of standing in for them (24/08/2026)
- Dropped the `email-text-legal` setting, said by `site-owner` already (24/08/2026) [BC-Break] [Needs db update]
- `SiteAlertProvider` also asks for a published page carrying the `france/privacy-policy` model (24/08/2026)
- `c975l:site:create` asks for `site-has-accounts` and `url-privacy-policy` (24/08/2026)
- Dropped `text.gdpr` from the three `site` catalogs (24/08/2026)
- `EmailFooterTest` locks the identification, the privacy link, the unsubscribe hook and their order (24/08/2026)

## v8.6.1

The guided projects move onto the 2000 block reserved for this bundle

- The nine guided projects run at 2010 to 2090, the 2000 block `GuidedProjectProviderInterface` reserves them (23/08/2026)
- Their header reads the range from that docblock instead of restating it (23/08/2026)
- `SiteGuidedProjectProviderTest` locks the new orders and the 2000-2999 bounds (23/08/2026)

## v8.6.0

The layout extends core-bundle's instead of writing its own document

- `@c975LSite/layout.html.twig` extends `@c975LUi/layout.html.twig` rather than writing its own document (23/08/2026) [BC-Break]
- The whole `<head>` is core-bundle's, this layout keeping `header`, `navigation`, `container` and `footer` (23/08/2026)
- It hands `ogImageMedia`, `headingDisplayed`, `bodyClasses` and `bodyControllers` over to the parent (23/08/2026)
- The layout appends to `bodyClasses` and `bodyControllers` rather than assigning them, an app layout keeping what it declared (23/08/2026)
- `{% block title %}` is the `<title>` tag, the `<h1>` moving to `{% block heading %}` (23/08/2026) [BC-Break]
- The `<base href>` is gone (23/08/2026) [BC-Break]
- The `display` variable is gone, with the `pdf` branches it gated (23/08/2026) [BC-Break]
- Matomo and the cookie banner are rendered by core-bundle's layout instead of the `Footer` component (23/08/2026)
- Dropped the eight head, flash and share-image tests core-bundle's own lock now (23/08/2026)
- `UPGRADE.md` walks an app through the three (23/08/2026)
- Two cases locking the layout's parent and that it writes no document of its own (23/08/2026)
- `restore` and `deletePermanently` ask for `site-role-admin` where the other page actions ask for `site-role-editor` (23/08/2026) [BC-Break]
- `UPGRADE.md` covers that role change too (23/08/2026)
- The contact notification reads its heading from `label.form_new_message`, the very key its subject line uses (23/08/2026)
- `DefaultPagesImporter` declares its email template through `EmailTemplateProviderInterface` (23/08/2026)
- It keeps implementing `FormBlockDependencyProviderInterface` alongside it, an imported `form` block seeding its Form again (23/08/2026)
- The pencil over a form block opens the Form's own screen rather than the Page form's one line about it (23/08/2026)
- Two cases added to `tests/Management/SiteBlockEditUrlProviderTest.php` (23/08/2026)
- `MadeBy` takes its label from core-bundle's `made_by_label()` instead of hardcoding `label.made_by` (23/08/2026)
- Added `label.powered_by` to the three `site` catalogues (23/08/2026)
- Requires `c975l/core-bundle` `^1.15` for that function (23/08/2026)
- The `c975l-site-layout` skill carries the wording and the new parent (23/08/2026)
- The four guided steps pointing at a block collection highlight `[data-ui-sort-group="block"]`, the marker UiBundle emits since it renamed them (23/08/2026)
- A case locking those four against the marker their controllers set, an id being rendered on no collection field (23/08/2026)
- The two guided steps pointing at a choice field highlight `#Entity_property + .ts-wrapper`, TomSelect clipping the select behind it (23/08/2026)
- A case reading each highlighted property's field class out of its controller, so a choice field can no longer be pointed at by its id (23/08/2026)
- The SEO check step warns that a social network caches the first preview it saw of an address (23/08/2026)
- The README carries the parent-child split, the block list and the `heading` rename (23/08/2026)
- The `c975l-site-pages` skill carries the trash roles and where a block's pencil goes (23/08/2026)
- Extended `CreditsModeTest`, `NavbarBodyClassTest`, `PageCrudControllerTest` and `tests/Service/DefaultPagesImporterTest.php` (23/08/2026)

## v8.5.0

The two buttons a long page is walked with move to UiBundle

- The layout renders `Email:DebugPreview` above the flashes, an email held back by the debug mode being shown whatever sent it (22/08/2026)
- The backTop/pullDown buttons and the smooth anchor scrolling move to UiBundle's `scrollButtons` controller (22/08/2026) [BC-Break]
- `layout.html.twig` renders `<twig:c975LUi:Scroll:Buttons/>` in their place (22/08/2026)
- `basic.js` loses its three scrolling methods, keeping `htmlBoilerPlate()`, `externalLinks()` and `nl2br()` (22/08/2026)
- `sass/_addons.scss` loses the buttons' rules and the `.fade-in`/`.fade-out` classes (22/08/2026)
- `sass/_variables.scss` loses the `--back-pull-*` tokens (22/08/2026)
- Removed `public/images/up-arrow.png` and `down-arrow.png` (22/08/2026)
- The scaffold's `themes/site.css` and the README drop the `--back-pull-*` tokens (22/08/2026)
- `SmoothAnchorScrollTest` and `BottomBarOffsetTest` moved to UiBundle with what they guard (22/08/2026)
- `c975l/core-bundle` required in `^1.14` (22/08/2026)
- The dark ambience takes the button inks derived from its own palette, falling back on the light ones (22/08/2026)
- `--button-secondary-color` and `--button-secondary-icon-invert` read the `--c975l-*` chain in both modes (22/08/2026)
- The dark ambience no longer restates the alerts, the tints of `_variables.scss` standing in both modes (22/08/2026)
- An alert's icon keeps its dark silhouette, the tint it sits on having stayed light (22/08/2026)
- A flash label outside the four tinted variants falls back on a tinted one, an unknown one on `info` (22/08/2026)
- The layout's `<h1>` takes `.container`'s own 15px gutter, no longer running into both edges on a phone (22/08/2026)
- Each dashboard entry of `MenuProvider` names `site-role-editor`, the bar its own crud screen states (22/08/2026)
- `MenuProvider` takes `ConfigServiceInterface` (22/08/2026) [BC-Break]
- Added `FlashVariantTest` (22/08/2026)
- `MenuProviderTest` covers the role each entry names (22/08/2026)
- The README and the layout skill state the flash variants and the scroll buttons' move (22/08/2026)

## v8.4.7

The layout no longer opens a session to read the flashes

- The flashes block is only read for a visitor carrying the session cookie, or a request that started the session itself (21/08/2026)
- Added `FlashesSessionGuardTest` (22/08/2026)
- The README and the layout skill state the flashes block's session guard (22/08/2026)

## v8.4.6

PHPStan reads its exceptions from one file instead of two

- Removed `phpstan-baseline.neon` in favour of an ignore in `phpstan.dist.neon` (21/08/2026)
- `layout.html.twig` writes a `<link rel="alternate" hreflang>` per entry of an `alternates` map (language code => absolute url) the rendering template hands it, next to the canonical (21/08/2026)
- Added `CollectionItem::getUpdatedAt()` (21/08/2026)

## v8.4.5

A page and a menu read their nested blocks in one go

- `PageRepository::findOneBySlug()`, `findOneBySlugForDisplay()` and `findOneByIdWithBlocks()` preload the slots of the page's blocks (19/08/2026)
- `MenuRepository::findOneByLocation()` preloads them too, instead of joining the first level of them only (19/08/2026)
- `MenuExtension` reads a location's Menu once for its blocks and its style alike, the two being cached under keys of their own (19/08/2026)
- `FooterMenuGroupTest` and `MenuExtensionTest` cover both (19/08/2026)
- Dark mode fills `--icon-filter`, whitening an icon laid on the page itself (20/08/2026)
- Added `label.accept_tou`, the terms-of-use checkbox of the basket validation showing its key (20/08/2026)
- The scroll buttons step over a bar fixed at the bottom of the viewport, reading `--bottom-bar-height` (20/08/2026)
- `basic.js` leaves a link changing the query alone, instead of taking it for a same-page anchor and cancelling it (20/08/2026)
- `basic.js` pushes the whole address, a relative one resolving against the `<base href>` and losing the path (20/08/2026)
- Added `SmoothAnchorScrollTest` (20/08/2026)
- Removed `collection-item-sort.js`, UiBundle's `ea-index-sort.js` reordering the collection items index (20/08/2026)
- `reorder` reads a `group` key and answers the persisted positions (20/08/2026)
- `c975l/core-bundle` is required from `^1.13` (21/08/2026)
- The README and the layout skill state who sets `--bottom-bar-height` and who reads it (21/08/2026)
- The pages skill states the index's reorder contract with `ea-index-sort.js` (21/08/2026)
- Added `PageBlockPreloadTest`, `BottomBarOffsetTest` and `DarkIconFilterTest` (21/08/2026)
- `AdminControllersRegistrationTest` covers the sort controller left to UiBundle and the index's reorder attributes (21/08/2026)
- `PageCrudControllerTest` and `MenuCrudControllerTest` read UiBundle's renamed `data-ui-move-*` row attributes (21/08/2026)

## v8.4.4

A collection item's image is looked for on the server

- Added `CollectionFilesHealthCheckProvider`, kind `files-site` (19/08/2026)
- A collection item whose image is gone from the server is reported as an error (19/08/2026)
- A collection item's health check row is prefixed by its group (19/08/2026)
- Added `CollectionItemRepository::findWithFilename()` (19/08/2026)
- `c975l/core-bundle` is required from `^1.12.5` (19/08/2026)
- Added `CollectionFilesHealthCheckProviderTest` (19/08/2026)
- The README and the SEO skill document the `files-site` check (19/08/2026)
- The README and the SEO skill drop the `deployment` row, moved to `c975l/core-bundle` (19/08/2026)
- The pages skill points at the check from its collections section (19/08/2026)

## v8.4.3

The CI stops downloading again what it downloaded an hour ago

- Composer's archive cache is carried from one CI run to the next (17/08/2026)
- The workflow runs on a push to main and on pull requests only (17/08/2026)
- A CI run superseded by the next push is cancelled (17/08/2026)
- `COMPOSER_TOKEN` dropped from the setup-php step (17/08/2026)
- The workflow's `GITHUB_TOKEN` is pinned to `contents: read` (17/08/2026)

## v8.4.2

The CI downloads its dependency archives authenticated

- `setup-php` gets a `COMPOSER_TOKEN`, so Composer downloads through the workflow's token (17/08/2026)

## v8.4.1

A sticky navbar sticks, and an overlapping one is painted on top

- `sticky` and `absolute` navbars set `--navbar-z-index` to 1000 (17/08/2026)
- The `<header>` wrapping a sole sticky bar takes the `position: sticky` (17/08/2026)
- `NavbarHeightTest` covers both rules and the header's single child (17/08/2026)
- The README and the menus skill state what an overridden `header` block opts out of (17/08/2026)

## v8.4.0

The bundle documents itself for the coding agents installing it

- Four skills ship in the package, split by subject: layout, pages, menus and SEO (17/08/2026)
- `SkillsTest` checks every path, route, config slug, command, class member, Twig function, block kind and component they quote (17/08/2026)
- A name belonging to another c975L package is checked against the installed vendor tree (17/08/2026)
- README documents where an agent reads the skills from (17/08/2026)
- `PageCrudController::restore()` and `deletePermanently()` check a csrf token carried in their url (17/08/2026)

## v8.3.5

A duplicated page keeps its columns and everything inside them

- `PageCrudController::cloneBlock()` clones a block's slots, down the whole tree (15/08/2026)
- `PageCrudControllerTest` covers a nested container's copy (15/08/2026)
- The README states what the "Duplicate" action carries over (15/08/2026)

## v8.3.4

A shared page states its picture's room and what it shows

- `layout.html.twig` keeps the `Media` row alongside the share image's url (14/08/2026)
- It states `og:image:width` and `og:image:height` from that row's intrinsic dimensions (14/08/2026)
- A css length typed as a dimension is left unstated (14/08/2026)
- It states `og:image:alt`, off the row's alternative text or a template's `ogImageAlt` (14/08/2026)
- The logo fallback reads `site_media('logo')` instead of a `logo` variable (14/08/2026)
- The share image url is built once for the four branches (14/08/2026)
- `PageCrudController::configureResponseParameters()` hands the edit screen a published page's `page_public_path` (14/08/2026)
- `page_crud_edit.html.twig` renders core-bundle's sharing-debugger note (14/08/2026)
- `composer.json` requires `c975l/core-bundle` `^1.11.4` (14/08/2026)
- Added `ShareImageMetaTest` (14/08/2026)
- `UrlMetadataFallbackTest` covers the logo fallback (14/08/2026)
- The README states the dimensions, the alternative text and the re-scrape note (14/08/2026)

## v8.3.3

Nine guided projects walk the back office's own screens

- `layout.html.twig` falls back on the url's own `UrlMetadata` row for the title and the summary (13/08/2026)
- It falls back on that row for the share image too, after a `Page`'s own (13/08/2026)
- `composer.json` requires `c975l/core-bundle` `^1.11` (13/08/2026)
- `_print.scss` declares `html, body` once (13/08/2026)
- `.codacy/codacy.yaml` pins `eslint@9.39.5` (13/08/2026)
- `PrintInkTest` locks the white paint's place after the reset (13/08/2026)
- Added `UrlMetadataFallbackTest` (14/08/2026)
- The README states the row's place in the title, the summary and the share image (14/08/2026)
- `_variables.scss` declares its tokens on `:root, [data-theme]` (14/08/2026)
- The scaffolded `themes/site.css` carries the same selector (14/08/2026)
- Added `ThemeScopeTest` (14/08/2026)
- `DarkThemeTextTokensTest` and `ScaffoldThemeTest` follow that selector (14/08/2026)
- The README states the selector a token is declared on (14/08/2026)
- Matomo moves to core-bundle: component, controller and the three `site-matomo-*` keys (14/08/2026)
- `Footer.html.twig` renders `<twig:c975LUi:Analytics:Matomo />` (14/08/2026)
- The layout still preconnects the Matomo origin, off core-bundle's key (14/08/2026)
- The move is stated in `UPGRADE.md` (14/08/2026)
- Added `ThirdPartySnippetsTest` (14/08/2026)
- `SiteAlertProvider` raises an alert when no published page carries the legal-notice or the cookies model (14/08/2026)
- It raises one when a `home` page exists but is unpublished or deleted, none when there is no such page (14/08/2026)
- Added `SiteAlertProviderTest` (14/08/2026)
- An unpublished legal page raises its own alert, linking to that page's form (14/08/2026)
- `PageRepository::findHomePublicationStatus()` reads the home alert's three scalars (14/08/2026)
- `_theme-dark.scss` applies its tokens to any `data-theme` scope, not only `:root` (14/08/2026)
- Added the `site-page-seo` guided project, on what a page needs to be found and shared (14/08/2026)
- Added the `site-page-health` one, on the QR code and the page's health check (14/08/2026)
- Added the `site-trash` one, on deleting a page and pulling it back out (14/08/2026)
- Added the `site-content-export` one, on exporting pages to another site (14/08/2026)
- Added the `site-footer` one, on laying the footer's items out (14/08/2026)
- The nine projects are ordered like the sidebar reads, from 50 to 74 in steps of 3 (14/08/2026)
- The trash and the export ones are gated by `site-role-admin` (14/08/2026)
- `PageCrudController` marks the QR code row with `data-page-qrcode` (14/08/2026)
- The three locales carry the new projects' labels and descriptions (14/08/2026)
- `SiteGuidedProjectProviderTest` covers the nine projects, their orders and their selectors (14/08/2026)
- The README states the nine guided projects, their `order` and their roles (14/08/2026)
- `.gitattributes` keeps the dev-only paths out of the Composer dist archive (14/08/2026)
- `composer audit-deps` reports the vulnerable and abandoned packages (14/08/2026)
- The CI runs it first, and `composer qa` opens with it (14/08/2026)

## v8.3.2

An edited collection item shows up on the site right away

- `CollectionItemSourceProvider` declares a cache tag per collection (13/08/2026)
- `CollectionCacheInvalidationListener` invalidates it on any item or collection change (13/08/2026)
- `PageController::preview()` renders outside the block cache (13/08/2026)
- `MenuExtension`, `PageExtension` and `PageHealthCheckExtension` declare their functions with `#[AsTwigFunction]` (13/08/2026)
- `composer.json` requires `symfony/twig-bundle` and `twig/twig` (13/08/2026)
- `#[Autowire(param: ...)]` replaces the `%parameter%` string form (13/08/2026)
- `rector.php` binds the Symfony and Doctrine rules with `withComposerBased()` (13/08/2026)
- `composer rector` runs with `--clear-cache` (13/08/2026)
- `scripts-descriptions` documents that flag (13/08/2026)
- `bin/ci.sh` installs the quality tools in their latest version, and prints them (13/08/2026)
- `bin/ci.sh` gives Rector a `TMPDIR` of its own (13/08/2026)
- `MenuRepository` declares its `@extends ServiceEntityRepository<Menu>` docblock (13/08/2026)
- The tests build their `RequestStack` from its constructor (13/08/2026)
- README documents the collection cache tag, the preview's opt-out and the Twig attributes (13/08/2026)
- `TwigFunctionRegistrationTest` locks the Twig function names declared by the three extensions (13/08/2026)

## v8.3.1

The fallback navbar keeps its room and its title font

- `.nav-simple` takes the same `--navbar-padding-y` room as the menu header (12/08/2026)
- `.nav-simple-name` is set in `--font-family-title` (12/08/2026)
- `.nav-simple-name` keeps a bottom margin as well as a top one (12/08/2026)
- README documents both on the fallback bar (12/08/2026)
- `NavbarHeightTest` covers the room, the font and that margin (12/08/2026)

## v8.3.0

The codebase goes through a Rector modernisation pass

- `rector.php` configures the modernisation pass over `src/`, `scaffold/` and `tests/` (11/08/2026)
- `composer rector` runs in `composer qa` and in the CI workflow (11/08/2026)
- The whole codebase goes through that pass (11/08/2026)
- The scaffold's `ThemeStylesheetProvider` also contributes `assets/styles/*.css` (11/08/2026)
- `app.css` is contributed last, whatever the alphabet says (11/08/2026)
- README documents the site's own stylesheets going through that provider (11/08/2026)
- `ThemeStylesheetProviderTest` covers both new behaviours (11/08/2026)

## v8.2.5

A navbar button keeps its own ink on its filled background

- The `primary` menu link's label reads `--navbar-btn-color` again on desktop (11/08/2026)
- README documents that its rule must stay after the navbar's label rules (11/08/2026)
- `NavbarRuleScopeTest` locks that source order (11/08/2026)
- The scaffold's `ThemeStylesheetProvider` types its `THEMES_DIR` constant (11/08/2026)
- The scaffold's tests instantiate without wrapping parentheses (11/08/2026)

## v8.2.4

Ink stays readable in dark mode, on colored bands and in print

- `--footer-text` is a stated `#fff` instead of `var(--white)` (11/08/2026)
- The mobile dropdown's `.menu-label` does the same (11/08/2026)
- The scaffold's `themes/site.css` ships `--footer-text` at its new default (11/08/2026)
- The print sheet forces black ink on white paper, pseudo-elements included (11/08/2026)
- A printed `.container` no longer reads `var(--white)` for its background (11/08/2026)
- README documents the dark palette's `--white` swap and the print sheet (11/08/2026)
- `DarkThemeTextTokensTest` covers the stated white (11/08/2026)
- Added `PrintInkTest` (11/08/2026)

## v8.2.3

A page can be laid on a ground of its own

- The four `email-text-*` configs ship empty (11/08/2026)
- README documents that an email carries the copy its own site wrote (11/08/2026)
- The layout's `<body>` offers a `bodyClass` block (11/08/2026)
- README lists `bodyClass` among the layout's blocks (11/08/2026)
- Added `BodyClassBlockTest` (11/08/2026)
- The layout asks for the style nonce beside the script one (11/08/2026)
- Turbo's progress bar stylesheet is no longer rejected under a nonced `style-src` (11/08/2026)
- README warns that a nonced `style-src` drops an app template's own `style=""` (11/08/2026)
- Added `CspNonceMetaTest` (11/08/2026)
- A `menu_link` carries a `strong` checkbox, bolding its label alone (11/08/2026)
- Added `.menu-item--strong` to `sass/_menu.scss` (11/08/2026)
- The email footer restates the rule, `_menu.scss` not being compiled there (11/08/2026)
- README documents the `strong`/`primary` pair (11/08/2026)
- `MenuLinkTypeTest` covers the `strong` field (11/08/2026)
- Added `MenuLinkStrongTest` (11/08/2026)
- `EmailFooterTest` covers a bolded link (11/08/2026)
- Added `--title-color`, which `h1`-`h6` read instead of `--primary` (11/08/2026)
- Added `--link-hover-color`, which a hovered link reads (11/08/2026)
- A link at rest reads `--link-color` instead of `--primary` (11/08/2026) [BC-Break]
- The dark palette lightens `--title-color`, as it does the three other tokens painting text (11/08/2026)
- The scaffolded `themes/site.css` offers both tokens (11/08/2026)
- README documents `--link-hover-color` and how to keep the previous link colors (11/08/2026)
- Added `DarkThemeTextTokensTest` (11/08/2026)
- Added `TextInkTokensTest` (11/08/2026)
- The navbar's hovered label and active underline are scoped to `.menu` (11/08/2026)
- A footer link no longer takes the navbar's colors on hover (11/08/2026)
- Added `NavbarRuleScopeTest` (11/08/2026)
- The `target` select drops `data-ea-widget`, listing its choices as a native select (11/08/2026)
- README no longer calls the target list filterable (11/08/2026)
- Comments left in French are written in English, and the prose ones collapsed to a line (11/08/2026)

## v8.2.2

Inline styles give way to classes, dropped by a nonced style-src

- Locked sitemap fields carry `.ui-field-locked` instead of an inline style (10/08/2026)
- Requires `c975l/core-bundle` v1.7.0 (10/08/2026)
- The navbar's position is carried by a `.menu.menu-position-*` class instead of an inline custom property (10/08/2026)

## v8.2.1

A form label has its own ink token

- Added `--form-label-color` to `sass/_variables.scss`, defaulting to `--black` (10/08/2026)
- Requires a `c975l/core-bundle` offering the token in its scaffolded `ui.css` (10/08/2026)

## v8.2.0

A footer's items can be grouped on lines of their own

- A footer menu's items can be grouped in a `menu_group`, each group taking a line of its own (10/08/2026)
- `menu_group` reuses UiBundle's `block_group` form and template, restricted to the `menu` context (10/08/2026)
- A `menu_link` declares the `menu_slot` context, so it can be picked and dragged into such a group (10/08/2026)
- A `menu_link` is no longer offered in a container placed on a `Page`, nor a `menu_group` in a navbar (10/08/2026)
- `BlockRegistry::isAllowedInContext()` reads the slot contexts off the registered containers (10/08/2026)
- `MenuRepository::findOneByLocation()` joins the blocks' slots and the medias of both levels (10/08/2026)
- `MenuExtension` preloads the target pages of the links held in a group, in the same batch (10/08/2026)
- `MenuCacheInvalidationListener` watches `menu_group` too (10/08/2026)
- The footer's copyright check looks into the groups too (10/08/2026)
- A group carrying an animation keeps its own line, the rule reaching it through UiBundle's block wrapper (10/08/2026)
- README documents the footer's grouping and the `menu_group` block (10/08/2026)
- Added `FooterMenuGroupTest` (10/08/2026)
- `MenuExtensionTest` and `MenuCacheInvalidationListenerTest` cover the grouped links (10/08/2026)
- `site-navbar-position` is now a `choice` config listing `relative`, `sticky`, `fixed`, `static` and `absolute` (10/08/2026)
- Requires `c975l/core-bundle` `^1.6` for the `choice` config kind (10/08/2026) [Needs db update]
- `ConfigsJsonTest` checks the declared choices against `Navbar.html.twig`'s whitelist (10/08/2026)
- `ConfigsJsonTest` requires every `choice` entry to declare its choices, default included (10/08/2026)
- `SiteCreateCommand::ensureConfigDecryptable()` stops the wizard on sensitive config encrypted with another `C975L_VAULT_KEY` (10/08/2026)
- The check mirrors `ConfigService::loadAll()`'s own condition (10/08/2026)
- The error names the unreadable slugs and which `C975L_VAULT_KEY` line to replace (10/08/2026)
- `SiteCreateCommandTest` covers the reported slugs and the values `loadAll()` skips (10/08/2026)
- README documents the wizard's vault-key check (10/08/2026)
- `MadeBy`/`HostedBy` follow their config's mode now - the logo, the name, both or nothing (10/08/2026)
- Both components render `site-made-by-name`/`site-hosted-by-name`, as a link or as plain text without an url (10/08/2026)
- `site-hosted-by-url`, `site-hosted-by-logo`, `display-made-by` and `display-hosted-by` are declared by ConfigBundle now (10/08/2026) [BC-Break]
- The footer reads the two modes through `credits_mode()` (10/08/2026)
- README documents the four credit modes (10/08/2026)
- Added `CreditsModeTest` (10/08/2026)
- Added `--font-size-body` to `sass/_variables.scss` and the scaffolded `themes/site.css` (10/08/2026)
- `body` is sized off that token, nothing having declared its size until now (10/08/2026)
- `h1`-`h6` and `.lead` are sized in `rem` off UiBundle's `--font-size-title-scale`, no longer in `em` (10/08/2026)
- README documents the body font size token and what stays out of it (10/08/2026)
- Added `BodyFontSizeTest` (10/08/2026)
- The navbar logo and site name are wrapped in one link to the home page, on both bars (10/08/2026)
- Added `.menu-brand-link` and `.nav-simple-brand`, neither underlined on hover (10/08/2026)
- The logo's `alt` is emptied when the site name is printed beside it (10/08/2026)
- `.menu-site-name` and `.nav-simple-name` are `<span>`s carrying their own color token (10/08/2026)
- README documents the single brand link (10/08/2026)
- Added `NavbarBrandLinkTest` (10/08/2026)

## v8.1.4

The fallback navbar carries the site name too

- `Navbar.html.twig` reads `site-navbar-show-name` on the fallback navbar as well (08/08/2026)
- Added `.nav-simple-name`, colored with `--navbar-site-name-color` (08/08/2026)
- README documents the name stacked under the fallback logo (08/08/2026)
- `NavbarHeightTest` covers both (08/08/2026)

## v8.1.3

A menu item points at a bundle's own row, not just at its screens

- A `menu_link` target can be an entry standing for one row of a bundle's data, its url generated from the route and parameters that entry declares (08/08/2026)
- `MenuExtension` labels a contributed target through `LinkableRouteRegistry::label()` (08/08/2026)
- The target picker and `SiteCreateCommand` label it through `LinkableRouteRegistry::pickerLabel()` (08/08/2026)
- An entry's `picker_label` names it in the target select, the rendered menu item keeping its bare `label` (08/08/2026)
- The target picker numbers a choice whose label another one already took, instead of dropping it (08/08/2026)
- `MenuExtension` no longer takes a `TranslatorInterface` (08/08/2026) [BC-Break]
- The navbar site name keeps `--navbar-site-name-color` on hover and focus (08/08/2026)
- Requires `c975l/core-bundle` v1.4 for the labelled linkable route entries (08/08/2026)
- README documents contributing one target per row (08/08/2026)

## v8.1.2.1

Added missing changelog release

## v8.1.2

The navbar keeps the same room above and below its line

- `sass/_navbar.scss` styles the fallback navbar on its own `.nav-simple` class, the bare `nav` element no longer (07/08/2026) [BC-Break]
- Added `--navbar-padding-y`, `--navbar-content-height` and `--navbar-height` to `sass/_variables.scss` and the scaffolded `themes/site.css` (07/08/2026)
- `.menu-header` holds the bar to `--navbar-height` (07/08/2026)
- `.menu-toggle` stays in the header's flow (07/08/2026)
- The mobile dropdown hangs off the navbar (`absolute` / `top: 100%`) (07/08/2026)
- `body.navbar-fixed` gives back `--navbar-height` (07/08/2026)
- A navbar set to `static` is written out as `relative` (07/08/2026)
- `.menu-fixed` hides the site tagline (07/08/2026)
- Added `NavbarHeightTest` (07/08/2026)

## v8.1.1.1

- Changed group's config (05/08/2026)

## v8.1.1

The title-change confirmation is left to UiBundle

- Removed `assets/js/title-confirm.js`, the controller now shipped by UiBundle (05/08/2026)
- Requires `c975l/core-bundle` ^1.2.5, which ships that controller (05/08/2026)
- Added `AdminControllersRegistrationTest` (05/08/2026)
- Documented the back-office controllers the bundle still ships in the readme (05/08/2026)

## v8.1.0

The footer menu is laid out from its own edit screen

- Added `Menu::$style`, the layout a menu's items are rendered with, `null` leaving it to the site's theme (05/08/2026) [Needs db update]
- Added `Menu::STYLE_INLINE`/`STYLE_BLOCK`, `Menu::setStyle()` storing anything else as `null` (05/08/2026)
- `MenuCrudController` offers a "Display style" select on the footer alone, its placeholder being the theme's own choice (05/08/2026)
- Added `MenuExtension::getMenuStyle()` and the `menu_style()` Twig function, cached like `menu_blocks()` (05/08/2026)
- `MenuCacheInvalidationListener` now also invalidates on the `Menu` row itself, which no `Block` event signals (05/08/2026)
- `Footer.html.twig` now writes `.menu-items--inline`/`--block` for the picked style (05/08/2026)
- Added the `footer .menu-items--inline`/`--block` rules, retuning `--footer-items-direction`/`--footer-items-justify` (05/08/2026)
- A menu's export/import now carries `style`, an export predating it leaving the layout to the theme (05/08/2026)
- Added the `label.menu_style`, `label.menu_style_help`, `label.menu_style_inline`, `label.menu_style_block` and `label.menu_style_theme` translations (05/08/2026)
- Added `MenuTest` and `FooterItemsStyleTest` (05/08/2026)
- Documented the display style in the readme's menus and themes sections (05/08/2026)
- Documented the `style` column's migration in UPGRADE.md (05/08/2026)

## v8.0.7

Pages tell the content-quality check whether they are indexable

- `ContentQualityHealthCheckProvider` carries each page's own `isIndexable`, the key turning the analyzer's `noindex` check on (05/08/2026)
- `ContentQualityHealthCheckProviderTest` covers the flag travelling with each url (05/08/2026)
- Documented the `noindex` check in the readme's content-quality sections (05/08/2026)

## v8.0.6

The trash stops offering switches over values it holds fixed

- `PageCrudController` hides the `isIndexable` column on the trash's index, next to `isPublished` (04/08/2026)
- `PageCrudControllerTest` covers both hidden columns and the unreferencing of a trashed page (04/08/2026)
- Documented in the readme that the trash's index carries neither publication column (04/08/2026)

## v8.0.5

The pages tell the site's llms.txt what they are

- `SitePageSitemapProvider` carries each page's `title` and social network summary, the optional keys `SeoFilesWriter` builds `public/llms.txt` from (04/08/2026)
- `SitePageSitemapProviderTest` covers the two keys (04/08/2026)
- Restyled the email footer as one centered inline row of links, in `sass/_email-footer.scss` (04/08/2026)
- Added `EmailFooterTest` (04/08/2026)
- Added `scaffold/removed.json`, the withdrawn scaffold files `c975l:scaffold:install` deletes (04/08/2026)
- Added `ScaffoldRemovedJsonTest` (04/08/2026)
- Documented the withdrawn-files deletion in the readme's scaffold section (04/08/2026)
- Raised `c975l/core-bundle` to `^1.2` (04/08/2026)

## v8.0.4

Slider, audio and readmore labels follow their components to UiBundle

- Removed the twelve `label.*` entries UiBundle's Slider, Audio and Readmore components used, now served from its own `ui` domain (03/08/2026)

## v8.0.3

Database pages render through the site's own layout

- `pages/page.html.twig` extends `['layout.html.twig', '@c975LSite/layout.html.twig']`, the app's file first (03/08/2026) [BC-Break]
- Added `PageLayoutInheritanceTest`, locking the order of that list and the `container` contract (03/08/2026)
- Documented in the readme the contract a replacement `layout.html.twig` has to hold up (03/08/2026)
- Added `SiteMaintenanceTaskProvider`, scheduling the smoke test nightly in a 5am-7am window (03/08/2026)
- Added `SiteMaintenanceTaskProviderTest` (03/08/2026)
- The readme's scheduler section no longer says this bundle schedules nothing (03/08/2026)
- `c975l/core-bundle` required at `^1.1`, where `SubmissionIntegrity` lives (03/08/2026)
- Added the `cs`, `fixer`, `stan`, `stan-scaffold` and `qa` Composer scripts, which the CI workflow now calls (03/08/2026)
- Added `bin/ci.sh`, replaying the CI checks on dependencies freshly resolved from Packagist (03/08/2026)
- `failOnPhpunitNotice` enabled in `phpunit.xml.dist` (03/08/2026)
- `SiteCreateCommandTest` stubs `ScaffoldInstaller` instead of mocking it (03/08/2026)
- `ScaffoldThemeTest` counts the `--card-accent` trio as per-variant, UiBundle setting it per hue (03/08/2026)

## v8.0.2

The wizard delivers the scaffold it says it delivered

- `c975l:site:create` installs the scaffold forcefully, a first install having nothing of the site's own to preserve (03/08/2026)
- Added `SiteCreateCommandTest::testExecuteInstallsTheScaffoldForcefully` (03/08/2026)
- `c975l/core-bundle` required at `^1.0.1`, where `ScaffoldInstaller::install()` takes `$force` (03/08/2026)
- Documented `c975l:scaffold:install`'s no-force default in the readme, the wizard no longer being its exact equivalent (03/08/2026)

## v8.0.1

A page cut short by PHP is refused instead of losing its blocks

- `ContentAccessTest` imports `Redirect` and `RedirectRepository` from ConfigBundle, where they moved (03/08/2026)
- `--footer-margin-top` reads UiBundle's `--section-space` instead of a fixed `3em` (03/08/2026)
- `FooterMarginTopTest` and the scaffolded `site.css` follow, the token's default no longer being a bare length (03/08/2026)
- `PageCrudController` refuses a submission PHP truncated at `max_input_vars` instead of deleting the blocks that fell past the cut (03/08/2026)
- Added the `text.page_submission_truncated` message in the three locales (03/08/2026)
- Added `PageSubmissionGuardTest`, locking the guard ahead of the pruning and the normalization (03/08/2026)
- Documented `max_input_vars` in the readme's page management section (03/08/2026)

## v8.0.0

A satellite bundle like the others, sitting on Core (Config + Ui)

- Requires `c975l/core-bundle`, which ships ConfigBundle and UiBundle as one package, instead of the two separate requirements (03/08/2026) [BC-Break]
- Added `ManagementTargetsTest`, checking every screen this bundle's management providers point at (03/08/2026)
- The Packagist description rewritten around what stays here after the move (03/08/2026)
- The tests locate UiBundle through its bundle class, `vendor/c975l/ui-bundle` no longer being where it sits (03/08/2026)
- `ImportmapProvider` declares its two entrypoints relative to this bundle, `ImportmapRegistry` resolving where it sits under `vendor/` (03/08/2026) [BC-Break]
- The theme compiler moved to UiBundle: `ThemeVariablesCssListener`, `theme_variables_css()` and the ten `theme-*` configs (02/08/2026) [BC-Break]
- The site graphics moved to UiBundle: `SiteGraphicCrudController`, its alert/export/import providers and `OgImageType` (02/08/2026) [BC-Break]
- The cookie banner moved to UiBundle, guard included, along with `site-enable-cookie-consent` and `url-cookies-policy` (02/08/2026) [BC-Break]
- `Redirect` moved to ConfigBundle, entity, subscriber, CRUD, export/import and `redirect-chains` check (02/08/2026) [BC-Break]
- `SessionNonceGenerator` and `site_copyright()` moved to ConfigBundle, with `site-author` and `site-first-online-date` (02/08/2026) [BC-Break]
- The content-quality machinery moved to ConfigBundle: analyzer, client, `urls-<bundle>` check and its pass (02/08/2026) [BC-Break]
- `PageExistenceChecker` became ConfigBundle's `UrlStatusChecker` (02/08/2026) [BC-Break]
- Added `PageContentOffenceLocator`, tracing a page's image/link back to its block for that analyzer (02/08/2026)
- `SitePageSitemapProvider` implements `SelfCheckedSitemapProviderInterface` (02/08/2026)
- `PagePublicUrlResolver::resolveSiteRoot()` removed, ConfigBundle's `SiteUrlResolver` spelling it now (02/08/2026) [BC-Break]
- `AssetController` and its `/asset/{file}` route removed (02/08/2026) [BC-Break]
- `svg-fonts` health check moved to UiBundle, reading only Media rows (02/08/2026) [BC-Break]
- The front "Edit" button of a `legal_model` block now opens its customization screen, on the very section hovered (02/08/2026)
- The legal models moved to UiBundle (02/08/2026) [BC-Break]
- Added `SiteBlockLocationProvider`, telling UiBundle which page a block sits on, and at which public address (02/08/2026)
- The six legal identity configs moved to ConfigBundle (02/08/2026) [BC-Break]
- `site-other-copyright` and `site-other-cookies` moved to UiBundle, its legal models being their only readers (03/08/2026) [BC-Break]
- `PageRepository::findWithLegalModelBlocks()` removed, UiBundle walking the blocks themselves (02/08/2026) [BC-Break]
- The account layer moved to ConfigBundle: CRUD, voter, three services, two templates, and the account half of the scaffold (02/08/2026) [BC-Break]
- The scaffolded `base.html.twig`/`layout.html.twig` moved to ConfigBundle, which ships one file resolving to this bundle's layout when installed (02/08/2026) [BC-Break]
- The two account email templates are gone, both being composed from their EmailTemplate now (02/08/2026) [BC-Break]
- The Fonts stack moved to UiBundle, along with the `nl2br`/`linkify`/`route_exists`/`template_exists`/`asset_exists` helpers (02/08/2026) [BC-Break]
- `MenuProvider` no longer declares UiBundle's or ConfigBundle's own entries (02/08/2026) [BC-Break]
- The failed-Messenger stack, `ExportTablesCommand` and `ScaffoldInstaller` moved to ConfigBundle (02/08/2026) [BC-Break]
- The `deployment`, `ssl-certificate`, `security-headers` and `seo-files` health checks moved to ConfigBundle, none of them needing a Page (02/08/2026) [BC-Break]
- `SiteShortcutProvider` keeps "Create a page" alone, the two others moving to ConfigBundle (02/08/2026) [BC-Break]
- `SiteMaintenanceTaskProvider` removed, its only task being declared by ConfigBundle now (02/08/2026) [BC-Break]
- The scaffolded `App\Scheduler\MaintenanceSchedule` is shipped by ConfigBundle now (02/08/2026)
- `DefaultPagesImporter` delegates its seeding to UiBundle's `FormSeeder` and ConfigBundle's `UserFormSeeder` (02/08/2026)
- `SiteCreateCommand` delegates its admin creation to ConfigBundle's `AdminUserCreator` (02/08/2026)
- `SiteCreateCommand` answers "no" by default when offering a route (login form, backoffice dashboard…) in the footer menu, the legal pages keeping their "yes" (02/08/2026)
- Added `SiteFormPageUrlProvider`, answering UiBundle's `form_url()` with the real Page (02/08/2026)
- Fixed `publishAsReplacement()` publishing the copy unreferenced, taking the replaced page's url out of the sitemap (02/08/2026)
- Dropped eight Composer requirements that followed the code using them (02/08/2026)
- The email address configs, `site-name` and the "made by" pair moved to ConfigBundle, `site-form-delay`/`site-form-gdpr` to UiBundle (02/08/2026) [BC-Break]
- Only the five `email-text-*` keys stay in the `email` group (02/08/2026)
- `url-terms-of-use` is declared by ConfigBundle, this bundle's identical copy being dropped (02/08/2026) [BC-Break]
- `config/configs-css.json` merged into `configs.json` (02/08/2026)
- `ConfigsJsonTest` now globs `configs*.json` (02/08/2026)
- Nine shared pieces left for UiBundle or ConfigBundle: Vich options, unique slug, block focus/move helpers, block cache abstraction, block export/import, download controller, health check error row, canonical url (02/08/2026) [BC-Break]
- `DefaultPagesImporter` implements UiBundle's `FormBlockDependencyProviderInterface` instead of being called directly by the importer (02/08/2026)
- Documented the whole move in the readme and in UPGRADE.md (02/08/2026)
- Added `Page::unreferenceWhenUnpublished()`, a `PreFlush` callback dropping `isIndexable` on any unpublished page (02/08/2026)
- Republishing a page leaves it unreferenced until "Référencer la page" is checked back (02/08/2026) [BC-Break]
- `sitemap-fields.js` now unchecks and locks the referencing switch when the page isn't published (02/08/2026)
- Added `assets/js/publication-switch.js`, doing the same to the referencing toggle of a page index row (02/08/2026)
- Documented the rule in the field's help text, in the three translations (02/08/2026)
- Shortened the scaffolded `themes/site.css` header to four one-line comments (02/08/2026)
- Added `SvgFontsHealthCheckProvider` (kind `svg-fonts`), reporting the uploaded SVG files whose text isn't vectorized (02/08/2026)
- `SiteGraphicCrudController` now shows its index actions inlined, like every other CRUD of the ecosystem (02/08/2026)

## v7.16.0

One theme file per bundle, concatenated into a single request

- The scaffolded `theme.css` became `site.css`, pruned to this bundle's own chrome (01/08/2026) [BC-Break]
- Everything UiBundle reads moved to its own `themes/ui.css` (01/08/2026)
- Added `scaffold/src/Service/ThemeStylesheetProvider.php`, contributing `assets/styles/themes/*.css` to the compiled stylesheet (01/08/2026)
- A theme no longer needs an import in `app.js` (01/08/2026)
- `ScaffoldInstaller::themeImportReminder()` now warns about a stale theme import instead of reminding to add one (01/08/2026) [BC-Break]
- That warning keeps the import until `App\Service\ThemeStylesheetProvider` is installed (01/08/2026)
- Dropped `--font-body-weight` from `site.css`, UiBundle's `ui.css` offering it (01/08/2026)
- `ScaffoldThemeTest` checks `site.css` and the installed UiBundle's `ui.css` together (01/08/2026)
- `ScaffoldThemeTest` now rejects a token offered by both theme files (01/08/2026)
- Raised the `c975l/ui-bundle` requirement to `^1.17`, for its app-asset stylesheet registry (01/08/2026)

## v7.15.5

Card accent hues offered by the scaffolded theme.css

- The scaffolded `theme.css` now lists UiBundle's twelve `--block-accent-*` tokens (01/08/2026)
- Documented the accent hues in the readme's `theme.css` section (01/08/2026)

## v7.15.4

One health check row for the site root

- `SslCertificateHealthCheckProvider` now records the home page's own url instead of raw `site-url` (01/08/2026) [BC-Break]
- Added `PagePublicUrlResolver::resolveSiteRoot()` (01/08/2026)
- Fixed `PagePublicUrlResolver` doubling the slash of a `site-url` saved with a trailing one (01/08/2026)
- `ContentQualityAnalyzer::TITLE_MIN_LENGTH` lowered from 30 to 10 characters (01/08/2026)
- A missing `og:title`/`og:description` is no longer listed on top of the empty field it comes from (01/08/2026)
- Updated the readme's content-quality rows on the title window and the share tags (01/08/2026)

## v7.15.3

Health check advice pointing at the field to fill

- The content quality advice and summary now name the `Social network summary` field instead of "meta description" (01/08/2026)
- Added `ContentQualityAnalyzer::DESCRIPTION_FIELD_LABEL` (01/08/2026)
- The description advice now opens the page's edit form on that field, through UiBundle's `focusField` param (01/08/2026)
- The advice line is left unlinked for a url with no `Page` behind it (01/08/2026)
- The w3c html/css advice lines now list the validator's own messages under their count (01/08/2026)
- Raised the `c975l/ui-bundle` requirement to `^1.15.2`, for its `fieldFocus` controller (01/08/2026)
- Condensed the scaffolded `theme.css` header from 27 lines to 4 (01/08/2026)
- Documented the `theme.css` format and both advice changes in the readme (01/08/2026)
- Added the `PageHealthCheckAdviceBuilderTest` cases covering the listed messages and the field link (01/08/2026)
- Added the `ContentQualityHealthCheckProviderTest` case covering the field named in the summary (01/08/2026)

## v7.15.2

Drop the dead RichSnippet component

- Removed `templates/components/General/RichSnippet.html.twig`, a copy of UiBundle's own, itself now removed (01/08/2026)

## v7.15.1

The scaffold's `ContentAccessTest` skipping redirect-covered pages

- The scaffold's `ContentAccessTest` now skips the deleted and draft pages whose url is answered by a redirect row (01/08/2026)

## v7.15.0

Maintenance commands declared by the bundles, not by the scaffold

- The scaffold's `MaintenanceSchedule` now delegates to ConfigBundle's `MaintenanceScheduleBuilder` and lists no command of its own (01/08/2026)
- Added `SiteMaintenanceTaskProvider`, declaring `c975l:site:messenger-cleanup` (01/08/2026)
- The scaffold's `MaintenanceScheduleTest` now asserts what stays the app's responsibility, not the bundles' own commands (01/08/2026)
- Added `SiteMaintenanceTaskProviderTest` (01/08/2026)
- Added `--path` to `c975l:scaffold:install`, restricting a run to a directory or a single file (01/08/2026)
- Added `--dry-run` to `c975l:scaffold:install`, listing what would be copied and backed up without writing anything (01/08/2026)
- `ScaffoldInstaller::install()` now takes those two arguments and returns the list of files alongside its counts (01/08/2026)
- `c975l:scaffold:install` now fails on a `--path` no scaffold file answers to, instead of reporting zero counts (01/08/2026)
- `ScaffoldInstaller::install()` now returns those unmatched paths (01/08/2026)
- Documented the scaffolded schedule's new constructor in the upgrade notes (01/08/2026)
- Raised the `c975l/config-bundle` requirement to `^5.16` (01/08/2026)
- Updated the readme's scheduler and scaffold sections (01/08/2026)
- Added the `ScaffoldInstallerTest` cases covering `--path` and `--dry-run` (01/08/2026)
- Added the `ScaffoldInstallCommandTest` cases covering both options reaching the installer (01/08/2026)
- `PageSpeedInsightsClient` exceptions no longer carry the requested url, which held the api key (01/08/2026)
- The delete action on a page now asks its own confirmation, stating the page goes to the trash and stays restorable (01/08/2026)
- Fixed the container compilation of an app without `nelmio/security-bundle` (01/08/2026)
- The `SessionNonceGenerator` decoration moved to `config/services_nelmio.yaml`, imported by `c975LSiteBundle` only when `NelmioSecurityBundle` is installed (01/08/2026)
- Added `SessionNonceGeneratorRegistrationTest` (01/08/2026)

## v7.14.1

The scaffold's `ContentAccessTest` catching up with the canonical url and the gone redirects

- The scaffold's `ContentAccessTest` now requests pages on their canonical (slashless) url, the trailing slash form having become a 301 in v7.14.0 (31/07/2026)
- Added its `testTrailingSlashRedirectsToCanonicalUrl()` case covering that redirect (31/07/2026)
- Its redirect case now expects 410 on a gone row and fabricates one, so that path is covered on a site with none (31/07/2026)
- `LegalModelRenderer` now serializes through the document instead of `Dom\Element::$outerHTML`, absent in PHP 8.4 (31/07/2026)

## v7.14.0

Legal models customizable section by section, without losing updates

- The legal models now tag every `<section>` and `<h3>` with a stable `data-legal-id`, identical across `fr`/`en`/`es` (31/07/2026)
- The legal models now emit `%site-name%` and the other identity values through a new `legal_var()` Twig function instead of `config()` (31/07/2026)
- Added `LegalModelPlaceholders`, resolving those values and substituting the markers left in client-authored text (31/07/2026)
- A model included directly from an app's own template keeps printing resolved values (31/07/2026)
- `c975l:site:create` now declares the `^/management` `access_control` rule in `security.yaml` (31/07/2026)
- Added the `SiteCreateCommandTest` cases covering that rule (31/07/2026)
- Added `LegalModelRenderer`, applying a sparse customization delta (hide, rewrite, move, add) over the bundle's own template (31/07/2026)
- Added `LegalModelCustomizer` and `LegalModelCatalog` (31/07/2026)
- Added `LegalModelExtension`, exposing `legal_model()` and `legal_var()` (31/07/2026)
- Added `LegalModelController` and its "Management → Legal models" screen (31/07/2026)
- `LegalModelType` now builds its model choices from `LegalModelCatalog` (31/07/2026)
- `MenuProvider::getLinks()` now contributes that screen to the dashboard, gated on `site-role-editor` and tiered `advanced` (31/07/2026)
- The customization screen now shows the bundle's own title and text, editable in place (31/07/2026)
- Added `LegalModelRenderer::comparable()`, ignoring `class` and `style` when comparing against the bundle's wording (31/07/2026)
- The screen now reorders by drag and drop, reusing UiBundle's `ea-sortable`, scoped per level (31/07/2026)
- Added the per-unit "back to the bundle's text" button (31/07/2026)
- Added the button removing a section the client added (31/07/2026)
- An added section lands at the end of the level it is attached to (31/07/2026)
- A unit the model ships without a heading now gets one when the client titles it (31/07/2026)
- Added `LegalModelDriftHealthCheckProvider`, reporting as `ok` the rewritten sections whose bundle wording has since changed (31/07/2026)
- `LegalModel.html.twig` now delegates to `legal_model()` (31/07/2026)
- A locale with no template of its own falls back on `fr` (31/07/2026)
- `PageRepository::findWithLegalModelBlocks()` added (31/07/2026)
- Added `Redirect::$gone`, answering 410 instead of redirecting (31/07/2026) [Needs db update]
- `Redirect::$toUrl` is now nullable, a conditional constraint still requiring it on every other row (31/07/2026)
- `Redirect::$fromPath` now accepts a trailing `*`, covering every url below it (31/07/2026)
- Added `RedirectRepository::findCandidatesForPath()`, fetching the exact row and every prefix one at once (31/07/2026)
- `RedirectSubscriber` now takes the exact row first, then the longest matching prefix (31/07/2026)
- `RedirectCrudController` now offers the "gone" switch, `toUrl` no longer required at form level (31/07/2026)
- The redirect export/import now carries `gone` (31/07/2026)
- Deleting a page permanently now leaves a gone redirect behind on its own url (31/07/2026)
- Redirects pointing at that page are now turned gone rather than deleted (31/07/2026)
- Fixed `RedirectChainHealthCheckProvider` failing on a gone row's null `toUrl` (31/07/2026)
- Added the `RedirectTest`, `RedirectSubscriberTest`, `RedirectImportProviderTest`, `PageCrudControllerTest` and `RedirectChainHealthCheckProviderTest` cases covering gone rows and prefixes (31/07/2026)
- Added the `label.gone`/`label.gone_help` translations (31/07/2026)
- Added `CanonicalUrlExtension`, exposing `canonical_url()` (31/07/2026)
- `layout.html.twig` now builds `<link rel="canonical">` and `og:url` with it, instead of `app.request.uri` (31/07/2026)
- Removed the layout's `hreflang` tags, built on that same `app.request.uri` (31/07/2026) [BC-Break]
- `/pages/{slug}/` now answers a 301 to the slashless form (31/07/2026)
- An error page now defaults to `noindex, follow` (31/07/2026)
- Added `CanonicalUrlExtensionTest` and `RobotsMetaTest` (31/07/2026)
- The site graphics index now shows one button per graphic still missing, replacing the alerts panel (31/07/2026)
- A graphic's upload form now arrives with its role pre-filled and frozen (31/07/2026)
- `SiteGraphicAlertProvider`'s alert now links to that same pre-filled form (31/07/2026)
- Added `SiteGraphicCrudControllerTest` and the `label.create_site_graphic` translation (31/07/2026)
- The seeded legal and contact pages now carry a meta description of their own (31/07/2026)
- The seeded form fields no longer carry a placeholder (31/07/2026)
- Added the `DefaultPagesImporterTest` cases covering both (31/07/2026)
- New default palette: deep blue primary, azure secondary, tinted background and near-black blue text (31/07/2026)
- `--button-secondary-color` is now white, matching the primary button's own label (31/07/2026)
- Dark mode now lightens `--link-color`, `--navbar-active-color` and `--navbar-site-name-color` (31/07/2026)
- The scaffold's `theme.css` restates those defaults (31/07/2026)
- The scaffold's `MaintenanceSchedule` now asks for a cadence instead of listing kinds (31/07/2026)
- Removed the scaffold's health check entries naming `urls-book`, `urls-shop`, `urls-crowdfunding` and `urls-gallery` (31/07/2026)
- `DeclaredUrlsHealthCheckProvider` now carries its cadence per instance (`HealthCheckFrequencyAwareInterface`), weekly by default (31/07/2026)
- `DeclaredUrlsHealthCheckPass` now reads each bundle's cadence off its own `SitemapProviderInterface` (31/07/2026)
- Updated the scaffold's `MaintenanceScheduleTest` accordingly (31/07/2026)
- Added the `DeclaredUrlsHealthCheckPassTest` and `DeclaredUrlsHealthCheckProviderTest` cases covering the cadence (31/07/2026)
- `c975l:scaffold:install` now also gitignores `public/medias` and the singleton graphics written at the root of `public/` (31/07/2026)
- Added the `ScaffoldInstallerTest` cases covering those rules (31/07/2026)
- Added `LegalModelCatalogTest`, `LegalModelExtensionTest`, `LegalModelControllerTest` and `LegalModelDriftHealthCheckProviderTest` (31/07/2026)
- Fixed the README's "Legal models" section (31/07/2026)
- Added the README's "Back-office access control", "Canonical url" and "Error pages are not indexable" sections (31/07/2026)
- Removed the README's "Alternate languages (hreflang)" section (31/07/2026)
- The README's demo links now point at `bundles.975l.com`, the ecosystem's dedicated site (31/07/2026)
- `Service\GalleryShowcaseProvider` skips its `articles_slider` preview when no placeholder image is available (31/07/2026)
- Requires `c975l/config-bundle` >= 5.15 (31/07/2026)
- Requires `c975l/ui-bundle` >= 1.14 (31/07/2026)

## v7.13.3

Analyse the scaffold at PHPStan level 6, the level the apps run

- Added `phpstan-scaffold.dist.neon`, running the static analysis at level 6 on the scaffold only (30/07/2026)
- The `CI` workflow now runs that second static analysis pass (30/07/2026)
- The scaffold's `App\Entity\User::$roles` and `setRoles()` now declare `string[]` (30/07/2026)
- The scaffold's `ResetPasswordRequestRepository` now declares `@extends ServiceEntityRepository<ResetPasswordRequest>` (30/07/2026)
- The scaffold's tests now type their `$client` property `KernelBrowser` (30/07/2026)
- The scaffold's tests now fetch `PageRepository` from the container instead of `EntityManagerInterface::getRepository()` (30/07/2026)
- `MaintenanceScheduleTest::recurringMessages()` now declares its return type (30/07/2026)

## v7.13.2

Add the Codacy grade badge to the README

- Added the Codacy grade badge to the README (30/07/2026)

## v7.13.1

Pin the CI's third-party actions to a commit SHA

- `sass/_normalize.scss` (normalize.css v8.0.1) is replaced by `sass/_modern-normalize.scss` (modern-normalize v3.0.1) (30/07/2026) [BC-Break]
- The MIT attribution of that file now survives minification, `/*!` replacing `/*` (30/07/2026)
- Added a `.stylelintrc.json`, read by Codacy in place of its default ruleset (30/07/2026)
- The `CI` workflow now uses `actions/checkout@v5` instead of `v4` (30/07/2026)
- `shivammathur/setup-php` and `codacy/codacy-coverage-reporter-action` are now pinned to a commit SHA (30/07/2026)

## v7.13.0

Require PHP 8.4 and Symfony 8, and type User on ConfigBundle's contract

- `php` is now required in `>=8.4` instead of `>=8.1` (30/07/2026) [BC-Break]
- The `symfony/*` requirements are now constrained to `^8.0` instead of `*` (30/07/2026) [BC-Break]
- The `symfony/ux-*` requirements are now constrained to `^3.3` instead of `*` (30/07/2026)
- The third-party requirements left in `*` are now bounded on their installed version (30/07/2026)
- `c975l/config-bundle` is now required in `^5.13`, the version declaring `Contract\UserInterface` (30/07/2026)
- `c975l/ui-bundle` is now required in `^1.12` instead of `*` (30/07/2026)
- `Page::$user` and `CollectionItem::$user` are now typed `c975L\ConfigBundle\Contract\UserInterface` instead of `App\Entity\User` (30/07/2026) [BC-Break]
- The scaffold's `App\Entity\User` now implements `c975L\ConfigBundle\Contract\UserInterface` (30/07/2026)
- `UserManagementVoter` now type-checks its subject against `c975L\ConfigBundle\Contract\UserInterface` (30/07/2026)
- `PageCrudController::cloneBlock()`, `cloneMedia()` and `DefaultPagesImporter::importDefinition()`, `buildPage()` now type their `$user` argument instead of taking `mixed` (30/07/2026) [BC-Break]
- Added `.codacy.yaml`, `phpcs.xml.dist` and `eslint.config.mjs` (30/07/2026)
- Applied PSR-12 to the codebase (30/07/2026)
- Added `.php-cs-fixer.dist.php`, applying the Symfony coding standards (30/07/2026)
- Added `phpstan.dist.neon`, running the static analysis at level 5 (30/07/2026)
- Added `phpstan-baseline.neon`, freezing the errors that predate the analysis (30/07/2026)
- Added the `CI` GitHub Actions workflow, running PSR-12, the static analysis, the tests and the coverage upload (30/07/2026)
- The local Codacy CLI now runs `eslint@9.39.5` (30/07/2026)
- Added `ComponentCenteringCascadeTest`, running UiBundle's `ComponentCenteringAnalyzer` over both bundles' stylesheets in the order a page loads them (30/07/2026)
- Catches what neither bundle can see from inside itself: this bundle's page-wide `section { margin: 1em auto }` against a UiBundle component's own centering, the pair UiBundle's block reset was written for (30/07/2026)
- Skips itself until the installed `c975l/ui-bundle` carries that analyzer (v1.12.3), rather than failing a suite over a version it cannot ask for (30/07/2026)
- The `Exception/*.html.twig` pages now serve their images through `asset()`, in place of `absolute_url(asset())` (30/07/2026)
- `phpcs`, `php-cs-fixer` and `phpstan` now cover `scaffold/` too, which this bundle ships but never linted (30/07/2026)
- `phpstan` skips `scaffold/tests/Controller`, as `phpunit.xml.dist` already does (30/07/2026)
- Applied PSR-12 to `scaffold/` (30/07/2026)
- Removed the scaffolded `SecurityController::login()` guard on a null `getLastUsername()`, which is typed `string` and would have redirected the route onto itself (30/07/2026)
- `html` now clips its horizontal overflow with `clip` instead of `hidden` (30/07/2026)
- Fixed the root becoming a scroll container of its own, `hidden` also pinning `overflow-y` (30/07/2026)
- The stylesheets and the importmap now carry `data-turbo-track="reload"` (30/07/2026)
- Fixed a visitor already on the site keeping the old assets after a deploy, Turbo Drive never re-evaluating the `<head>` (30/07/2026)
- Added `HorizontalOverflowTest` and `HeadAssetTrackingTest` (30/07/2026)
- The requirements section of the readme now states PHP 8.4, Symfony 8 and the `UserInterface` a site's `User` must implement (30/07/2026)
- Documented `--reading-max-width` in the readme's `theme.css` section (30/07/2026)
- The `articles_slider` block now reads an article's hook through `plain_text`, in place of `striptags` (30/07/2026)
- Fixed a slide's caption showing `&amp;` where the hook holds an `&`, Twig escaping the entity `striptags` had left behind (30/07/2026)
- The `description`/`og:description` meta tags now read that same filter, having carried the doubly-escaped text too (30/07/2026)
- Needs `c975l/ui-bundle` v1.12.3, the version declaring `plain_text` and `.text-hook--article` (30/07/2026)
- `.site-article > div` now excludes `.text-hook`, that rule being one point more specific and having taken back the margin the hook sets (30/07/2026)
- Added the `--text-hook-*` tokens to the scaffolded `theme.css`, none of them documented there before (30/07/2026)
- Added `--reading-max-width`, the measure `.legal div`/`.text`/`.site-article` are laid out on, previously a bare 800px (30/07/2026)
- It defaults to `min(75ch, 90vw)` and the `min-width: 768px` breakpoint restating the measure is gone, one rule in place of two (30/07/2026) [BC-Break]
- Body copy read at 90 characters to the line on the 800px it had, past the 45-75 a line is comfortably read on (30/07/2026)
- Set in `ch` rather than `px`, so the measure follows the body font (30/07/2026)
- A design that kept the old measure sets `--reading-max-width: min(800px, 90vw)` in its own `theme.css` (30/07/2026)
- Fixed an article rendering edge to edge between 768px and ~890px, the 800px matching or outrunning the viewport and leaving `margin: auto` nothing to split (30/07/2026)
- Added the measure tokens to the scaffolded `theme.css`, alongside the five UiBundle reads for its own sections (30/07/2026)
- Added `ReadingMeasureTest`, locking the three rules to one tokenised measure and keeping a bare length out of the compiled sheets (30/07/2026)
- `ScaffoldThemeTest` now also reads every `var(--x, …)` of this bundle's and UiBundle's sass, a token carrying an inline fallback reaching no `:root` and having been invisible to the existing check (30/07/2026)
- Fixed the scaffolded `theme.css` having shipped a whole release without the `--form-width`/`--input-*`/`--alert-color` batch, none of them declared in `sass/_variables.scss` (30/07/2026)

## v7.12.1

Added the guided projects, and made SocialBundle optional

- Moved `c975l/social-bundle` from the requirements to the suggestions (29/07/2026) [BC-Break]
- `layout.html.twig` now includes `@c975LSocial/shareButtons/default.html.twig` with `ignore_missing`, instead of calling `share_buttons_default()` (29/07/2026)
- Fixed a site without SocialBundle answering 500 on every front page, Twig resolving a function call at compile time (29/07/2026)
- Added `OptionalBundleTemplateTest`, keeping a suggested bundle's Twig function out of this bundle's templates (29/07/2026)
- Added `SiteGuidedProjectProvider`, contributing this bundle's guided projects to the dashboard (29/07/2026)
- Added the "Créer une page", "Mettre une page dans un menu", "Créer une collection" and "Réviser une page déjà en ligne" projects (29/07/2026)
- Added the `label.guided_project_*`/`description.guided_project_*` and `label.guided_step_*`/`description.guided_step_*` translations (29/07/2026)
- The four guided projects are now gated by `site-role-editor` (29/07/2026)
- Fixed the guided steps highlighting `.action-save`, EasyAdmin naming that button `action-saveAndReturn` (29/07/2026)
- Fixed the "create the menu" step highlighting the first create button whatever its location (29/07/2026)
- The `publishAsReplacement` action group now states its own `action-publishAsReplacement` class, EasyAdmin only giving a default one to an action (29/07/2026)
- Added `SiteGuidedProjectProviderTest` (29/07/2026)
- `PageServiceInterface`'s comments are now PHPDoc blocks, `findAll()` declaring its `Page[]` return (29/07/2026)

## v7.12.0

- Removed SocialBundle's `--social-share-*` custom properties from the scaffolded `theme.css` (29/07/2026)
- Declaring them in `:root` flattened every share buttons style into one (29/07/2026)
- A page answering 404 is now a `content-quality` error instead of a "not tested" row (29/07/2026) [BC-Break]
- A page answering 410 is now a `content-quality` warning, and any other 4xx/5xx an error carrying its own code (29/07/2026)
- A host that never answered is now told apart from a page that answers 404 (29/07/2026)
- Added `PageExistenceChecker::status()`, returning the code where `exists()` only returns a bool (29/07/2026)
- `content-quality` now warns on a url that redirects before serving its content (29/07/2026)
- `PageHealthCheckAdviceBuilder` now advises on a redirecting url (29/07/2026)
- `seo-files` now warns on a sitemap declaring no url (29/07/2026)
- `seo-files` now warns on a sitemap file not rewritten for over 30 days (29/07/2026)
- `SeoFilesClient::fetch()` now also returns the response's `Last-Modified` date (29/07/2026)
- Added `Page::$options`, a JSON payload holding the per-page display options (29/07/2026)
- Added `Page::$isTitleDisplayed`, the first of them, shown as a switch on the page edit screen (29/07/2026)
- `Page`'s export/import now carries `options` (29/07/2026)
- A page answering 403, 405, 429, 501 or 999 is now a `content-quality` warning instead of an error (29/07/2026)
- `ContentQualityClient::INCONCLUSIVE_STATUSES` is now public (29/07/2026)
- Added the `label.health_check_url_inconclusive` translation (29/07/2026)
- Added the `label.health_check_url_not_found`/`_http_error`/`_unreachable`, `label.health_check_content_quality_redirects`, `label.health_check_advice_redirects`, `label.health_check_sitemap_empty`/`_stale`/`_ok_urls` translations (29/07/2026)
- Moved the `site-url` config entry and its translations to ConfigBundle (29/07/2026) [BC-Break]
- Moved `BackupCommand` to ConfigBundle (29/07/2026) [BC-Break]
- Moved the `site-backup-*` config entries and their translations to ConfigBundle, slugs unchanged (29/07/2026) [BC-Break]
- The scaffold's `MaintenanceSchedule` now runs `c975l:config:backup`, the former name kept as an alias (29/07/2026)
- The scaffold's `MaintenanceSchedule` now runs ConfigBundle's `c975l:config:backup:digest` on Mondays, instead of `c975l:config:backup --report` (29/07/2026)
- `PageHealthCheckAdviceBuilder` no longer logs the `backup` kind as unmapped (29/07/2026)
- Moved `sass/_forms.scss` to UiBundle (29/07/2026) [BC-Break]
- Moved the password behaviours out of the `basic` controller into UiBundle's own `password` one, along with `assets/js/handlers.js` and `translations.js` (29/07/2026) [BC-Break]
- `layout.html.twig` now writes `data-controller="basic password"` (29/07/2026)
- Moved `public/icons/eye.svg`/`eye-slash.svg` to UiBundle (29/07/2026)
- Added `color-scheme` to `:root` and to the dark-mode block (29/07/2026)
- Dark mode now restates every form token (`--form-input-color`, `--label-color`, `--required-color`, `--input-*`) (29/07/2026)
- Fixed a dark site showing `#555` field text on its `#121212` page, an invisible hover glow and a field with no surface of its own (29/07/2026)
- Added `--input-background`, `--input-valid-border-color`/`--input-invalid-border-color` and their `-shadow-` pair, `--input-icon-filter` and `--form-width` (29/07/2026)
- `sass/_dimensions.scss` is now used by `emails.scss` alone, its width classes duplicating UiBundle's `sass/_sizes.scss` (29/07/2026) [BC-Break]
- Moved `sass/_badges.scss`, `_blockquotes.scss`, `_alignments.scss`, `_colors.scss` and `_iframe.scss` to UiBundle (29/07/2026) [BC-Break]
- Added `--alert-color`, and dark mode now restates it along with the four alert backgrounds and `--alert-danger-color` (29/07/2026)
- `--alert-danger-color` darkened to `#9c3a44`, `#b64450` failing WCAG AA on its own tint (29/07/2026)
- Added `--input-invalid-text-color`, lightened in dark mode (29/07/2026)
- Added `--input-margin-block`, the room kept above and below a field (29/07/2026)
- Added `--input-glyph-offset`, the distance from the bottom of a field's wrapper to its validation glyph (29/07/2026)
- `sass/emails.scss` now holds this site's branding alone, the email base coming from UiBundle's own (29/07/2026) [BC-Break]
- Removed `sass/_email-overrides.scss` (29/07/2026) [BC-Break]
- `emails/fullLayout.html.twig` now sources `@c975LUiCss/emails.min.css` before this bundle's own (29/07/2026)
- `emails/fullLayout.html.twig` now runs the whole `<style>` through `resolve_css_variables` before inlining (29/07/2026)
- `sass/emails.scss` keeps `_variables.scss` for the footer's own tokens (29/07/2026)
- Moved `tests/TranslationsJsTest` to UiBundle with the file it guards (29/07/2026)
- Removed the "new menu" form, the index now offering one create button per location not created yet (29/07/2026) [BC-Break]
- Removed `templates/management/menu_crud_new.html.twig` (29/07/2026) [BC-Break]
- Added `MenuCrudController::create()`, creating the row for the posted location and opening its edit screen (29/07/2026)
- A menu's location is now frozen on every screen (29/07/2026)
- The menu index now shows its row actions inlined (29/07/2026)
- Added the `label.create_menu` translation (29/07/2026)
- A navbar now only offers `menu_link`, through UiBundle's exclusive `menu_navbar` context (29/07/2026) [BC-Break]
- `menu_link` is now tagged `contexts: 'menu,menu_navbar'` (29/07/2026)
- `MenuLinkType` now builds its anchor choices with UiBundle's `BlockAnchorCollector`, a container's nested sections included (29/07/2026)
- `MenuLinkType` now eager-joins the blocks' slots (29/07/2026)
- `MenuExtension` now resolves an anchor's label through that same collector, memoized per page (29/07/2026)
- The blocks collection now takes the full row on the page and menu edit screens (29/07/2026)
- `body` is now a flex column, keeping the footer at the bottom of a page too short to fill the viewport (29/07/2026)
- The share buttons moved out of `<main>` into their own `<aside class="page-share">` (29/07/2026)
- Added `StickyFooterTest` (29/07/2026)
- `user-roles-available` no longer ships ROLE_SUPER_ADMIN, `UserCrudController` offering it to an acting super admin alone (29/07/2026)
- Added a TL;DR and a contents index to the readme (29/07/2026)
- Trimmed the comments across the bundle (29/07/2026)

## v7.11.0

- `--section-bg-muted`, `--footer-border` and `--footer-link-hover-background` are now mixed out of the site's own colors in `sass/_variables.scss` itself, where they were only tinted in the scaffolded theme: the muted flat comes from `--primary` instead of `--surface-alt`'s grey, the footer rule and its link hover from `--footer-background` instead of a flat grey and a black wash (29/07/2026)
- A site with no `assets/styles/themes/theme.css` of its own therefore renders those three differently - see UPGRADE (29/07/2026)
- `--surface-alt` keeps its neutral definition, still backing what genuinely wants a grey (a portfolio thumbnail's empty frame) (29/07/2026)
- Added `--frame-background`, the canvas on both sides of the page once the viewport is wider than `--body-max-width`, with `html` now carrying it in `sass/_general.scss`. Defaults to `var(--background)`, which is what a browser already painted there on its own (29/07/2026)
- The scaffolded `theme.css` now lists the whole override surface - every custom property SiteBundle, UiBundle and SocialBundle read, 101 of them against 31 before - instead of the shape tokens alone (29/07/2026)
- It ships entirely commented out, at the bundle's own defaults: a fresh site freezes nothing, so a later change to a default reaches it, and the file's active lines are exactly what its design decides (29/07/2026)
- Added `ScaffoldThemeTest`, locking that copy against the compiled `:root` - every declared token offered, every offered value current, nothing left active (29/07/2026)
- Removed `--button-background-secondary-light`, the only token of the `:root` no stylesheet ever read - its `-primary-light` counterpart backs the slider's credits strip and a page-section rule, this one backed nothing (29/07/2026) [BC-Break]
- Recompiled `public/css/emails.css`, which had gone stale on `--footer-margin-top` (29/07/2026)
- Removed the page-template mechanism entirely: `TemplateProviderInterface`, `TemplateRegistry`, `SiteTemplateProvider`, `TemplateApplier`, its `c975l.template_provider` compiler pass, the three shipped `config/templates/*.json` arrangements, `PageCrudController::applyTemplate()` and its "Templates" action group (28/07/2026) [BC-Break]
- Removed the `c975l:site:templates:apply` command, the only real use of the mechanism, and one no site had scripted (28/07/2026) [BC-Break]
- A "template" here was only ever a snapshot of example content copied once into Blocks, with no relation kept afterwards: it read as a maintained source of truth while being none, for a page structure a site composes once in its life. "Duplicate" covers a page meant to look like an existing one (28/07/2026)
- `Page::$replaces` and "Publish as replacement" are untouched, both having stopped depending on `applyTemplate()` before this (28/07/2026)
- The scaffolded `assets/styles/themes/theme.css`, now the only starting point a new site gets for its theme, has its three flat neutrals tinted with the site's own colors: `--footer-border` and `--footer-link-hover-background` are mixed out of `--footer-background`, and `--section-bg-muted` out of `--primary` in place of `--surface-alt`'s grey (28/07/2026)
- Being under `scaffold/assets`, that file is only ever written on a first install (`ScaffoldInstaller` leaves an existing asset alone), so every site already running keeps its own theme untouched (28/07/2026)
- `ThemeVariablesCssListener` no longer mentions "an admin applying a preset", the theme-preset mechanism it referred to having been removed from ConfigBundle (28/07/2026)

- Added `Page::$options`, one JSON payload for the page's benign display options (same reasoning as UiBundle's `Block::$data`): every option added from now on is a code change alone, with no schema migration for the apps running this bundle to replay (28/07/2026)
- Added `Page::getOptions()`/`setOptions()`/`getOption()`/`setOption()`, and its first option: `isTitleDisplayed()`/`setIsTitleDisplayed()`, letting an editor drop the layout's own `<h1>` on a page opened by a block already carrying one (28/07/2026)
- `PageCrudController` offers it right under the slug, and carries the whole payload over when a page is duplicated (28/07/2026)
- Added `PageTest`, covering the option accessors, their defaults and the property path EasyAdmin and the layout read them through (28/07/2026)
- `ContentQualityClient` now returns `h1Count` in place of `hasH1`, the check having no way to see a page carrying several `<h1>` until now (28/07/2026) [BC-Break]
- The `content-quality` check reports a page holding several `<h1>` as a warning, valid HTML but as many top-level subjects announced for one page (28/07/2026)
- `PageHealthCheckAdviceBuilder` advises on that case, and still reads the `hasH1` detail of the rows persisted before (28/07/2026)
- Added `--footer-margin-top`, the gap before the footer band being hardcoded while every other footer property already read a token (28/07/2026)
- The scaffolded `assets/styles/themes/theme.css` restates it at its default value (28/07/2026)
- A published page no longer renders the empty `.container` holding the preview alert, its own bottom margin and padding opening a gap between the navbar and the page's first block (28/07/2026)

## v7.10.1

- Replaced ids by hash in translations (27/07/2026)

## v7.10.0

- Removed the theme preset catalog, `SiteThemePresetProvider`, `config/themes/`, `sass/themes/` and the compiled `public/css/themes/` alike (27/07/2026) [BC-Break]
- Removed the `theme-stylesheet` config key, along with its `label.`/`description.` translations (27/07/2026) [BC-Break]
- `StylesheetProvider` no longer takes a `ConfigServiceInterface`, having no config left to read (27/07/2026) [BC-Break]
- Removed `PageController`'s `?preset=<slug>` preview, along with `label.preview_preset_mode` (27/07/2026) [BC-Break]
- The scaffolded `assets/styles/themes/theme.css` now restates every shape token at its default value (27/07/2026)
- Added `--navbar-width`/`--navbar-margin-x`, the navbar's full-bleed being hardcoded in `.menu` while the footer already read the same pair from tokens (27/07/2026)
- Added `--navbar-btn-background`/`-background-hover`/`-color`, the "primary" nav item's pill being invisible on a navbar painted with `--primary` (27/07/2026)
- Added `--navbar-site-name-color`/`--navbar-site-tagline-color`, both hardcoded to `--primary` until now (27/07/2026)
- Fixed the navbar tagline showing `--text` instead of its own color, `_typography.scss` painting the rich-text editor's `<div>` directly (27/07/2026)
- Added `--section-bg-muted`/`-primary`/`-dark`, the three flats a page section can be painted with (27/07/2026)
- `body` now carries `font-weight: var(--font-body-weight)`, the token being declared since 18/02/2024 but read by no rule (27/07/2026)
- Removed the scaffolded `assets/styles/_fonts.css` starter file, superseded by the font upload screen (27/07/2026) [BC-Break]
- Removed the `site-fonts-face-file` config key, along with `FontService`'s parsing of dev-declared `@font-face` (27/07/2026) [BC-Break]
- `FontService` now only offers the uploaded fonts, and no longer depends on `ConfigServiceInterface`/`kernel.project_dir` (27/07/2026) [BC-Break]
- `ThemeVariablesCssListener` now compiles only the `theme-`-prefixed slugs of the theme group, skipping the others instead of turning them into a variable no stylesheet reads (27/07/2026)
- Fixed a lesser admin silently stripping ROLE_SUPER_ADMIN off a user just by saving their record in `UserCrudController` (27/07/2026)
- `UserCrudController` gained an `AdminContextProvider` constructor argument, to know which user is being edited (27/07/2026) [BC-Break]
- `c975l:site:create` now also grants ROLE_EDITOR to the bootstrap user, no `role_hierarchy` being shipped to imply it from ROLE_ADMIN (27/07/2026)
- Added `UserCrudControllerTest`, covering the role choices and the frozen roles field (27/07/2026)
- Added `UserManagementVoter`, keeping a lesser admin off a super admin's account, edit and delete alike (27/07/2026)
- `UserCrudController` now hands that voter to EasyAdmin as its entity permission, in place of the `site-role-admin` role (27/07/2026)
- Added `ContentQualityAnalyzer`, the content-quality checks split off from `ContentQualityHealthCheckProvider` (27/07/2026)
- Added `DeclaredUrlsHealthCheckProvider`, running those same checks over another bundle's declared sitemap urls (27/07/2026)
- Added `DeclaredUrlsHealthCheckPass`, registering one provider per `SitemapProviderInterface` in the container (27/07/2026)
- Added `DeploymentHealthCheckProvider`, checking the http/https redirect and that an unknown url answers a real 404 (27/07/2026)
- Added `DeploymentClient` (27/07/2026)
- `content-quality` now checks the `<title>`'s presence and its 30-65 character length (27/07/2026)
- `content-quality` now checks the meta description's 50-160 character length, not just its presence (27/07/2026)
- `content-quality` now checks the `og:title`/`og:description`/`og:image` share tags (27/07/2026)
- `content-quality` now checks external links too, a dead one only ever a warning (27/07/2026)
- Link checks now send an identifying `User-Agent`, a bare library default being filtered by most big sites (27/07/2026)
- A link answering 403, 429 or LinkedIn's non-standard 999 is now inconclusive, instead of broken (27/07/2026)
- `PageHealthCheckAdviceBuilder` now covers the `deployment` and `urls-<bundle>` kinds (27/07/2026)
- Added the advice lines for the title, description, share tags and external link checks (27/07/2026)
- Fixed a W3C HTML message split into several parts rendering as "line 12: Array" (27/07/2026)
- The scaffolded `MaintenanceSchedule` now schedules the `deployment` and `urls-<bundle>` kinds (27/07/2026)
- `ContentQualityAnalyzer` now analyses urls in batches, instead of firing every request at once and holding every response (27/07/2026)
- A declared url no longer costs an existence HEAD of its own, its analysis response answering it (27/07/2026)
- `DeclaredUrlsHealthCheckPass` now skips abstract and synthetic definitions, which no container can reference (27/07/2026)
- `ScaffoldInstaller::themeImportReminder()` now also fires on a project wiring its assets from `app.js` alone (27/07/2026)
- Removed `ScaffoldInstaller::ensureThemeImport()`, a private method called by nothing (27/07/2026)
- Added a readme section on routing `RunCommandMessage`, for the dashboard's on-demand health check runs (27/07/2026)
- Fixed `UserManagementVoter` denying an account holding ROLE_SUPER_ADMIN without the `site-role-admin` role (27/07/2026)
- A declared url answering 404 is now an error, instead of being reported as not tested (27/07/2026) [BC-Break]
- A url answering 403 or 5xx is now an error too, instead of being reported as not tested (27/07/2026) [BC-Break]
- A url answering 410 is now a warning, deliberately removed but still declared (27/07/2026)
- Added the `label.health_check_url_gone` translation (27/07/2026)
- Added `UserManagementVoterTest` (27/07/2026)
- `c975l:site:create` no longer asks to confirm the password, which it echoes in clear text anyway (27/07/2026)
- `c975l:site:create` now looks for `src/Entity/User.php` on disk, autoloading the class freezing its pre-scaffold version for the whole process (27/07/2026)
- Added `BuildFileWriterTrait`, the atomic build-file write shared by `ThemeVariablesCssListener` and `FontCssListener` (27/07/2026)
- Split the longest methods of the commands, controllers, importers and services into named private helpers (27/07/2026)
- Added `DeploymentHealthCheckProviderTest`, `DeclaredUrlsHealthCheckProviderTest` and `DeclaredUrlsHealthCheckPassTest` (27/07/2026)
- Added `DeploymentClientTest` (27/07/2026)
- Added `SiteCreateCommandTest` (27/07/2026)
- Added a `W3cValidatorClientTest` case on a HTML message returned as an array (27/07/2026)
- Documented the per-row `UserManagementVoter` guard and the frozen roles field in the readme (27/07/2026)
- Documented wiring `theme.css` from `assets/app.js` in the readme, AssetMapper not merging CSS (27/07/2026)

## v7.9.1

- `isIndexable` is now shown as a switch in the pages list, next to `isPublished` (26/07/2026)

## v7.9.0

- Fixed the `viewport` meta missing its comma separator in `layout.html.twig` and `emails/fullLayout.html.twig` (26/07/2026)
- The email layout's `viewport` no longer locks the zoom (26/07/2026)
- `SitePageHealthCheckProvider` now analyses one page at a time, instead of firing every PageSpeed request at once (26/07/2026)
- The layout now preconnects to Matomo's own origin, without needing it in `site-preconnect` (26/07/2026)
- Added `PageDevProfilePathProvider`, declaring every published page to ConfigBundle's `c975l:dev-profile:run` (26/07/2026)
- Added `PagePublicUrlResolver::resolvePath()`, the local path `resolve()` already built, now reusable without `site-url` (26/07/2026)
- Added a readme section on the dev profile (26/07/2026)
- Documented that Matomo's origin is preconnected without being listed in `site-preconnect` (26/07/2026)
- Fixed `label.latest_update` being translated in the `messages` domain instead of `site` in the twelve legal model templates (26/07/2026)

## v7.8.1

- Merged `translations.en/fr/es.js` into a single `translations.js` (26/07/2026) [BC-Break]
- The navbar logo now carries its intrinsic `width`/`height` and a `?v=` cache-buster (26/07/2026)
- `_menu.scss` now sizes the navbar logo (26/07/2026)
- A `ul` inside a `.text-center` container drops its chevron marker (26/07/2026)
- An `ol` inside a `.text-center` container moves its numbers into the centered text flow (26/07/2026)
- `c975l:site:smoke-test` now skips a site left in maintenance (26/07/2026)
- `c975l:site:smoke-test` now lists the page failures when the home page references no asset (26/07/2026)
- `c975l/ui-bundle` is now required in `^1.10`, for `Media::getIntrinsicWidth()`/`getIntrinsicHeight()` (26/07/2026)
- Added `ConfigsJsonTest`, checking every `configs.json` entry has unique slug, expected keys and en/es/fr translations (26/07/2026)
- Added `TranslationsJsTest`, checking `translations.js` carries every shipped locale with the same keys (26/07/2026)

## v7.8.0

- Added `c975l:site:smoke-test`/`SmokeTestClient`, checking every published page and the home page's css/js assets answer 200 (26/07/2026)
- `c975l:site:smoke-test` takes a `--pages-only` option, skipping the asset pass (26/07/2026)
- `SitePageSitemapProvider` now passes `Page::$priority` as-is on its 0-10 scale, `SitemapWriter` doing the conversion to the protocol's 0.0-1.0 (26/07/2026)
- Added `PageBlockLocator`, tracing an image/link found in a page's rendered HTML back to the block that produced it (26/07/2026)
- Content-quality advice lines now list each offending image/link individually, linking to its own block (26/07/2026)
- `PageHealthCheckAdviceBuilder::buildAdvice()` is now keyed by ConfigBundle's `HealthCheckAdviceBuilder::key()` instead of by kind (26/07/2026) [BC-Break]
- Fixed every page's content-quality row showing the last checked page's advice (26/07/2026)
- `W3cCssHealthCheckProvider` now counts the warnings the validator's CSS3 profile predates apart, as benign (26/07/2026)
- Fixed a W3C CSS warning whose `message` comes back as an array rendering as "Array" (26/07/2026)
- Removed the `::-moz-focus-inner`/`:-moz-focusring` pair from `_normalize.scss`, a no-op costing eight W3C validator warnings (26/07/2026)
- Fixed `.btn-secondary`'s label being repainted by `a.btn`/`a:hover`, dropping its contrast to 3.5:1 (26/07/2026)
- `menu_link` now points at the site root for the "home" page instead of costing a 301 hop on every click (26/07/2026)
- `layout.html.twig`'s `robots` meta tag is now overridable per template, and `page.html.twig` sets it from `Page::isIndexable()` (26/07/2026)
- Added a `fontPreload` block in `layout.html.twig`, emitting the preloads before the stylesheets (26/07/2026)
- Added the `sitemap-fields` Stimulus controller, locking a non-indexable page's sitemap fields (26/07/2026)
- `isIndexable` is now carried by page export/import, and `DefaultPagesImporter` seeds the account-related pages as non-indexable (26/07/2026)
- Fixed `clonePage()` dropping `isIndexable`, putting a duplicated noindex page back in the sitemap (26/07/2026)
- `ContentQualityClient::readLinkCheck()` now returns a `LINK_*` verdict string instead of a `bool`, and `isLinkBroken()` only reports a conclusive 4xx/5xx (26/07/2026) [BC-Break]
- `ContentQualityHealthCheckProvider`'s `brokenLinks` detail now carries each link's own url and location instead of a bare url string (26/07/2026) [BC-Break]
- `font_preloads()` is now cached, dropped by `FontCssListener`/`ThemeVariablesCssListener` - it re-queried every font family on every front-end render (26/07/2026)
- Fixed `PageBlockLocator` matching an image against a block holding a filename that merely shares its prefix (`photo-1` vs `photo-11`) (26/07/2026)
- Fixed the sitemap fields being wiped on every save of a non-indexable page - `changeFrequency`/`priority` are now locked read-only, not disabled (26/07/2026)
- Added `Page::$isIndexable`, excluding a page from `sitemap-site.xml` and adding its `robots` meta tag (26/07/2026) [DB-Migration]
- Sitemap generation moved to ConfigBundle: `c975l:site:sitemaps:create` is replaced by `c975l:sitemaps:create`, collecting every bundle's `SitemapProviderInterface` (26/07/2026) [BC-Break]
- Added `SitePageSitemapProvider`, SiteBundle's own contribution to that sitemap (the database pages) (26/07/2026)
- `PagePublicUrlResolver` now builds `/pages/{slug}` without a trailing slash, the canonical form shared with the sitemap (26/07/2026)
- Moved `sitemap.xml.twig`/`sitemap-index.xml.twig` and the "Regenerate sitemap" dashboard shortcut to ConfigBundle (26/07/2026) [BC-Break]
- Removed the scaffold's `App\Command\SitemapCreateCommand`; the scheduler now runs `c975l:sitemaps:create` directly (26/07/2026)
- Removed `SitemapCreateCommand::getChangeFrequency()`/`getPriority()`, dead since pages moved to the database (26/07/2026)
- Fixed `SiteShortcutController` importing the scaffold's `App\Command\SitemapCreateCommand` from bundle code (26/07/2026)
- Fixed the readme's scheduler example missing the `c975l:` prefix on every command (26/07/2026)
- Documented that file-based pages aren't declared in the sitemap, only database pages are (26/07/2026)
- Added `FontPreloadExtension`/`font_preloads()`, emitting `<link rel="preload">` for the theme's own uploaded fonts (26/07/2026)
- The navbar logo is now `loading="eager" fetchpriority="high"` instead of `loading="lazy"` (26/07/2026)
- Fixed the Matomo controller building a `//matomo.js` URL when `site-matomo-url` ends with a slash (26/07/2026)
- Added `label.cookies_dialog`, giving the cookie banner's `role="dialog"` an accessible name (26/07/2026)
- `vanilla-cookieconsent` is now served from the bundle instead of jsDelivr (26/07/2026)
- Fixed `a.btn` overriding `.btn-secondary`'s and `.btn-link`'s own text color in `emails.css` (26/07/2026)
- Renamed the `cookieConsent`/`collectionItemSort` Stimulus controllers to `cookie-consent`/`collection-item-sort` (26/07/2026)
- Removed the dead `templates/emails/emails.min.css`, emails inline `public/css/emails.min.css` (26/07/2026)

## v7.7.5

- Page's own blocks now render full-width outside `layout.html.twig`'s `.container`, instead of constrained inside it (24/07/2026)
- Fixed the active menu item's background color never applying, invalid `rgba()` usage on `--primary` (24/07/2026)

## v7.7.4

- `BlockDataExporter`/`BlockDataImporter` now carry a PDF's `.webp` thumbnail alongside it in Sync exports/imports, reused as-is via `Media::$importedThumbnailPath` instead of regenerating it with Ghostscript (24/07/2026)

## v7.7.3

- Fixed `BlockDataExporter`/`BlockDataImporter` silently dropping a Media's `name` from Sync exports/imports
- Added `FontBulkImportController`, letting an admin upload several font files at once from the Font list
- Added `FontFilenameParser`, guessing each font's name/weight/style from its filename

## v7.7.2

- Fixed `CollectionItemImportProvider` failing to import items into a newly created collection (24/07/2026)

## v7.7.1

- Added `ImportmapProvider`, declaring `controllers-admin.js`/`controllers.js`'s importmap.php entries for ConfigBundle's `c975l:config:check-importmap` (24/07/2026)

## v7.7

- Fixed the cookie consent banner showing the same text twice, once as title and once as description (24/07/2026)
- Added `PageEditUrlResolver`, so PageSpeed Insights/W3C/content-quality/mixed-content health check rows also link to the page's own edit screen, alongside its public url (24/07/2026)
- The weekly `c975l:health-check:run` scheduler entry now also covers the `ssl-certificate`/`mixed-content`/`seo-files`/`redirect-chains` kinds, previously left out (24/07/2026)
- The dashboard guided tour's sidebar entries now reuse each screen's own `crud/index`/`crud/edit` override explanatory text as their `description`, instead of showing title-only (24/07/2026)
- `PageHealthCheckAdviceBuilder` now logs a warning for a health check kind it has no advice mapped for, instead of staying silent (24/07/2026)
- Extracted `HealthCheckErrorRowTrait`, shared by every `HealthCheckProviderInterface` implementation's "the check itself failed" row (24/07/2026)
- `SitePageHealthCheckProvider` now skips a not-yet-deployed page instead of spending a PageSpeed Insights quota call on it, same `PageExistenceChecker` guard as the W3C/content-quality providers (24/07/2026)
- `W3cHtmlHealthCheckProvider`/`W3cCssHealthCheckProvider`/`ContentQualityHealthCheckProvider` now run every page's request concurrently instead of serially, same `request()`/`read()` pattern as `SitePageHealthCheckProvider`'s own PageSpeed calls (24/07/2026)
- Page not found rows (W3C, content-quality) now use `HealthCheckResult::STATUS_SKIPPED` instead of a warning, and a shorter "Page not found (not tested)" summary (24/07/2026)
- Split `W3cHealthCheckProvider` into `W3cHtmlHealthCheckProvider`/`W3cCssHealthCheckProvider` (kinds `w3c-html`/`w3c-css`), each its own row instead of one combined HTML+CSS row (24/07/2026)
- Extracted `AbstractW3cValidationHealthCheckProvider`, shared by the two W3C providers (24/07/2026)
- `PageHealthCheckAdviceBuilder` advice lines now carry an optional direct link to the external validator's own report for the page (W3C, PageSpeed Insights, securityheaders.com) (24/07/2026)
- The Page edit screen's Health check tab no longer shows the table's search/status/kind filter bar - a single page only ever has a handful of rows (24/07/2026)
- Moved the QR code out from below the whole tabbed form into the "Data" tab, where it belongs (24/07/2026)
- Added `PageQrCodeType`, backing the QR code's new tab-scoped rendering (24/07/2026)
- `W3cHealthCheckProvider` now checks a page exists (single `HEAD` request) before calling the W3C validators (24/07/2026)
- Removed `WaveHealthCheckProvider`/`WaveApiClient` and its monthly cron entry (24/07/2026)
- Extracted `PageExistenceChecker`, shared by `W3cHealthCheckProvider` and `ContentQualityHealthCheckProvider` (24/07/2026)
- `ContentQualityHealthCheckProvider` now checks each page exists before analyzing it, same as `W3cHealthCheckProvider` (24/07/2026)
- `SecurityHeadersHealthCheckProvider` now checks the homepage only (24/07/2026)
- `ContentQualityHealthCheckProvider`'s details now carry `hasDescription`/`hasH1` alongside `imagesWithoutAlt`/`brokenLinks` (24/07/2026)
- Added a "Health check" tab on the Page edit screen, showing that page's own results (reusing ConfigBundle's shared table/gauges) plus short actionable advice per issue found (24/07/2026)
- Added `PageHealthCheckAdviceBuilder`/`PageHealthCheckExtension`/`PageHealthCheckPanelType` backing the new tab (24/07/2026)
- Wrapped the Page edit form's existing fields into a "Data" tab, alongside the new "Health check" one (24/07/2026)
- Documented that `c975l:health-check:run` must run against production's own database, same constraint as `sitemaps:create`/`backup` (24/07/2026)
- Added `ContentQualityHealthCheckProvider`/`ContentQualityClient`, checking each published page for a missing meta description, missing `<h1>`, images without `alt`, and broken internal links (24/07/2026)
- Added the free `content-quality` kind to the weekly Health check scheduler entry (24/07/2026)
- `PagePublicUrlResolver` now builds each page's path through the real router instead of a hand-built string (24/07/2026)
- `PageSpeedInsightsClient`/`SitePageHealthCheckProvider` now run every page's PageSpeed Insights request concurrently instead of serially (24/07/2026)
- Fixed the cookie consent banner's `data-*-value` attributes never matching its `cookieConsent` Stimulus controller (24/07/2026)
- Extracted `PagePublicUrlResolver`, shared by every `HealthCheckProviderInterface` implementation (23/07/2026)
- Added `HealthCheckRunner`/`c975l:health-check:run --kind=` (23/07/2026)
- Added `SecurityHeadersHealthCheckProvider`, checking each published page's HTTP response headers (23/07/2026)
- Added `W3cHealthCheckProvider`, validating each published page's HTML/CSS markup (23/07/2026)
- Added `WaveHealthCheckProvider`, running WebAIM's WAVE accessibility scan against every published page (23/07/2026)
- Added `SiteBlockOwnerResolver` for UiBundle's block-move feature (23/07/2026)
- `PageCrudController`/`MenuCrudController` now expose their "blocks" field to UiBundle's drag-to-a-different-section move (23/07/2026)
- Added `CollectionGroup` entity/`CollectionCrudController` (23/07/2026)
- `CollectionItem`'s free-text `group` is now a required `CollectionGroup` relation - see UPGRADE.md (23/07/2026) [BC-Break] [DB-Migration]
- `CollectionItemCrudController` now requires browsing into a collection instead of a free-text group (23/07/2026)
- Expanded the explanatory text on the Collection/Collection item screens (23/07/2026)
- `CollectionItemImportProvider`/`CollectionItemImportCommand` now auto-create the referenced collection if missing (23/07/2026)
- Extracted `CollectionGroupResolver`, shared by `CollectionItemImportProvider`/`CollectionItemImportCommand` (24/07/2026)
- Added `SitePageHealthCheckProvider`/`PageSpeedInsightsClient`, feeding ConfigBundle's "Health check" dashboard with PageSpeed Insights scores (23/07/2026)
- Added a weekly `c975l:health-check:run` entry to the maintenance scheduler (23/07/2026)
- Fixed `PageSpeedInsightsClient` raising an unclear error when no API key is configured (23/07/2026)
- A missing PageSpeed Insights API key now shows as a warning on the Health check page and as a dashboard alert (23/07/2026)
- Added `CollectionItemExportProvider`/`CollectionItemImportProvider`, plugging Collection items into ConfigBundle's "Sync" content export/import (23/07/2026)
- Fixed `PageExportProvider`/`PageImportProvider` silently dropping a container block's nested slots (23/07/2026)
- Fixed `PageExportProvider`/`PageImportProvider` not carrying a block's entrance `animation` through Sync exports/imports (23/07/2026)
- Added `SiteGraphicExportProvider`/`SiteGraphicImportProvider`, plugging site graphics into ConfigBundle's "Sync" content export/import (23/07/2026)
- Fixed `PageExportProvider`/`PageImportProvider` silently dropping a Page's own `summarySocialNetwork` and `ogImage` from Sync exports/imports (23/07/2026)
- Extracted `BlockDataExporter`/`BlockDataImporter` out of `PageExportProvider`/`PageImportProvider` (23/07/2026)
- Added `RedirectExportProvider`/`RedirectImportProvider`, plugging Redirects into ConfigBundle's "Sync" content export/import (23/07/2026)
- Added `MenuExportProvider`/`MenuImportProvider`, plugging Menus into ConfigBundle's "Sync" content export/import (23/07/2026)
- Added `SiteEssentialActionProvider`, contributing a Pages/Menus/Fonts setup checklist to ConfigBundle's dashboard "essential actions" (23/07/2026)
- Added `PageExportProvider`, plugging Pages into ConfigBundle's "Export sync (everything)" dashboard shortcut (23/07/2026)
- Added `FontExportProvider`, plugging Fonts into ConfigBundle's "Export sync (everything)" dashboard shortcut (23/07/2026)
- Redirect/Site graphics/Menu/Font/Form/Email template menu entries are now tagged `tier: advanced` (23/07/2026)
- SiteShortcutProvider's dashboard shortcuts are now tagged with a `ShortcutProviderInterface::CATEGORY_*` (23/07/2026)
- Site name in the navbar now links to the homepage (23/07/2026)
- Renamed the `twig_content` block's category from `label.category_migration` to `label.category_twig` (23/07/2026)
- Fixed README's `routes.yaml` example pointing at `Controller/` instead of `src/Controller/` (23/07/2026)
- Added `SslCertificateHealthCheckProvider`/`SslCertificateClient`, checking the site's TLS certificate expiry (24/07/2026)
- Added `MixedContentHealthCheckProvider`/`MixedContentClient`, flagging http:// resources loaded from an https:// page (24/07/2026)
- Added `SeoFilesHealthCheckProvider`/`SeoFilesClient`, checking robots.txt/sitemap-site.xml are reachable and sane (24/07/2026)
- Added `RedirectChainHealthCheckProvider`, detecting redirect chains/loops from the `Redirect` entity (24/07/2026)
- `PageHealthCheckAdviceBuilder` now advises on an expiring TLS certificate and on mixed-content resources (24/07/2026)

## v7.6.8

- Expanded the explanatory text on the Page/Redirect/Menu/Site graphics/User/Font/Collection item index and edit screens (22/07/2026)
- Removed the detail/view page on Redirect, Menu, Site graphics, Font and Collection item (22/07/2026)
- Added a Cancel action on every create/edit screen (22/07/2026)
- Added `Font` entity/`FontCrudController`, letting an admin upload their own TTF/WOFF/WOFF2 font files (22/07/2026)
- Added `FontCssListener`, compiling uploaded fonts into `public/bundles/build/site-fonts-uploaded.css` (22/07/2026)
- `FontService` now also offers admin-uploaded font names alongside the dev-declared ones (22/07/2026)
- Added `FontService`, exposing `@font-face` font-family names to ConfigBundle's `font`-kind config fields (21/07/2026)
- Added `site-fonts-face-file` config key, pointing to the CSS file declaring `@font-face` fonts (21/07/2026)
- `theme-font-family-title`/`-body`/`-accent` are no longer `restricted` - any `ROLE_ADMIN` can edit them (21/07/2026)
- `ThemeVariablesCssListener` now appends a generic font fallback (`sans-serif`/`monospace`) to a bare custom font name (21/07/2026)
- Added a scaffolded `assets/styles/_fonts.css` starter file with an example `@font-face` declaration (21/07/2026)
- Page/Font "Export selection" now works in production, no longer dev-only (22/07/2026)
- Lowered the Page/Font "Export selection" permission from `site-role-editor` to `site-role-admin` (22/07/2026)

## v7.6.7

- Added `ProcedureProvider`, contributing admin help procedures to ConfigBundle's dashboard AI assistant
- Added `--navbar-background-scrolled`/`--navbar-text-scrolled` CSS variables and `.menu.is-scrolled` styling
- Fixed menu toggle icon color to follow `--navbar-text` instead of `--primary`

## v7.6.6

- `ThemeVariablesCssListener` now throws on write failure instead of failing silently (20/07/2026)

## v7.6.5

- Corrected scaffold files (20/07/2026)
- Cleaned ContactForm references (20/07/2026)

## v7.6.4

- Modified scaffold SitemapCreateCommand as specific files not needed anymore (20/07/2026)

## v7.6.3

- Harmonized SQL exports (20/07/2026)

## v7.6.2

- Added `MenuLinkType`'s `primary` checkbox for filled-button menu links (20/07/2026)
- Fixed navbar `.menu-link:hover`/`:focus` not changing text color (20/07/2026)
- `BackupCommand` dropped the `--full` option - see UPGRADE.md (20/07/2026) [BC-Break]
- Fixed `BackupCommand::dumpTable()`'s FK constraint order and `_archives` table handling (20/07/2026)
- `BackupCommand`'s complete file backup now also re-runs periodically (20/07/2026)
- Added `SessionNonceGenerator` for a stable per-session CSP nonce (20/07/2026)
- Added `EmailLayoutProvider` for branded email preview/send (20/07/2026)
- Added info paragraphs to the User CRUD index (20/07/2026)
- Restored `GalleryShowcaseProvider` (20/07/2026)
- `EmailVerifier`/`UserRegistrar` now send the registration confirmation email through `EmailService` - see UPGRADE.md (20/07/2026) [BC-Break]
- Fixed `ExportTablesCommand` truncating `site_config` on export (20/07/2026)

## v7.6.1

- Corrected dependency (20/07/2026)

## v7.6

- Added "Email templates" admin menu entry (19/07/2026)
- Fixed `SiteMediaUsageProvider`/`SiteBlockEditUrlProvider` duplicating the same block-focus URL building, now shared via `BlockFocusUrlTrait` (19/07/2026)
- Fixed `security/login.html.twig` still showing the sign-in form below the "already logged in" notice instead of hiding it (19/07/2026)
- Removed `app_logout` from scaffold's `LinkableRouteProvider` linkable routes (19/07/2026)
- Fixed `ArticleBlockCacheInvalidationListener`/`MenuCacheInvalidationListener` duplicating the same Doctrine listener skeleton, now shared via `AbstractBlockCacheInvalidationListener` (19/07/2026)
- Fixed `MenuExtension`'s "page:ID(#fragment)" target-parsing duplicated across 4 methods, now shared via `parseTarget()` (19/07/2026)
- Fixed `CollectionItemSourceProvider::detail()` re-deriving fields already computed by `toCollectionItemModel()` (19/07/2026)
- Fixed `EmailVerifier`'s `getId()` duck-typing check repeated 3x, now a shared `getUserId()` helper (19/07/2026)
- "register"'s CGU checkbox links to the site's real terms-of-use page again, via UiBundle's new `FormField::$url` - see UPGRADE.md (19/07/2026)
- "register"/"reset_password_request" Forms now show an "already logged in" notice instead of the form to an authenticated visitor, via UiBundle's `RequiresAnonymousInterface` (19/07/2026)
- Moved `scaffold/templates/registration/confirmation_email.html.twig`/`reset_password/email.html.twig` to bundle-owned `templates/emails/confirmation_email.html.twig`/`reset_password_email.html.twig`, same as `contact_notification.html.twig` - see UPGRADE.md (19/07/2026) [BC-Break]
- Fixed `security/login.html.twig`'s "forgot password"/"create account" links pointing at the removed `app_register`/`app_forgot_password_request` routes - see UPGRADE.md (19/07/2026) [BC-Break]
- Unified register/reset-password-request onto the generic "form" Block mechanism - see UPGRADE.md (19/07/2026) [BC-Break]
- Removed `user-registration-enabled` config, replaced by `Form::$enabled` - see UPGRADE.md (19/07/2026) [BC-Break]
- Renamed `findOneByBlockKind()`/`site_page_for_block()` to `findOneByFormBlockName()`/`site_page_for_form_block()` - see UPGRADE.md (19/07/2026) [BC-Break]
- Rate limiting on register/reset-password-request now uses the shared `limiter.ui_form` - see UPGRADE.md (19/07/2026) [BC-Break]
- Renamed `CollectionEntry` to `CollectionItem` - see UPGRADE.md (19/07/2026) [BC-Break] [DB-Migration]
- `CollectionItemCrudController` index is now a two-step group-then-items screen (19/07/2026)
- Fixed `DefaultPagesImporter` never backfilling the "contact" Form/EmailTemplate on existing sites (19/07/2026)
- `c975l:site:create` now also runs `c975l:ui:form-field-template:import-defaults` (19/07/2026)
- Removed `register.html.twig`/`reset_password/request.html.twig` templates - see UPGRADE.md (19/07/2026) [BC-Break]
- Added `PageRepository::findOneByBlockKind()`/`site_page_for_block()` Twig function (19/07/2026)
- Fixed "register" Block showing blank instead of a "registration is not open" notice (19/07/2026)
- Added `SiteBlockEditUrlProvider` for UiBundle's front-end "Edit this block" button (19/07/2026)
- Added `EmailVerifier`/`UserRegistrar`/`PasswordResetter` bundle services, moved out of scaffold - see UPGRADE.md (18/07/2026) [BC-Break]
- Added `register`/`reset_password_request` Block kinds - see UPGRADE.md (19/07/2026)
- Added "Forms" admin menu entry (19/07/2026)
- `DefaultPagesImporter` now also seeds "register"/"forgot password"/"contact" pages - see UPGRADE.md (19/07/2026)
- Menu rendering now eager-joins and caches blocks instead of querying per link/menu (19/07/2026)
- Page's "Summary for social networks" field now supports UiBundle's AI rephrase button (19/07/2026)
- Moved `FormBotProtection` to UiBundle, shared with its `form` Block - see UPGRADE.md (19/07/2026) [BC-Break]
- Fixed "Publish as replacement" never showing on the page edit screen (19/07/2026)
- Fixed title-change confirmation modal showing an empty message (Stimulus controller id casing) (19/07/2026)
- Added optional `label` field to `menu_link` (19/07/2026)
- Fixed in-page anchor links losing their `#...` on click (Turbo Drive re-visit) (19/07/2026)
- Removed `RegistrationFormType`/`ResetPasswordRequestFormType`, now built from UiBundle `Form` rows - see UPGRADE.md (19/07/2026) [BC-Break]
- Moved `DnsEmail`/`DnsEmailValidator` to UiBundle - see UPGRADE.md (19/07/2026) [BC-Break]
- Added `password`/`password_repeated`/`url`/`tel`/`number`/`date` field types to `FormField` (19/07/2026)
- Fixed required checkbox fields silently accepting an unchecked box (19/07/2026)
- Fixed `FormFieldNamer` silently renaming a restricted field's stable key on label edit (19/07/2026)
- Fixed `label.accept_tou` English translation using the wrong placeholder (19/07/2026)
- Removed `menu_link`'s `asCopyright` checkbox, replaced by `site-menu-link-copyright-auto` config - see UPGRADE.md (19/07/2026) [BC-Break]
- Fixed footer copyright notice being inconsistent with/without a "Copyright" menu link (19/07/2026)
- `DefaultPagesImporter` now also seeds `contact_notification`/`account_validation`/`password_reset` EmailTemplate rows (19/07/2026)
- Emails now compose via `email_template_body()` and share one layout, editable from admin - see UPGRADE.md (19/07/2026) [BC-Break]

## v7.5.3

- Renamed `site-navbar-fixed` (`bool`) config key to `site-navbar-position` (`text`, free CSS position value: relative/sticky/fixed/static...) (17/07/2026) [BC-Break]
- Navbar now bleeds full-viewport-width like the footer already did (17/07/2026)
- `menu_link` targets can now point at a page's own in-page anchor (`page:ID#anchor-blockId`), listed right under that page's entry in `MenuLinkType`'s picker (17/07/2026)
- `menu_link` targets can now be an unpublished page too, flagged "(draft)" in the picker instead of being filtered out (17/07/2026)
- "Publish as replacement" is now a per-page action group listing every other page as a target, no longer limited to a template-created draft's own pre-filled target; removed from the index/detail row actions, edit screen only (17/07/2026) [BC-Break]
- `CollectionEntry` now has its own `slug`, unique within its `group`, auto-filled/de-duplicated by `CollectionEntryCrudController` (17/07/2026) [DB-Migration]
- `CollectionEntrySourceProvider` now implements `detail`, so the `collection` block can link an item straight to its own detail page (17/07/2026)
- `PageController::home()` now sets the `page` request attribute so a `collection` block on the home page can still resolve its items' detail links (17/07/2026)
- Removed `GalleryShowcaseProvider`: SiteBundle no longer contributes a `articles_slider`/`menu_link` showcase to UiBundle's block gallery (17/07/2026) [BC-Break]
- Fixed `c975l:site:collection-entry:import` never setting the entry's new required `slug`, crashing on flush (17/07/2026)
- Fixed drag-and-drop reorder corrupting a group's order once it spans more than one index page, by keeping `CollectionEntry`'s index on a single page (17/07/2026)
- Fixed an anchored `menu_link` rendering a blank label instead of falling back to the page's own title when its target block's title/anchor were both since cleared (17/07/2026)

## v7.5.2

- Footer's full-bleed width/margin and border are now `--footer-width`/`--footer-margin-x`/`--footer-border` (defaults unchanged) instead of hardcoded, so a plain/minimal footer template can realign it with the rest of the page instead of overriding raw CSS (17/07/2026)
- Added `site_copyright()` Twig function, replacing the "© firstYear - currentYear" logic duplicated in `layout.html.twig`/`emails/fullLayout.html.twig` - keeps both languages' own punctuation before the site name (French/Spanish's space before ":", English's none) instead of picking one (17/07/2026)
- A `menu_link` block can now be flagged "asCopyright" (`MenuLinkType`) to show the live computed copyright as its label instead of its target page's title - lets a footer's "Copyright" page link double as the copyright notice instead of showing both side by side (17/07/2026)
- Added `--footer-link-hover-background` (defaults to today's `rgba(0, 0, 0, .1)`) - `.menu-link:hover`'s background wasn't scoped to the navbar dropdown it was meant for and was leaking into the footer; a plain/minimal footer template now sets it to `transparent` instead (17/07/2026)
- `site_copyright()` now also collapses to a single year in emails when `site-first-online-date` is unset or matches the current year, instead of always showing a redundant range there (17/07/2026)
- `site-navbar-position` now only accepts `relative`/`sticky`/`fixed`/`static`/`absolute`, any other value is ignored instead of being inlined verbatim into the navbar's `style` attribute (17/07/2026)

## v7.5.1

- Renamed "page templates" to "templates", decoupled from theme presets (see UPGRADE) [BC-Break]
- Theme presets no longer reference a template; `?preset=` preview only shows the shape now [BC-Break]
- Renamed `agency-home-warm` template to `agency-home`, `portfolio-blueprint` to `portfolio-showcase` [BC-Break]
- Added a generic `default` template
- Scaffold now also ships an editable `assets/styles/themes/theme.css`
- `c975l:scaffold:install`/`c975l:site:create` remind you to wire its `@import` into `app.css` yourself
- Removed the `warm`/`blueprint` theme presets (see UPGRADE) [BC-Break]
- Renamed `sass/page-templates/` to `sass/themes/` [BC-Break]

## v7.5

- Index-page inline row actions now icon-only with hover-title label (16/07/2026)
- Theme presets simplified to shape only, colors/fonts removed; `warm-artisan` renamed to `warm` (16/07/2026) [BC-Break]
- Added `blueprint` theme preset and a per-preset preview action (16/07/2026)
- Added `portfolio-blueprint` page template, demoed by the `blueprint` preset's preview (16/07/2026)
- Applying a page template now creates a draft copy instead of editing the live page (16/07/2026) [BC-Break]
- Added `PageTemplateProviderInterface`/`PageTemplateRegistry` for bundle-contributed page templates (16/07/2026) [BC-Break]
- Fixed `articles_slider` cache invalidation; added `CollectionEntry` and its import command (16/07/2026)
- Added per-item detail pages for a `collection` block, rendered by a real `Page` referenced via its new `detailPage` field (16/07/2026)
- Replaced `agency-home-warm`'s real 975L copy with generic placeholder content (16/07/2026)
- Replaced cookie consent with `vanilla-cookieconsent` v3.1.0, gating `video_iframe` and rewriting the cookies legal copy (16/07/2026) [BC-Break]

## v7.4

- Added admin-editable theme (colors/fonts/light-dark mode) compiled to CSS custom properties by `ThemeVariablesCssListener`, inlined into emails via the new `theme_variables_css()` Twig function - replaces the old per-app `_user-variables.css`/`_user-typography.css` email override stubs, any app-level override of those two files stops applying (15/07/2026) [BC-Break]
- Added theme presets (`config/themes/*.json`, `SiteThemePresetProvider`), applicable from the dashboard and previewable per-page via `?preset=<slug>` before committing (15/07/2026)
- Added page templates (`config/page-templates/*.json`, `SitePageTemplateProvider`, `PageTemplateApplier`), applicable from a page's edit screen or via the new `c975l:site:pages:apply-template` command (15/07/2026)
- A theme preset's `?preset=` preview can now also demo its associated page template's block arrangement, not just its colors/fonts/shape (15/07/2026)
- Added page-template "shape" stylesheets (`sass/page-templates/*`, radii/shadows/nav/footer), activated via the `theme-stylesheet` config (15/07/2026)
- Added `|linkify` Twig filter, turning bare URLs in raw text into safe links (15/07/2026)
- Added registration/reset-password anti-spam protections: DNS-validated email, honeypot + minimum submit delay, optional GDPR consent checkbox, rate limiting (15/07/2026)
- Extracted the honeypot field and submission-timing check shared by the registration/reset-password scaffold into `FormBotProtection`, instead of duplicating that logic in each scaffolded Form/Controller (15/07/2026)
- `DnsEmail`'s DNS/MX lookup is now cached per domain (`cache.app`, 6h TTL) instead of hitting DNS on every validation, including every EasyAdmin edit of an existing user (15/07/2026)
- The optional GDPR consent checkbox now actually rejects an unchecked submission server-side (`Assert\IsTrue`) - `required => true` alone was HTML5-only and enforced nothing (15/07/2026) [BC-Break]
- `c975l:site:create` now also wires Symfony's `login_throttling` onto the "main" firewall (15/07/2026)
- Removed `apple-touch-icon.png`/`favicon.ico` from `BackupCommand`'s standard excludes, now Media rows rather than static files (15/07/2026)

## v7.3.6

- Modified view for Messenger messages in error (14/07/2026)
- Added test to trigger deprecations (14/07/2026)

## v7.3.5.1

- Corrected overflow-x for footer (14/07/2026)

## v7.3.5

- Suppressed DependencyInjection as not needed (14/07/2026)

## v7.3.4

- Added scaffold files  (14/07/2026)
- Corrected emails/fullLayout.html.twig (14/07/2026)
- Corrected scaffold/RegistrationController (14/07/2026)

## v7.3.3

- Added LinkableRouteProvider to scaffold to be able to be used in MenuLink Block (14/07/2026)

## v7.3.2

- Added `--button-background-success`/`-danger` styles (13/07/2026)
- Added gallery showcases for "articles_slider" and "menu_link" blocks (13/07/2026)
- Corrected Backup Command (13/07/2026)
- Added help text to the Menu CRUD index (13/07/2026)
- Added editable email texts and legal mentions Config entries (13/07/2026)
- Added `email-header` Menu location, mirroring `email-footer` (13/07/2026)
- Added Command to purge old messenger_messages and alert on failures (13/07/2026)
- Added `.btn-link` style (13/07/2026)
- Corrected undefined `--primary`/`--secondary` CSS variables (13/07/2026)

## v7.3.1

- Moved tests to the right place (13/07/2026)
- Added dependency to symfonycasts/reset-password-bundle (13/07/2026)

## v7.3

- Added duplication of page (12/07/2026)
- Suppressed Redirection to when a page is definitely suppressed (12/07/2026)
- Added `email-footer` Menu location so the email footer can be defined by the client from the backoffice, independently from the site footer (12/07/2026)
- Corrected `emails.scss` to compile `:root` variables directly instead of duplicating them by hand in `templates/emails/_variables.scss` (12/07/2026)
- Added tests (12/07/2026)
- Corrected scaffold/MaintenanceSchedule.php (12/07/2026)
- `Menu` (navbar/footer/email-footer) now owns a single sortable `blocks` collection, so menu links (a "menu_link" Block kind) and other blocks can be freely reordered together (12/07/2026) [BC-Break] [DB-Migration]
- Corrected logo in navbar (13/07/2026)

## v7.2.7

- Corrected footer margin to avoid horizontal scroll (11/07/2026)
- Added navbar display without menu (11/07/2026)

## v7.2.6.1

- Corrected xlf files (11/07/2026)

## v7.2.6

- Re-added block share in layout.html.twig a used by Twig templates to not display (11/07/2026)
- Added configs value used for display informations (11/07/2026)

## v7.2.5

- Updated What's new (11/07/2026)

## 7.2.4

- Modified exception when register is disabled (11/07/2026)

## v7.2.3

- Added ArticlesSlider ratio possibility (11/07/2026)

## v7.2.2

- Merged selector for MenuItem (11/07/2026)

## v7.2.1

- Modified role access (11/07/2026)
- Added placeholder for SociaShare (11/07/2026)
- Modified restriction on configs (11/07/2026)

## v7.2

- Added a Command to interactively create the new site (05/07/2026)
- Added Controllers redirections for wrong methods calls (09/07/2026)
- Modified Matomo component (09/07/2026)
- Added css class `legal` + sections in legal models (09/07/2026)
- Corrected Matomo component (09/07/2026)
- Renamed Page description to summarySocialNetwork (10/07/2026) [DB-Migration]
- Modified Dashboard sortcuts (10/07/2026)
- Re-ordered xlf files (10/07/2026)
- Modified ArticleSlider to use article.hook (10/07/2026)
- Added click on image to go to article for ArticlesSlider (10/07/2026)

## v7.1.7

- set `user-registration-enabled` to true, otherwise we can't create the first user (05/07/2026)
- Added scaffold folder for overriding src, templates, to be used in site, if needed (08/07/2026)
- Added translations to Twig Error templates (08/07/2026)
- Added possibility to upload user defined error images (08/07/2026)
- Added isPublished on default imported pages (08/07/2026)

## v7.1.6

- Corrected css for footer on mobile (05/07/2026)
- Added a config value to allow fixed navbar (05/07/2026)

## v7.1.5

- Added a Command to bulk export data from tables site_* + Shortcut on admin dashboard(05/07/2026)

## v7.1.4

- Moved favicon/apple-touch-icon/og-image/logo from plain config paths to site_media managed from a new "Site graphics" CRUD (05/07/2026)
- Added `ogImage` to Page, letting each page override the site's default og-image (05/07/2026)
- Added dashboard alerts (via ConfigBundle's new `AlertProviderInterface`) for site graphics not yet uploaded (05/07/2026)
- Added `SiteMediaUsageProvider` so UiBundle's Media library can show where a site graphic/page og-image/block media is used (05/07/2026)
- Made template pages/page.html.twig extend `@c975LSite/layout.html.twig` (05/07/2026)
- Added Menu/MenuItem entitys to manage the site's main menu (05/07/2026) [BC-Break]
- Taken Menu/Navbar/Footer components + sass from c975L/UiBundle and wired them (with Matomo/CookieConsent) directly into layout.html.twig's navigation/footer blocks, removing the `logoPrintOnly` block (05/07/2026) [BC-Break]
- Added tagline in layout (05/07/2026)
- Added config value to allow display of site name (05/07/2026)
- Added `site-preconnect` config to preconnect to external origins used by HostedBy/MadeBy/Matomo (05/07/2026)
- Added a "Regenerate sitemap" dashboard shortcut via ConfigBundle's new `ShortcutProviderInterface`, reusing `SitemapCreateCommand` (05/07/2026)

## v7.1.3

- Added the display of page description on page, before it was hidden (04/07/2026)
- Added a What's new file that will appear on main dashboard + menu (04/07/2026)
- Added a QrCode by page on the crud edit page (04/07/2026)
- Protected routes that were not in crud controllers (04/07/2026)

## v7.1.2

- Added config values (04/07/2026)
- Removed twig blocks in legal model as cannot be used anymore (04/07/2026)
- Translated (IA) legal model in english and spanish (04/07/2026)
- Added global info on CrudController (04/07/2026)

## v7.1.1

- Added Export dropdown (SQL/CSV/JSON) to Page, Redirect, and User CRUD controllers, using ConfigBundle's `TableExporter` (04/07/2026)
- Added severity on configs (04/07/2026)
- Added desciptions for Blocks (04/07/2026)
- Corrected Config Relation (04/07/2026)

## v7.1

- Suppressed home fallback on physical template (04/07/2026)
- Added component ArticleSlider (04/07/2026)
- Added config to allow/unallow user's registration (04/07/2026)
- Added UserCrudController (04/07/2026)
- Added `user-roles-available` config to manage selectable roles from the backoffice (04/07/2026)
- Added preview for pages not yet published (04/07/2026)

## v7.0

- Deleted Twig2MdCommand (28/06/2026)
- Removed page position as not needed (28/06/2026)
- Changed name of sitemap from sitemap-pages to sitemap-site (28/06/2026)
- Suppressed the discovery of physical templates, everything is in database [BC-Break] (28/06/2026)
- Added  `isDeleted` fields to `Page` entity (28/06/2026)
- Page deletion is now a soft-delete: row kept in DB, content cleared, URL returns 410 Gone (28/06/2026)
- Added Redirect sytem for global urls (28/06/2026)
- Transformed EasyAdmin action to import default pages to a Command (01/07/2026)
- Moved sass related to components to c975L/UiBundle (01/07/2026)
- Added possibility to delete/undelete pages (01/07/2026)

## v6.28.2

- Added ManyToMany relation page-blocks (27/06/2026)
- Added StyleSheetProvider to load stylesheets automatically (27/06/2026)
- Removed animations.css (27/06/2026)

## 6.28.1

- Put icons in their own folder (27/06/2026)
- Added a controller.js to register stimulus controllers (27/06/2026)
- Moved related controllers + sass to c975L/UiBundle (27/06/2026)
- Updated Readme (27/06/2026)

## v6.28

- Added priority and changeFrequency fields for pages (24/06/2026)
- Moved components to c975L/UiBundle (simply replace "twig:c975LSite" by "twig:c975LUi") (25/06/2026) [BC-Break]
- Changed the way src folders are exposed (26/06/2026)
- Suppressed Articles as they are a Block in c975L/UiBundle (26/06/2026)
- Renamed Services (26/06/2026)
- Suppressed bash scripts and replaced backup by a command (26/06/2026)
- Added Schedule Component require (26/06/2026)
- Added c975l:prefix for Command (26/06/2026)

## v6.27.4

- Added composer require for c975l/ui-bundle (24/06/2026)

## v6.27.3

- Renamed method in MenuProvider (22/06/2026)
- Corrected default configs (22/06/2026)
- Added translated messages (22/06/2026)

## v6.27.2

- Corrected SitemapCreateCommand

## v6.27.1

- Removed use of Fixtures to load default values and made use of ConfigBundle Command (22/06/2026)

## v6.27

- Added time for maintenance access (15/06/2026)
- Added join for article medias (18/06/2026)
- Corrected Sitemap command to include pages in database (18/06/2026)
- Moved Listener logic to CrudControllers (18/06/2026)
- Moved MaintenanceListener to c975L/ConfigBundle (22/06/2026)

## v6.26.2

- Added missing services.yaml file (12/06/2026)

## v6.26.1

- Added maintenance mode (11/06/2026)
- Corrected script for slider auto size (11/06/2026)

## v6.26

- Renamed/deleted services (06/06/2026)
- Added Pages/Articles management (06/06/2026) [Needs db migration]
- Added automatic slider (06/06/2026)
- Added WAI compatibility for slider (06/06/2026)

## v6.25.4

- Fixed toggle password visibility with Turbo compatibility (25/05/2026)

## v6.25.3.1

- Corrected javascript copyrights (16/05/2026)

## v6.25.3

- Added img-below + img-above css classes (04/05/2026)

## v6.25.2.1

- Replaced single quotes by double quotes (02/04/2026)

## v6.25.2

- Added toggle password (02/04/2026)
- Added password validation (02/04/2026)
- Added javascript translations (02/04/2026)
- Added touUrl config (02/04/2026)

## v6.25.1

- Suppressed W3C css validator errors (01/04/2026)

## v6.25

- Removed h1 from navbar as not recommended (31/03/2026)
- Added Twig Extension Nl2br to avoid use of `<br />` (31/03/2026)
- Removed button element as descendant of a element (31/03/2026)
- Removed width="auto" for Video components (25/03/2026)
- Corrected html in models (31/03/2026)

## v6.24.1

- Modified burger menu (25/03/2026)
- Added if to RichSnippet component (25/03/2026)
- Removed width="auto" for Images components (25/03/2026)
- Added Section component (25/03/2026)

## v6.24

- Added component RichSnippet (24/03/2026)

## v6.23.1

- Corrected errors (16/03/2026)

## v6.23

- Added Menu and MenuItem (16/03/2026)
- Added classLabel for some components (16/03/2026)
- Moved default components value inside the code (16/03/2026)

## v6.22.6.1

- Added line-clamp as a css variable to be able to modify it easily (05/02/2026)
- Added nl2br filter to Readmore component (05/02/2026)

## v6.22.6

- Added component Text:Readmore (05/02/2026)

## v6.22.5

- Modified .slider-rights-reserved to appear at top of the image (03/02/2026)

## v6.22.4

- Added and modified styles for Contact form Honeypot (14/01/2026)

## v6.22.3

- Added striptags for meta description (14/01/2026)
- Corrected Cookie consent data-controller name (14/01/2026)

## v6.22.2

- Removed Security autowire (14/01/2026)

## v6.22.1

- Removed Voter as not used anymore (14/01/2026)

## v6.22

- Made use of primary-light for slider credits (18/12/2025)
- Inversion of credits/reserved rights for Slider (18/12/2025)
- Changed bottom values for Slider credits (18/12/2025)

## v6.21

- Removed use of dashoard and  tools as not really used (03/11/2025)
- Removed display of config as not used (03/11/2025)
- Transferred the display of Pages from PageEdit (03/11/2025)

## v6.20

- Replaced Symfony\Component\Routing\Annotation\Route by Symfony\Component\Routing\Attribute\Route (09/10/2025)

## v6.19.9

- Added_media.scss to emails.scss (09/10/2025)
- Modified .texxt style (09/10/2025)

## v6.19.8

- Added translations (19/09/2025)

## v6.19.7

- Added width/height styles (17/09/2025)
- Added sizes for img (17/09/2025)

## v6.19.6

- Added lang attribute for Card (12/09/2025)

## v6.19.5

- Added raw to button to allw html content (08/09/2025)

## v6.19.4

- Added label possibility on image components (01/09/2025)

## 6.19.3

- Added a locale variable to be able to change it at the main level template (21/08/2025)

## v6.19.2

- Added raw filter to label to allow html (01/08/2025)

## v6.19.1

- Added possibility to have rights reserved display for each slide in Slider component (29/06/2025)
- Added pre-load for slider images (29/06/2025)

## v6.19

- Updated legal notice model (06/06/2025)

## v6.18.7.2

- Modified styles (06/06/2025)

## v6.18.7.1

- Corrected navbar img for screen > 768px (06/06/2025)

## v6.18.7

- Modified styles (06/06/2025)

## v6.18.6

- Corrected.bold (27/05/2025)
- Added .primary .secondary (27/05/2025)

## v6.18.5

- Added easiest way to override images in error pages (25/05/2025)

## v6.18.4

- Codacy corrections (23/05/2025)

## v6.18.3

- Added styles (26/04/2025)
- Added emails.scss (26/04/2025)
- Added user variables/typography for emails (26/04/2025)

## v6.18.2

- Added missing require twig/cssinliner-extra (25/04/2025)

## v6.18.1

- Codacy corrections (25/04/2025)

## v6.18

- Added level for title Card (10/04/2025)
- Added img-white class (10/04/2025)
- Added email templates froms c975LEmailBundle abandonned (25/04/2025)

## v6.17.11

- Added progress bar (09/04/2025)

## v6.17.10

- Added styles (04/04/2025)

## v6.17.9.3

- Added max-width to slider (03/04/2025)

## v6.17.9.2

- Removed slider aspect-ratio (03/04/2025)

## v6.17.9.1

- Corrected xlf file (03/04/2025)

## v6.17.9

- Added translations (03/04/2025)

## v6.17.8.1

- Corrected css error (02/04/2025)

## v6.17.8

- Added .btn-grey (02/04/2025)

## v6.17.7.1

- Corrected background color for .btn-small (31/03/2025)

## v6.17.7

- Added .btn-large (27/03/2025)

## v6.17.6.1

- Codacy corrections (26/03/2025)

## v6.17.6

- Corrected Slider (26/03/2025)

## v6.17.5.1

- Removed background color for btn-small class (22/03/2025)

## v6.17.5

- Added missing translations from fusion of c975L/ServicesBundle (22/03/2025)

## v6.17.4

- Corrected template call of inc_content (09/03/2025)

## v6.17.3

- Removed s from Service (09/03/2025)

## v6.17.2

- Corrected autowire (09/03/2025)

## v6.17.1

- Corrected namespace (09/03/2025)

## v6.17

- Removed use of `c975L/ServicesBundle` and include its service inside this bundle (09/03/2025)
- Removed use of `c975L/IncludeLibraryBundle` (09/03/2025)

## v6.16.6

- Made use of absolute_url for Images Components (22/02/2025)

## v6.16.5

- Modified button secondary colors for better contrast (27/01/2025)

## v6.16.4.1

- Corrected button to avoid leading _ when inline button (26/01/2025)

## v6.16.4

- Corrected button (26/01/2025)

## v6.16.3

- Added css for blockquote (26/01/2025)

## v6.16.2

- Added condition length > 0 for Slider (12/01/2025)

## v6.16.1

- Modified styles for slider (12/01/2025)

## v6.16

- Modified Slider to authorize credits per image (12/01/2025)

## v6.15.2

- Added parameter c975LCommon.url (10/01/2025)

## v6.15.1

- Added style for c975L/ContactFormBundle honeypot (26/11/2024)

## v6.15

- Added an Audio component (27/10/2024)

## v6.14.4

- Added Video:Iframe component (24/10/2024)
- Added attributes loop and muted to Video component (24/10/2024)

## v6.14.3.1

- Corrected example of Video component (24/10/2024)

## v6.14.3

- Modified Video component (22/10/2024)

## v6.14.2

- Version due to conflict (16/10/2024)

## v6.14.1

- Added default value for aria-label in componenet Image:Link (16/10/2024)

## v6.14

- Removed text-center from Card component (15/10/2024)

## v6.13.1

- Added a default value for aria-label in Componenet Image:Link (16/10/2024)

## v6.13

- Added span to Image component to be able to select label (15/10/2024)
- Added Video componenet (15/10/2024)

## v6.12.10

- Corrected components to make them re-usable (15/10/2024)

## v6.12.9

- Corrected slider that was not initialized on first load (10/10/2024)

## v6.12.8

- Added aria-label="{{ label }}" to Image:Link (07/10/2024)

## v6.12.7

- Corrected Button component (30/09/2024)

## v6.12.6

- Suppressed first slash of fileif present (30/09/2024)

## v6.12.5

- Modified requirement for AssetController file (30/09/2024)

## v6.12.4

- Corrections from Codacy (29/09/2024)

## v6.12.3

- Converted Matomo and CookieConsent to components (29/09/2024)

## v6.12.2

- Corrections from Codacy (29/09/2024)

## v6.12.1

- Converted some fragments to Componenets (29/09/2024)
- Added width and height on images as optional (29/09/2024)

## v6.12

- Added {{ importmap('app') }} for asset-mapper (29/09/2024)
- Moved block javascript to head (29/09/2024)
- Converted javascripts to Stimulus controllers (29/09/2024) [BC-Break]
- Added Component Stimulus:Controller (29/09/2024)
- Added confetti animation (29/09/2024)

## v6.11

- Removed lock from button and added icon (26/09/2024) [BC-Break]
- Corrected slider style (26/09/2024)
- Modified Slider to display arrows and dots only for more than one item (26/09/2024)
- Added --button-secondary-color (26/09/2024)
- Added _tables.scss (26/09/2024)

## v6.10.1

- Corrected example of use for components (26/09/2024)

## v6.10

- Removed abbreviation for components (26/09/2024) [BC-Break]
- Added class to Card component (26/09/2024)
- Added animations (26/09/2024)
- Used SASS for animations (26/09/2024)
- Put in place the use of prefers-reduced-motion (26/09/2024)
- Added dataAnimation for Card component (26/09/2024)

## v6.9.6.1

- Forgot the block... (24/09/2024)

## v6.9.6

- Added a {% block preconnect %} in `layout.html.twig` (24/09/2024)

## v6.9.5.2

- Added missing loading="lazy" (24/09/2024)

## v6.9.5.1

- Corrected use example of Card component (24/09/2024)

## v6.9.5

- Added styles (18/09/2024)
- Added possibility of inline buttons (18/09/2024)
- Modified examples of component to indicate optional between [] (18/09/2024)

## v6.9.4

- Suppressed functions-old.js (17/09/2024)
- Corrections from Codacy (17/09/2024)

## v6.9.3

- Re-factorisation of javascript functions (17/09/2024)

## v6.9.2

- Corrections identified by Codacy (16/09/2024)

## v6.9.1

- Added examples of use for Twig components intemplates (15/09/2024)
- Modified some components (15/09/2024)
- Added Slider component (15/09/2024)
- Added Image:Link componenet (16/09/2024)

## v6.9

- Added ->setMaxAge(3600) to controllers (15/09/2024)

## v6.8

- Added AssetController (15/09/2024)
- Added DownloadController (15/09/2024)
- Modified README (15/09/2024)
- Added require `symfony/ux-twig-component": "*"` (15/09/2024)
- Added styles (15/09/2024)
- Added Twig components (15/09/2024)

## v6.7.1

- Added style (13/09/2024)

## v6.7

- Suppressed spaceless filter as it's deprecated (12/09/2024)

## v6.6.13

- Suppressed title attributes that were not accessibility compliant (12/09/2024)

## v6.6.12

- Added style (01/09/2024)

## v6.6.11

- Added aria label for Top/Bottom buttons (21/08/2024)

## v6.6.10

- Added margin for footer elements (21/08/2024)

## v6.6.9

- Added  loading="lazy" (16/08/2024)

## v6.6.8

- Added styles (07/06/2024)

## v6.6.7

- Added styles (01/04/2024)

## v6.6.6

- Updated Command file (31/03/2024)

## v6.6.5.2

- Added class box-shadow (12/03/2024)

## v6.6.5.1

- Changed class img-rounded (11/03/2024)

## v6.6.5

- Added classes (09/03/2024)

## v6.6.4

- Added card styles (19/02/2024)

## v6.6.3

- Changed lead css (19/02/2024)

## v6.6.2

- Re-ordered css (19/02/2024)

## v6.6.1

- Codacy corrections (18/02/2024)

## v6.6

- Added card styles (18/02/2024)
- Moved css to mobile first (18/02/2024)
- Moved css to sass (18/02/2024)

## v6.5.3

- Corrected backTop and pullDown butons (16/02/2024)

## v6.5.2

- Removed use of errorImages array (15/02/2024)

## v6.5.1

- Added missing svg (15/02/2024)

## v6.5

- Changed error images and templates (15/02/2024)

## v6.4.4

- Added img/container styles (13/02/2024)

## v6.4.3

- Added images sizes in frgaments (12/02/2024)
- Added error images by default (12/02/2024)
- Added cookieconsent message by default (12/02/2024)

## v6.4.2

- Codacy corrections (11/02/2024)

## v6.4.1

- Added styles for forms (11/02/2024)
- Removed flash messages dismiss (11/02/2024)

## v6.4

- Removed use of jQuery (10/02/2024)

## v6.3.3

- Changed flash messages (30/01/2024)

## v6.3.2

- Changed input focus color to be less "agressive" (29/01/2024)

## v6.3.1

- Removed movement (due to border) on input focus and changed its color (29/01/2024)

## v6.3

- Added some animations (26/01/2024)

## v6.2.1

- Suppressed little things (25/01/2024)

## v6.2

- Suppressed trailing slashes (25/01/2024)

## v6.1.1

- Added possibility to have only site as page title in case title is set to '' (25/01/2024)

## v6.1

- Supressed load of libraries by default (24/01/2024)

## v6.0.1

- Cosemtic changes (22/01/2024)

## v6.0

- Changed to new recomended bundle SF 7 structure (16/01/2024)

Upgrading from v5.x? **Check UPGRADE.md**

## v5.0.1

- Changed to AbstractBundle (04/12/2023)

## v5.0

- Changed routes to attribute (04/12/2023)

Upgrading from v4.x? **Check UPGRADE.md**

## v4.0.2

- Added TreeBuilder return type (29/05/2023)

## v4.0.1

- Version not tagged (29/05/2023)

## v4.0

- Changed compatibility to PHP 8(25/07/2022)

Upgrading from v3.x? **Check UPGRADE.md**

## v3.2

- Added return type for Voter (24/07/2022)
- Changed composer versions constraints (24/07/2022)

## v3.1

- Added semantic balises (03/06/2022)

## v3.0.5

- Added meta data (15/04/2022)

## v3.0.4

- Modified fragments (02/03/2022)

## v3.0.3

- Added fragment hostedBy (02/03/2022)

## v3.0.2

- Corrected Command return for SF 4 (14/10/2021)

## v3.0.1

- Added return for console Command (08/10/2021)

## v3.0

- Changed `localizeddate` to `format_datetime` (20/09/2021)

Upgrading from v2.x? **Check UPGRADE.md**

## v2.x

## v2.5

- Removed versions constraints in composer (03/09/2021)

## v2.4.2

- Updated Matomo script (22/07/2020)

## v2.4.1

- Cosmetic changes due to Codacy review (05/03/2020)

## v2.4

- Added A4 print sizes (sorry for letter format users) (19/02/2020)

## v2.3

- Removed use of symplify/easy-coding-standard as abandonned (19/02/2020)

## v2.2.4

- Suppressed transform on form field hover as quite annoying (19/02/2020)

## v2.2.3

- Removed composer.lock from Git (19/02/2020)

## v2.2.2.1

- Added attributs title (19/01/2020)

## v2.2.2

- Resized images to decrease downloaded size (28/11/2019)

## v2.2.1

- Added animations for inputs (18/11/2019)

## v2.2

- Made use of apply spaceless (05/08/2019)

## v2.1.1.1

- Forgotten to save layout.html.twig ;-) (03/06/2019)

## v2.1.1

- Removed forgotten call for bootstrap js (03/06/2019)

## v2.1

- Suppressed inclusion of bootstrap 3 by default in `layout.html.twig` (03/06/2019)

## v2.0.4.1

- Changed Github's author reference url (08/04/2019)

## v2.0.4

- Corrected README.md (19/03/2019)
- Made use of Twig filter spaceless instead of spaceless tag (22/03/2019)

## v2.0.3

- Removed deprecations for @Method (13/02/2019)
- Implemented AstractController instead of Controller (13/02/2019)
- Modified Dependencyinjection rootNode to be not empty (13/02/2019)

## v2.0.2

- Modified required versions in `composer.json` (25/12/2018)

## v2.0.1

- Corrected `UPGRADE.md` for `php bin/console config:create` (03/12/2018)
- Added rector to composer dev part (23/12/2018)
- Modified required versions in composer (23/12/2018)

## v2.0

- Created branch 1.x (02/09/2018)
- Updated composer.json (01/09/2018)
- Removed common data from layout that will be set via c975L/ConfigBundle (02/09/2018)
- Updated `README.md` (02/09/2018)
- Added `bundle.yaml` (02/09/2018)
- Made use of c975L/ConfigBundle (02/09/2018)
- Added `UPGRADE.md` (02/09/2018)
- Added Controller + Voter for Routes `site_config` + `dashboard_config` (02/09/2018)
- Cleaned Configuration class (02/09/2018)

Upgrading from v1.x? **Check UPGRADE.md**

## v1.x

## v1.6.7.3

- Added meta "og:site_name" (19/08/2018)
- Added link to BuyMeCoffee (22/08/2018)
- Added link to apidoc (22/08/2018)
- Added documentation (22/08/2018)

## v1.6.7.2

- Removed chrome value for "X-UA-Compatible" (03/07/2018)
- Added href value for alternate language when only one (03/07/2018)
- Suppressed 'type="text/javascript"' as unneeded (03/07/2018)

## v1.6.7.1

- Removed viewport values that prevent users from resizing documents (10/06/2018)

## v1.6.7

- Removed old IE versions warnings (27/05/2018)
- Corrected meta copyright (27/05/2018)
- Re-ordered css form largest to smallest screen size and removed `!important` (06/06/2018)
- Added language declaration in openinng html (10/06/2018)
- Corrected base balise (10/06/2018)

## v1.6.6

- Updated privacy-policy linked to GDPR (25/05/2018)

## v1.6.5.5

- Removed required in composer.json (22/05/2018)

## v1.6.5.4

- Corrected some styles (15/05/2018)
- Added styles for "toolbar" (15/05/2018)

## v1.6.5.3

- Corrrected input outline (13/05/2018)

## v1.6.5.2

- Corrected `services.yml` (13/05/2018)

## v1.6.5.1

- Corrected missing file for auto-discovery of services (12/05/2018)

## v1.6.5

- Added "line" style in place of "box" style for input fields (12/05/2018)

## v1.6.4.1

- Removed in `README.md` blocks to disable for error pages as if they are removed we lose some functionalities (04/05/2018)

## v1.6.4

- Set on one line matomo code (28/04/2018)
- Added condition for ogImage != null for display (02/05/2018)

## v1.6.3

- Corrected text for err410 (14/04/2018)
- Suppressed contact link in error templates as c975L/ContactFormBundle may not be installed (14/04/2018)

## v1.6.2

- Added javascript function `nl2br()` to remove carriage returns (04/04/2018)
- Added ogImage variable to separate from logo (05/04/2018)]

## v1.6.1

- Corrected copyright date display to set only one year if firstOnlineDate == current year (03/04/2018)

## v1.6

- Changed the format of `languagesAlt` to be re-used for `navbarLanguagesDropdownMenu.html.twig` [BC-Break] (23/03/2018)
- Added fragment `navbarLanguagesDropdownMenu.html.twig` (23/03/2018)

## v1.5.4.1

- Added condition `display == pdf` for block `logoPrintOnly` in `layout.html.twig` (21/03/2018)
- Added removing of displaying url in print format in `styles.css` (22/03/2018)

## v1.5.4

- Added condition `display == html` to load jQuery in `layout.html.twig` (21/03/2018)

## v1.5.3.1

- Suppressed second call of jQuery (19/03/2018)

## v1.5.3

- Corrected block `acceptation` in Terms of use (18/03/2018)
- Added empty block `payingServices` to Terms of use to allow override (18/03/2018)
- Added empty block `services` to Terms of sales to allow override (18/03/2018)
- Added full layout example to `README.md` (18/03/2018)

## v1.5.2

- Added `hreflang` meta for multiples languages (15/03/2018)
- Added full example of layout in `README.md` (15/03/2018)
- Added css styles (15/03/2018)
- Added DependencyInjection to discover services (15/03/2018)

## v1.5.1

- Moved jQuery call into its proper block at the top of body, in order that it's loaded before any other jQuery function call (13/03/2018)

## v1.5

- Added `models:twig2md` Command to convert templates to Markdown to make their reading easier on Github (13/03/2018)
- Added Markdown format for pre-defined models (13/03/2018)

## v1.4.3

- Changed scroll value for pullDown (12/03/2018)

## v1.4.2

- Corrected error410 page (12/03/2018)

## v1.4.1

- Re-added the possibility to call default language at country level, as it's useful for multilingual sites (12/03/2018)

## v1.4

- Suppressed "div.container" in error pages (12/03/2018)
- Added country level folder for models (12/03/2018)

## v1.3.1

- Added color named styles (09/03/2018)
- Added default value for copyright (09/03/2018)
- Added model for Privacy policy (09/03/2018)
- Added a test to display the more accurate latest update between the models files and the date provided by the site (09/03/2018)
- Corrected pullDown javascript function (09/03/2018)

## v1.3

- Added print styles for bootsrapt alerts (08/03/2018)
- Changed size for print logo (08/03/2018)
- Updated `README.md` (08/03/2018)
- Corrected translations for error pages (08/03/2018)
- Added models for Terms of use, Terms of sales, etc. (08/03/2018)

## v1.2.2

- Corrected indentation in `layout.html.twig` (07/03/2018)
- Changed `README.md` to use `inc_content()` (07/03/2018)

## v1.2.1

- Corrected `layout.html.twig` for `if display` to check if it's not pdf instead of checking 'html' as display can take other values (07/03/2018)

## v1.2

- Moved pullDown bookmark after footer (05/03/2018)
- Added block `navigationBottom` (06/03/2018)
- Added block `container` (06/03/2018)
- Added conditions to test if display is for html or pdf (Used by c975L/PageEdit) (06/03/2018)
- Added meta `hreflang` (06/03/2018)
- Added css styles (06/03/2018)

## v1.1

- Added core system files (04/03/2018)

## v1.0

- Creation of bundle (04/03/2018)

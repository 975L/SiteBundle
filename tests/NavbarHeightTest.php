<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Tests;

use PHPUnit\Framework\TestCase;

// The navbar's own height and the room it keeps around its line, locked in the compiled stylesheets
class NavbarHeightTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function stylesheetProvider(): array
    {
        return [
            'styles.css' => ['styles.css'],
            'styles.min.css' => ['styles.min.css'],
        ];
    }

    // A blanket height on the "nav" element reached the menu navbar too and held it at 74px, its logo and burger pinned against the top edge whatever room the header asked for
    #[\PHPUnit\Framework\Attributes\DataProvider('stylesheetProvider')]
    public function testTheFallbackNavbarStylesItselfOnItsOwnClass(string $file): void
    {
        $css = $this->stylesheet($file);

        $this->assertStringContainsString(
            '.nav-simple{text-align:center;padding:var(--navbar-padding-y) 15px}',
            $css,
            sprintf('"%s" no longer styles the fallback navbar (see Navbar.html.twig), or drops the room it keeps around its logo.', $file)
        );
        $this->assertDoesNotMatchRegularExpression(
            '/(^|[},])nav\{/',
            $css,
            sprintf('"%s" styles the bare "nav" element again, which the menu navbar is one of.', $file)
        );
    }

    // Same value above and below, so the line reads centered rather than stuck to the top edge
    #[\PHPUnit\Framework\Attributes\DataProvider('stylesheetProvider')]
    public function testTheHeaderKeepsTheSameRoomAboveAndBelowItsLine(string $file): void
    {
        $this->assertMatchesRegularExpression(
            '/\.menu-header\{[^}]*min-height:var\(--navbar-height\)[^}]*padding:var\(--navbar-padding-y\) 15px/',
            $this->stylesheet($file),
            sprintf('"%s" no longer holds the navbar to its own height, or drops the room around its line.', $file)
        );
    }

    // The burger is a flex item of the header: as a fixed one it resolved its top from the static position the flex line gave it, which sat above the viewport
    #[\PHPUnit\Framework\Attributes\DataProvider('stylesheetProvider')]
    public function testTheBurgerStaysInTheHeaderFlow(string $file): void
    {
        $this->assertMatchesRegularExpression(
            '/\.menu-toggle\{(?![^}]*position:fixed)[^}]*height:var\(--navbar-content-height\)/',
            $this->stylesheet($file),
            sprintf('"%s" takes the burger out of the header flow, or lets it outgrow the bar.', $file)
        );
    }

    // Hangs off the navbar rather than off a hardcoded viewport offset, so it follows the bar's real height and stays attached to it once the page is scrolled
    #[\PHPUnit\Framework\Attributes\DataProvider('stylesheetProvider')]
    public function testTheMobileDropdownHangsOffTheNavbar(string $file): void
    {
        $this->assertMatchesRegularExpression(
            '/\.menu \.menu-items\{[^}]*position:absolute;top:100%/',
            $this->stylesheet($file),
            sprintf('"%s" detaches the mobile dropdown from the navbar it drops from.', $file)
        );
    }

    // A fixed navbar gives back exactly what it took out of the flow, not an approximation of it
    #[\PHPUnit\Framework\Attributes\DataProvider('stylesheetProvider')]
    public function testAFixedNavbarGivesItsHeightBackToThePage(string $file): void
    {
        $this->assertStringContainsString(
            'body.navbar-fixed{padding-top:var(--navbar-height)}',
            $this->stylesheet($file),
            sprintf('"%s" compensates a fixed navbar with something else than its height.', $file)
        );
    }

    // The bar has to stay on its floor once fixed, since that floor is what body.navbar-fixed gives back to the page
    #[\PHPUnit\Framework\Attributes\DataProvider('stylesheetProvider')]
    public function testAFixedNavbarDropsTheTagline(string $file): void
    {
        $this->assertStringContainsString(
            '.menu-fixed .menu-site-tagline{display:none}',
            $this->stylesheet($file),
            sprintf('"%s" lets the tagline grow a fixed navbar past the height it gives back to the page.', $file)
        );
    }

    // "static" is not a containing block, so the dropdown hanging off the bar would resolve its top on the initial one instead
    public function testAStaticNavbarIsWrittenOutAsRelative(): void
    {
        $path = dirname(__DIR__) . '/templates/components/General/Navbar.html.twig';
        $this->assertFileExists($path);

        $this->assertStringContainsString(
            "{% set navbarPosition = navbarPosition == 'static' ? 'relative' : navbarPosition %}",
            (string) file_get_contents($path),
            'Navbar.html.twig lets "static" reach --navbar-position, which detaches the mobile dropdown from the bar.'
        );
    }

    // A style="" attribute is dropped by a nonced style-src, which left the admin's own choice unapplied on any site carrying that CSP
    public function testThePositionIsCarriedByAClassAndNotByAnInlineStyle(): void
    {
        $path = dirname(__DIR__) . '/templates/components/General/Navbar.html.twig';
        $this->assertFileExists($path);

        $template = (string) file_get_contents($path);

        $this->assertStringContainsString(
            "{{ navbarPosition ? ' menu-position-' ~ navbarPosition : '' }}",
            $template,
            'Navbar.html.twig no longer carries site-navbar-position as a class on the bar.'
        );
        $this->assertStringNotContainsString(
            'style="--navbar-position',
            $template,
            'Navbar.html.twig writes --navbar-position inline again, which a nonced style-src drops.'
        );
    }

    // "static" never reaches here, the template rewriting it to "relative"; doubled with .menu so the admin's choice keeps beating a site stylesheet setting the token on .menu itself
    #[\PHPUnit\Framework\Attributes\DataProvider('stylesheetProvider')]
    public function testEveryPositionTheConfigOffersHasItsOwnRule(string $file): void
    {
        $css = $this->stylesheet($file);

        foreach (['relative', 'sticky', 'fixed', 'absolute'] as $position) {
            $this->assertMatchesRegularExpression(
                sprintf('/\.menu\.menu-position-%s\{--navbar-position: ?%s\}/', $position, $position),
                $css,
                sprintf('"%s" no longer holds the navbar to the "%s" position the config offers.', $file, $position)
            );
        }
    }

    // A position lifting the bar out of the flow makes it overlap the page, and "auto" leaves the mobile dropdown trapped in the stacking context sticky opens whatever its z-index
    #[\PHPUnit\Framework\Attributes\DataProvider('stylesheetProvider')]
    public function testAPositionTakingTheBarOutOfTheFlowPaintsItAboveThePage(string $file): void
    {
        $this->assertMatchesRegularExpression(
            '/\.menu\.menu-position-sticky,\s*\.menu\.menu-position-absolute\{--navbar-z-index: ?1000\}/',
            $this->stylesheet($file),
            sprintf('"%s" lets a sticky or absolute navbar be painted under the page it overlaps.', $file)
        );
    }

    // A sticky box travels inside its own containing block, and the bar's is the <header> layout.html.twig wraps it in - a box measuring exactly the bar, so it scrolled away with the page
    #[\PHPUnit\Framework\Attributes\DataProvider('stylesheetProvider')]
    public function testAStickyNavbarSticksThroughTheHeaderWrappingIt(string $file): void
    {
        $this->assertMatchesRegularExpression(
            '/header:has\(>\s*\.menu\.menu-position-sticky:only-child\)\{position:sticky;top:0;z-index:1000\}/',
            $this->stylesheet($file),
            sprintf('"%s" leaves a sticky navbar stuck inside a header it can never travel in.', $file)
        );
    }

    // A sticky bar would eat a third of a phone held in landscape, so it scrolls away with the page below 500px of height and only sticks above
    #[\PHPUnit\Framework\Attributes\DataProvider('stylesheetProvider')]
    public function testAStickyNavbarScrollsAwayOnAShortScreen(string $file): void
    {
        $css = $this->stylesheet($file);

        $this->assertMatchesRegularExpression(
            '/\.menu\.menu-position-sticky\{--navbar-position:relative\}/',
            $css,
            sprintf('"%s" sticks the navbar on a screen too short to spare it.', $file)
        );
        $this->assertMatchesRegularExpression(
            '/@media ?\(min-height:500px\)\{\.menu\.menu-position-sticky\{--navbar-position:sticky\}header:has\(>\s*\.menu\.menu-position-sticky:only-child\)\{position:sticky;top:0;z-index:1000\}\}/',
            $css,
            sprintf('"%s" no longer sticks the navbar on a screen tall enough for it.', $file)
        );
    }

    // The rule above only holds if the bundle's own header holds the bar alone, ":only-child" being what keeps an app's fuller header out of it
    public function testTheLayoutWrapsTheNavbarAloneInItsHeader(): void
    {
        $path = dirname(__DIR__) . '/templates/layout.html.twig';
        $this->assertFileExists($path);

        $this->assertMatchesRegularExpression(
            '/<header>\s*(\{#[^#]*#\}\s*)*\{% block navigation %\}/',
            (string) file_get_contents($path),
            'layout.html.twig puts something else beside the navbar in its <header>, which the sticky rule targets as an only child.'
        );
    }

    // site-navbar-show-name used to be read on the menu branch only, so a site with no navbar blocks kept its name hidden whatever the config said
    public function testTheFallbackNavbarShowsTheSiteNameToo(): void
    {
        $path = dirname(__DIR__) . '/templates/components/General/Navbar.html.twig';
        $this->assertFileExists($path);

        $template = (string) file_get_contents($path);
        $fallback = substr($template, (int) strpos($template, '{% else %}'));

        $this->assertStringContainsString(
            '{% if showBrandName %}',
            $fallback,
            'Navbar.html.twig drops site-navbar-show-name on the fallback navbar, where there is no menu brand to carry the name.'
        );

        // Both branches read it, so it has to be set above the one that only runs on the menu navbar
        $this->assertStringContainsString(
            '{% set showBrandName = showSiteName and siteName is not null %}',
            substr($template, 0, (int) strpos($template, '{% if menu_blocks(location) is not empty %}')),
            'Navbar.html.twig sets showBrandName inside a branch, leaving it undefined on the other one.'
        );
    }

    // Without it the name falls back to the --primary the fallback navbar hands its links, which the dark theme does not lighten
    #[\PHPUnit\Framework\Attributes\DataProvider('stylesheetProvider')]
    public function testTheFallbackSiteNameKeepsTheSiteNameToken(string $file): void
    {
        $this->assertMatchesRegularExpression(
            '/\.nav-simple-name\{[^}]*color:var\(--navbar-site-name-color\)\}/',
            $this->stylesheet($file),
            sprintf('"%s" no longer colors the fallback navbar\'s site name with its own token.', $file)
        );
    }

    // The title font is on the link wrapping it, but _typography.scss sets the body one on "*", which lands on the <span> itself and beats what it inherits
    #[\PHPUnit\Framework\Attributes\DataProvider('stylesheetProvider')]
    public function testTheFallbackSiteNameIsSetInTheTitleFont(string $file): void
    {
        $this->assertMatchesRegularExpression(
            '/\.nav-simple-name\{[^}]*font-family:var\(--font-family-title\)/',
            $this->stylesheet($file),
            sprintf('"%s" lets the fallback navbar\'s site name fall back to the body font.', $file)
        );
    }

    // Room under the name as well as over it, so it does not sit against whatever the page opens with
    #[\PHPUnit\Framework\Attributes\DataProvider('stylesheetProvider')]
    public function testTheFallbackSiteNameKeepsRoomUnderIt(string $file): void
    {
        $this->assertMatchesRegularExpression(
            '/\.nav-simple-name\{[^}]*margin:0?\.5rem 0[;}]/',
            $this->stylesheet($file),
            sprintf('"%s" leaves the fallback navbar\'s site name against the page\'s first block.', $file)
        );
    }

    // The scaffolded site.css restates every chrome token at its default value, these three included
    public function testScaffoldedThemeRestatesTheTokens(): void
    {
        $path = dirname(__DIR__) . '/scaffold/assets/styles/themes/site.css';
        $this->assertFileExists($path);

        $theme = (string) file_get_contents($path);
        $tokens = [
            '--navbar-padding-y: 8px;',
            '--navbar-content-height: 44px;',
            '--navbar-height: calc(var(--navbar-content-height) + 2 * var(--navbar-padding-y));',
        ];

        foreach ($tokens as $token) {
            $this->assertStringContainsString($token, $theme, sprintf('The scaffolded theme does not restate "%s".', $token));
        }
    }

    // Strips comments, collapses whitespace and drops the last declaration's semicolon, so the same assertions hold on the minified sheet
    private function stylesheet(string $file): string
    {
        $path = dirname(__DIR__) . '/public/css/' . $file;
        $this->assertFileExists($path, sprintf('"%s" is missing, the sass has not been compiled.', $file));

        $css = (string) preg_replace('#/\*.*?\*/#s', '', (string) file_get_contents($path));
        $css = (string) preg_replace('/\s*([{};:,])\s*/', '$1', $css);

        return str_replace(';}', '}', $css);
    }
}

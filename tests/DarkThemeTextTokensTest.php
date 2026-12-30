<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// --primary reads at 1.43:1 on #121212, so ink is lightened in both dark branches, surfaces unchanged
class DarkThemeTextTokensTest extends TestCase
{
    // Every token painting text off the brand goes through --primary-ink (UiBundle's sass/_tokens.scss), so this file lightens that one and they all follow
    private const array TOKENS = ['--link-color', '--title-color', '--navbar-active-color', '--navbar-site-name-color'];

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

    // The [data-theme="dark"] and prefers-color-scheme branches, the two places each token is counted
    #[DataProvider('stylesheetProvider')]
    public function testBothDarkBranchesAreCompiled(string $file): void
    {
        $css = $this->stylesheet($file);

        $this->assertMatchesRegularExpression('/(?<!:root)\[data-theme=["\']?dark["\']?\]\s*\{/', $css, sprintf('"%s" no longer carries the fixed-dark branch.', $file));
        $this->assertStringContainsString('prefers-color-scheme: dark', $css, sprintf('"%s" no longer carries the OS-preference branch.', $file));
    }

    #[DataProvider('stylesheetProvider')]
    public function testEveryTokenPaintingTextIsLightenedInBothBranches(string $file): void
    {
        $css = $this->stylesheet($file);

        $matches = preg_match_all('/--primary-ink:\s*color-mix\(in srgb,\s*var\(--primary\)\s*\d+%,\s*#fff\)/', $css);

        $this->assertSame(
            2,
            $matches,
            sprintf('"%s" lightens --primary-ink in %d dark branch(es) instead of 2, so every ink reading it paints at --primary\'s 1.43:1 on the dark page.', $file, $matches)
        );

        foreach (self::TOKENS as $token) {
            $this->assertMatchesRegularExpression(
                sprintf('/%s:\s*var\(--primary-ink\)/', preg_quote($token, '/')),
                $css,
                sprintf('"%s" declares %s off --primary rather than --primary-ink, so the dark page never lightens it.', $file, $token)
            );
        }
    }

    // Ink on --primary surfaces uses --button-color, never var(--white), which dark mode swaps with --black
    #[DataProvider('stylesheetProvider')]
    public function testInkOnAColoredBandIsTheDerivedButtonInk(string $file): void
    {
        $css = (string) preg_replace('/\s+/', '', $this->stylesheet($file));

        $this->assertStringContainsString('--footer-text:var(--button-color)', $css, sprintf('"%s" has the footer band read another ink than the one derived from --primary.', $file));
        $this->assertMatchesRegularExpression('/\.menu-label\{[^}]*color:var\(--button-color\)/', $css, sprintf('"%s" has the mobile dropdown\'s labels read another ink than the one derived from --primary.', $file));
    }

    // The language pill is not on a colored band: it reads the navbar's own ink, which .menu-tools takes from the token both dark branches restate
    #[DataProvider('stylesheetProvider')]
    public function testTheLanguagePillReadsTheNavbarInk(string $file): void
    {
        $css = (string) preg_replace('/\s+/', '', $this->stylesheet($file));

        $this->assertMatchesRegularExpression('/\.menu-tools\{[^}]*color:var\(--navbar-text\)/', $css, sprintf('"%s" has the tools beside the burger read another ink than --navbar-text.', $file));
        $this->assertMatchesRegularExpression('/\.menu\.menu-languages-dropdown\.menu-label\{color:inherit/', $css, sprintf('"%s" paints the language pill\'s code instead of letting it inherit the tools\' ink.', $file));
    }

    // Tokens mixed from --text and --background are declared once, restating would freeze them grey
    #[DataProvider('stylesheetProvider')]
    public function testAMixedTokenIsDeclaredOnceAndNeverRestatedInTheDarkBranches(string $file): void
    {
        $css = $this->stylesheet($file);
        $declarations = preg_match_all('/--label-color:/', $css);

        $this->assertSame(
            1,
            $declarations,
            sprintf('"%s" declares --label-color %d times: restated in a dark branch, the mix stops following the palette a scope repaints.', $file, $declarations)
        );

        $this->assertMatchesRegularExpression(
            '/--label-color:\s*color-mix\(in srgb,\s*var\(--text\)\s*\d+%,\s*var\(--background\)\)/',
            $css,
            sprintf('"%s" states --label-color rather than mixing it out of --text and --background, so it follows neither the palette nor dark mode.', $file)
        );
    }

    private function stylesheet(string $file): string
    {
        $path = \dirname(__DIR__) . '/public/css/' . $file;
        $this->assertFileExists($path, sprintf('"%s" is missing, recompile sass/styles.scss.', $file));

        return (string) file_get_contents($path);
    }
}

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

// --icon-filter dark value is given here, else black icons on the #121212 page stay black
class DarkIconFilterTest extends TestCase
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

    // Both dark branches, a site fixed to dark by its admin and one following the visitor's OS being the same page to read (see DarkThemeTextTokensTest)
    #[DataProvider('stylesheetProvider')]
    public function testTheIconFilterIsFilledInBothDarkBranches(string $file): void
    {
        $matches = substr_count($this->stylesheet($file), '--icon-filter:brightness(0) invert(1)');

        $this->assertSame(2, $matches, sprintf('"%s" whitens the page\'s icons in %d dark branch(es) instead of 2.', $file, $matches));
    }

    // Flattened before being inverted, so a two-tone file turns into one white silhouette rather than its own negative
    #[DataProvider('stylesheetProvider')]
    public function testTheFilterIsNotABareInversion(string $file): void
    {
        $this->assertStringNotContainsString(
            '--icon-filter:invert(1)',
            $this->stylesheet($file),
            sprintf('"%s" inverts the page\'s icons without flattening them first, turning a colored one into its negative.', $file)
        );
    }

    // Strips comments and collapses whitespace, so the same assertions hold on the minified sheet
    private function stylesheet(string $file): string
    {
        $path = dirname(__DIR__) . '/public/css/' . $file;
        $this->assertFileExists($path, sprintf('"%s" is missing, the sass has not been compiled.', $file));

        $css = (string) preg_replace('#/\*.*?\*/#s', '', (string) file_get_contents($path));

        return (string) preg_replace('/\s*([{};:,])\s*/', '$1', $css);
    }
}

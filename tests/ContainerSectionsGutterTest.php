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

// A template's sections stand in .container where a composed page's do not: its gutter would add to the one they carry
class ContainerSectionsGutterTest extends TestCase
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

    // The ":not()" half keeps the gutter of whatever stands beside the sections, a gallery's breadcrumb and thumbnails having no other
    #[DataProvider('stylesheetProvider')]
    public function testTheContainerAddsNothingAroundSections(string $file): void
    {
        $css = (string) preg_replace('/\s+/', '', (string) file_get_contents(dirname(__DIR__) . '/public/css/' . $file));

        $this->assertMatchesRegularExpression('/\.container:has\(>\.blocks,>\.block-section\):not\(:has\(>:not\(\.blocks,\.block-section,script\)\)\)\{margin-bottom:0;padding:0;?\}/', $css);
    }
}

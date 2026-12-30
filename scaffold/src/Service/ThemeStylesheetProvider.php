<?php

namespace App\Service;

use c975L\UiBundle\Contract\BundleStylesheetProviderInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

// Registers assets/styles/themes/*.css then assets/styles/*.css after the bundles' sheets; never import them from assets/app.js, as the CSP blocks it
class ThemeStylesheetProvider implements BundleStylesheetProviderInterface
{
    private const string THEMES_DIR = 'assets/styles/themes';

    private const string STYLES_DIR = 'assets/styles';

    // The site's own overrides, kept last of all whatever the alphabet says: it is where the design has the final word over every theme file above it
    private const string LAST_STYLESHEET = 'app.css';

    public function __construct(
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
    ) {
    }

    public function getStylesheets(): array
    {
        return [
            ...$this->collect(self::THEMES_DIR),
            ...$this->collect(self::STYLES_DIR),
        ];
    }

    // The stylesheets a directory holds, as paths relative to the project root, in the order the cascade must read them
    /** @return string[] */
    private function collect(string $directory): array
    {
        // Sorted so the concatenated stylesheet is byte-identical from one build to the next, whatever order the filesystem hands the entries back in
        $files = array_map(basename(...), glob($this->projectDir . '/' . $directory . '/*.css') ?: []);
        sort($files);

        // Only ever moves app.css, and only when it is not already where sorting put it - a site's partials are conventionally underscore-prefixed, which sorts them ahead of it anyway
        $last = array_search(self::LAST_STYLESHEET, $files, true);
        if (false !== $last) {
            $files[] = array_splice($files, $last, 1)[0];
        }

        return array_map(fn (string $file): string => $directory . '/' . $file, $files);
    }
}

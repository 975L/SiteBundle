<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Service;

use c975L\UiBundle\Contract\BundleStylesheetManagementProviderInterface;
use c975L\UiBundle\Contract\BundleStylesheetProviderInterface;

class StylesheetProvider implements BundleStylesheetProviderInterface, BundleStylesheetManagementProviderInterface
{
    public function getStylesheets(): array
    {
        return [
            'bundles/c975lsite/css/styles.min.css',
        ];
        // Theme variables come from UiBundle's provider (loaded last so admin values win); site theme files come from the app's own provider
    }

    // Block kind silhouettes for the back-office picker, also usable on a public showcase through its stylesheet provider
    public function getManagementStylesheets(): array
    {
        return [
            'bundles/c975lsite/css/block-thumbs.min.css',
        ];
    }
}

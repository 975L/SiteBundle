/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

import { startStimulusApp } from '@symfony/stimulus-bundle';
import SitemapFieldsController from './js/sitemap-fields.js';
import PublicationSwitchController from './js/publication-switch.js';
import TutorialController from './js/tutorial.js';

// Back-office controllers in their own module script joining the shared Stimulus app; UiBundle registers the others
globalThis.c975lStimulusApp ??= startStimulusApp();
const app = globalThis.c975lStimulusApp;
app.register('sitemap-fields', SitemapFieldsController);
app.register('publication-switch', PublicationSwitchController);
// The films only the back office shows open in the very dialog of the public tutorials page
app.register('tutorial', TutorialController);

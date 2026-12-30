/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

import { startStimulusApp } from '@symfony/stimulus-bundle';
import BasicController from './js/basic.js';
import EditShortcutController from './js/edit-shortcut.js';
import LanguagesController from './js/languages.js';
import MenuActiveController from './js/menu-active.js';
import MenuCollapseController from './js/menu-collapse.js';
import MenuDropdownController from './js/menu-dropdown.js';
import TutorialController from './js/tutorial.js';

// Loaded as its own <script type="module"> tag (see importmap.php), joining the one Stimulus application of the page shared with the other bundles - see UiBundle's controllers.js
globalThis.c975lStimulusApp ??= startStimulusApp();
const app = globalThis.c975lStimulusApp;
app.register('basic', BasicController);
app.register('edit-shortcut', EditShortcutController);
app.register('languages', LanguagesController);
app.register('menu-active', MenuActiveController);
app.register('menu-collapse', MenuCollapseController);
app.register('menu-dropdown', MenuDropdownController);
app.register('tutorial', TutorialController);

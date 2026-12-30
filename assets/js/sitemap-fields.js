/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
import { Controller } from '@hotwired/stimulus';

// Mirrors server rules on sitemap fields on the row, using readonly and blocking since disabled would wipe values
export default class extends Controller {
    static SUFFIXES = ['_changeFrequency', '_priority'];

    connect() {
        this.checkbox = this.element.querySelector('input[type="checkbox"]');
        this.form = this.element.closest('form');
        if (!this.checkbox || !this.form) {
            return;
        }

        this.publishedCheckbox = this.form.querySelector('[id$="_isPublished"]');
        this.membersOnlyCheckbox = this.form.querySelector('[id$="_isMembersOnly"]');

        this.toggle();

        // Listened for on the form, not on this row: the "isPublished" and "isMembersOnly" switches sit in a row of its own, whose "change" never bubbles through this one
        this.form.addEventListener('change', this.toggle);
    }

    disconnect() {
        this.form?.removeEventListener('change', this.toggle);
    }

    // Arrow function so it can be used as-is for both add/removeEventListener
    toggle = () => {
        // Setting "checked" from script fires no "change" event, so this can't re-enter
        const unpublished = null !== this.publishedCheckbox && !this.publishedCheckbox.checked;
        if (unpublished) {
            this.checkbox.checked = false;
        }
        // Locked but left as is: the server never touches isIndexable for a page kept for members
        const membersOnly = null !== this.membersOnlyCheckbox && this.membersOnlyCheckbox.checked;
        this.lock(this.checkbox, unpublished || membersOnly);

        const locked = unpublished || membersOnly || !this.checkbox.checked;
        this.constructor.SUFFIXES.forEach((suffix) => {
            const field = this.form.querySelector(`[id$="${suffix}"]`);
            if (!field) {
                return;
            }

            field.readOnly = locked;
            this.lock(field, locked);
        });
    };

    // Blocks and dims a field without disabling it
    lock(field, locked) {
        field.setAttribute('aria-disabled', locked ? 'true' : 'false');

        // Kept out of reach of the keyboard too
        field.tabIndex = locked ? -1 : 0;

        // Dims the whole row with .ui-field-locked, a class since the CSP nonce voids JS styles and readonly fails on <select>
        const group = field.closest('.form-group') ?? field;
        group.classList.toggle('ui-field-locked', locked);
    }
}

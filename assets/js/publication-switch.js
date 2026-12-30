/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
import { Controller } from '@hotwired/stimulus';

// Mirrors server unreferencing on index "isIndexable" switch, disabled while unpublished or members only
export default class extends Controller {
    connect() {
        this.published = this.element.querySelector('input[type="checkbox"]');
        const row = this.element.closest('tr');
        this.indexable = row?.querySelector('[data-column="isIndexable"] input[type="checkbox"]');

        // Absent from the trash, where its column is hidden
        this.membersOnly = row?.querySelector('[data-column="isMembersOnly"] input[type="checkbox"]') ?? null;
        if (!this.published || !this.indexable) {
            return;
        }

        // Also on connect, not just on change: a page unpublished before this rule existed still holds isIndexable = true until its next save, and the list would show it as referenced when it no longer is
        this.sync();

        this.published.addEventListener('change', this.sync);
        this.membersOnly?.addEventListener('change', this.sync);
    }

    disconnect() {
        this.published?.removeEventListener('change', this.sync);
        this.membersOnly?.removeEventListener('change', this.sync);
    }

    // Arrow function for add/removeEventListener; mirrors state optimistically like EasyAdmin's toggle
    sync = () => {
        const unpublished = !this.published.checked;
        if (unpublished) {
            this.indexable.checked = false;
        }

        const locked = unpublished || (this.membersOnly?.checked ?? false);
        this.indexable.disabled = locked;

        // The class EasyAdmin's own toggle uses when it disables itself, so a locked switch looks the same wherever it comes from
        this.indexable.closest('.ea-switch')?.classList.toggle('ea-switch-disabled', locked);
    };
}

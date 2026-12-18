import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { initInvIndex } from './inv-index.js';

// The Mobile Preview button used to be started from here; it is now started
// on every page by initMobilePreview() (see mobile-preview-toggle.test.ts).
describe('initInvIndex', () => {
    beforeEach(() => {
        document.body.innerHTML = '';
        document.head.innerHTML = '';
        Object.defineProperty(document, 'readyState', { value: 'complete', configurable: true });
    });

    afterEach(() => {
        vi.restoreAllMocks();
    });

    const filterLabelMarkup = `
        <script id="inv-filter-config" type="application/json">{"status-filter":"All Statuses"}</script>
        <select id="status-filter"><option value="">--</option></select>
    `;

    function setBody(markup: string): void {
        const parsed = new DOMParser().parseFromString('<body>' + markup, 'text/html');
        document.body.replaceChildren(...Array.from(parsed.body.childNodes));
    }

    function statusFilter(): HTMLSelectElement {
        return document.getElementById('status-filter') as HTMLSelectElement;
    }

    it('runs setup immediately when document is ready', () => {
        setBody(filterLabelMarkup);
        initInvIndex();
        expect(statusFilter().options[0].text).toBe('All Statuses');
    });

    it('defers setup until DOMContentLoaded when document is loading', () => {
        Object.defineProperty(document, 'readyState', { value: 'loading', configurable: true });
        setBody(filterLabelMarkup);
        initInvIndex();
        expect(statusFilter().options[0].text).toBe('--');
        document.dispatchEvent(new Event('DOMContentLoaded'));
        expect(statusFilter().options[0].text).toBe('All Statuses');
    });

    it('does not start the Mobile Preview button itself any more', () => {
        initInvIndex();
        expect(document.querySelector('.mp-btn')).toBeNull();
    });

    it('updates first option text from inv-filter-config labels', () => {
        setBody(filterLabelMarkup);
        initInvIndex();
        expect(statusFilter().options[0].text).toBe('All Statuses');
    });

    it('skips option update when labelled select does not exist', () => {
        document.body.innerHTML = `
            <script id="inv-filter-config" type="application/json">{"no-such-id":"Label"}</script>
        `;
        expect(() => initInvIndex()).not.toThrow();
    });

    it('falls back gracefully when inv-filter-config is absent', () => {
        expect(() => initInvIndex()).not.toThrow();
    });

    it('exercises the initGroupCollapsible branch when a group-header row is present', () => {
        document.body.innerHTML = '<tr class="group-header"></tr>';
        expect(() => initInvIndex()).not.toThrow();
    });

    it('skips initGroupCollapsible when no group-header is present', () => {
        expect(() => initInvIndex()).not.toThrow();
    });
});

import { afterEach, describe, expect, it } from 'vitest';
import { initClientTablePagers, syncClientTablePagers } from './client-table-pagers.js';

const VIEW = '/en/invoice/client/view/7';

function table(key: string, links: string[]): HTMLElement {
    const container = document.createElement('div');
    container.id = `client-${key}`;
    for (const href of links) {
        const link = document.createElement('a');
        link.className = 'page-link';
        link.setAttribute('href', href);
        container.append(link);
    }
    return container;
}

function page(): void {
    document.body.replaceChildren(
        table('invoice_paid_table', [`${VIEW}?invoice_paid_table_page=2`, VIEW]),
        table('quote_table', [`${VIEW}?quote_table_page=2`]),
        table('invoice_table', [`${VIEW}?invoice_paid_table_page=9&invoice_table_page=3`]),
    );
}

function hrefs(key: string): string[] {
    return Array.from(document.querySelectorAll(`#client-${key} a`)).map((a) => a.getAttribute('href') ?? '');
}

afterEach(() => {
    history.replaceState(null, '', '/');
    document.body.replaceChildren();
});

describe('syncClientTablePagers', () => {
    it('puts the address bar\'s pages into the other tables\' links', () => {
        page();
        history.replaceState(null, '', `${VIEW}?quote_table_page=4&invoice_paid_table_page=3`);
        syncClientTablePagers();
        expect(hrefs('invoice_paid_table')).toEqual([
            `${VIEW}?invoice_paid_table_page=2&quote_table_page=4`,
            `${VIEW}?quote_table_page=4`,
        ]);
        expect(hrefs('quote_table')).toEqual([`${VIEW}?quote_table_page=2&invoice_paid_table_page=3`]);
    });

    it('removes a page the address bar no longer has, and keeps a link\'s own page', () => {
        page();
        history.replaceState(null, '', VIEW);
        syncClientTablePagers();
        expect(hrefs('invoice_table')).toEqual([`${VIEW}?invoice_table_page=3`]);
        expect(hrefs('quote_table')).toEqual([`${VIEW}?quote_table_page=2`]);
    });

    it('leaves alone an element with the prefix that has no pager', () => {
        page();
        const plain = document.createElement('div');
        plain.id = 'client-details';
        document.body.append(plain);
        history.replaceState(null, '', `${VIEW}?client-details_page=5`);
        syncClientTablePagers();
        expect(hrefs('quote_table')).toEqual([`${VIEW}?quote_table_page=2`]);
    });

    it('does nothing on a page without client tables', () => {
        document.body.replaceChildren();
        expect(() => {
            syncClientTablePagers();
        }).not.toThrow();
    });
});

describe('initClientTablePagers', () => {
    it('syncs at once and again after a swap and a history move', () => {
        page();
        history.replaceState(null, '', `${VIEW}?quote_table_page=4`);
        initClientTablePagers();
        expect(hrefs('invoice_paid_table')[1]).toBe(`${VIEW}?quote_table_page=4`);
        history.replaceState(null, '', `${VIEW}?quote_table_page=6`);
        document.dispatchEvent(new Event('htmx:afterSettle'));
        expect(hrefs('invoice_paid_table')[1]).toBe(`${VIEW}?quote_table_page=6`);
        history.replaceState(null, '', `${VIEW}?quote_table_page=7`);
        document.dispatchEvent(new Event('htmx:pushedIntoHistory'));
        expect(hrefs('invoice_paid_table')[1]).toBe(`${VIEW}?quote_table_page=7`);
        history.replaceState(null, '', `${VIEW}?quote_table_page=8`);
        document.dispatchEvent(new Event('popstate'));
        expect(hrefs('invoice_paid_table')[1]).toBe(`${VIEW}?quote_table_page=8`);
    });
});

import { beforeEach, describe, expect, it } from 'vitest';
import { renderBatchEmailPreviewRows } from './batch-email-preview-rows.js';

// Assembled from parts: a script-bearing tag that, if it were ever parsed as markup, would set a flag on <body>.
const PAYLOAD = ['<img', 'src=x', 'onerror="document.body.dataset.pwned=1">'].join(' ');

describe('renderBatchEmailPreviewRows', () => {
    let body: HTMLElement;

    beforeEach(() => {
        document.body.replaceChildren();
        delete document.body.dataset.pwned;
        body = document.createElement('tbody');
        document.body.appendChild(body);
    });

    it('renders one row of four cells per entry', () => {
        renderBatchEmailPreviewRows(body, [
            { client: 'Virtual Client', email: 'virtual@example.test', source: 'client', invoice_count: 2 },
            { client: 'Test Client', email: 'test@example.test', source: 'contact', invoice_count: 1 },
        ]);

        expect(body.querySelectorAll('tr')).toHaveLength(2);
        const cells = Array.from(body.querySelectorAll('tr')[0].querySelectorAll('td')).map(td => td.textContent);
        expect(cells).toEqual(['Virtual Client', 'virtual@example.test', 'client', '2']);
    });

    it('shows markup in a client name as text and creates no element from it', () => {
        renderBatchEmailPreviewRows(body, [
            { client: PAYLOAD, email: 'virtual@example.test', source: 'client', invoice_count: 1 },
        ]);

        const first = body.querySelector('td');
        expect(first?.textContent).toBe(PAYLOAD);
        expect(body.querySelector('img')).toBeNull();
        expect(document.body.dataset.pwned).toBeUndefined();
    });

    it('treats the email and source columns as text as well', () => {
        renderBatchEmailPreviewRows(body, [
            { client: 'Virtual Client', email: PAYLOAD, source: PAYLOAD, invoice_count: 1 },
        ]);

        expect(body.querySelector('img')).toBeNull();
        const cells = Array.from(body.querySelectorAll('td')).map(td => td.textContent);
        expect(cells[1]).toBe(PAYLOAD);
        expect(cells[2]).toBe(PAYLOAD);
    });

    it('replaces rows left from an earlier preview', () => {
        renderBatchEmailPreviewRows(body, [
            { client: 'Old', email: 'old@example.test', source: 'client', invoice_count: 1 },
        ]);
        renderBatchEmailPreviewRows(body, [
            { client: 'New', email: 'new@example.test', source: 'client', invoice_count: 3 },
        ]);

        expect(body.querySelectorAll('tr')).toHaveLength(1);
        expect(body.textContent).toContain('New');
        expect(body.textContent).not.toContain('Old');
    });

    it('leaves an empty body for no rows', () => {
        body.innerHTML = '<tr><td>stale</td></tr>';
        renderBatchEmailPreviewRows(body, []);
        expect(body.children).toHaveLength(0);
    });
});

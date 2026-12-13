/**
 * One row of the batch email preview: who would be emailed, at which address, taken from where, and how
 * many invoices go to them. The first three come from user-entered data (client name, email), so they are
 * written as text, never as markup.
 */
export interface BatchEmailPreviewRow {
    client: string;
    email: string;
    source: string;
    invoice_count: number;
}

/**
 * Replaces the body of the preview table with one row per entry. Cells are filled through `textContent`,
 * so a client named `<img src=x onerror=...>` is shown as that text and does not run.
 */
export function renderBatchEmailPreviewRows(body: HTMLElement, rows: readonly BatchEmailPreviewRow[]): void {
    const fragment = document.createDocumentFragment();
    for (const row of rows) {
        const tr = document.createElement('tr');
        for (const value of [row.client, row.email, row.source, String(row.invoice_count)]) {
            const td = document.createElement('td');
            td.textContent = value;
            tr.appendChild(td);
        }
        fragment.appendChild(tr);
    }
    body.replaceChildren(fragment);
}

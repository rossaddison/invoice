import { parsedata, getJson, ApiResponse, RequestParams, isSameOrigin, RefusalError } from './utils.js';

// Secure navigation helper to prevent Open Redirect vulnerabilities
function secureReload(): void {
    // Safely reload the current page without using potentially manipulable URLs
    globalThis.location.reload();
}

// Secure HTML insertion helper to prevent XSS vulnerabilities
function secureInsertHTML(element: Element, html: string): void {
    const parser = new DOMParser();
    const doc = parser.parseFromString(html, 'text/html');
    const fragment = document.createDocumentFragment();
    Array.from(doc.body.children).forEach(child => fragment.appendChild(child));
    element.innerHTML = '';
    element.appendChild(fragment);
}

// Quote-specific interfaces
interface QuoteFormData extends RequestParams {
    client_id?: string;
    quote_group_id?: string;
    quote_password?: string;
    url_key?: string;
    client_po_number?: string;
    client_po_person?: string;
    quote_id?: string;
    group_id?: string;
    password?: string;
    so_group_id?: string;
    po_number?: string;
    po_person?: string;
    create_quote_client_id?: string;
    user_id?: string;
    tax_rate_id?: string;
    include_item_tax?: string;
}

interface ClientNoteData extends RequestParams {
    client_id: string;
    client_note: string;
}

// Helper to get URL parameter from current page URL
function getQuoteIdFromUrl(): string {
    const url = new URL(location.href);
    return url.pathname.split('/').at(-1) || '';
}

// Helper to get form field value safely
function getFieldValue(id: string): string {
    const element = document.getElementById(id) as HTMLInputElement | HTMLSelectElement | null;
    return element?.value || '';
}

function setButtonLoadingOn(button: HTMLElement): void {
    button.innerHTML = '<h6 class="text-center"><span class="spinner-border spinner-border-sm" role="status"></span></h6>';
    (button as HTMLButtonElement).disabled = true;
}

function setButtonLoadingOff(button: HTMLElement, originalHtml?: string): void {
    button.innerHTML =
        originalHtml || '<h6 class="text-center"><i class="bi bi-check-lg"></i></h6>';
    (button as HTMLButtonElement).disabled = false;
}

// Quote handler class
export class QuoteHandler {
    constructor() {
        this.bindEventListeners();
        this.initializeComponents();
    }

    private bindEventListeners(): void {
        // Main click handler with delegation
        document.addEventListener('click', this.handleClick.bind(this), true);

        // Input handlers
        document.addEventListener('input', this.handleInput.bind(this), true);

        // Focus handlers
        document.addEventListener('focus', this.handleFocus.bind(this), true);

        // Client note save handler
        document.addEventListener('click', this.handleClientNoteSave.bind(this), true);

        // Quote tax submit handler
        document.addEventListener('click', this.handleQuoteTaxSubmit.bind(this), true);
    }

    private handleClick(event: Event): void {
        const target = event.target as HTMLElement;

        // Delete single item
        const deleteBtn = target.closest('.btn_delete_item') as HTMLElement;
        if (deleteBtn) {
            void this.handleDeleteItem(deleteBtn);
            return;
        }

        // Delete multiple items
        const delMulti = target.closest('.delete-items-confirm-quote') as HTMLElement;
        if (delMulti) {
            void this.handleDeleteMultipleItems(delMulti);
            return;
        }

        // Add row via modal
        const addRowModalBtn = target.closest('.btn_add_row_modal') as HTMLElement;
        if (addRowModalBtn) {
            void this.handleAddRowModal();
            return;
        }

        // Add new quote item row
        const btnQuoteItemAddRow = target.closest('.btn_quote_item_add_row') as HTMLElement;
        if (btnQuoteItemAddRow) {
            this.handleAddQuoteItemRow();
            return;
        }

        // Add generic new row
        const addRowBtn = target.closest('.btn_add_row') as HTMLElement;
        if (addRowBtn) {
            this.handleAddGenericRow();
            return;
        }

        // Add client modal
        const addClientBtn = target.closest('.quote_add_client') as HTMLElement;
        if (addClientBtn) {
            void this.handleAddClientModal();
            return;
        }

        // Quote create confirm
        const createConfirm = target.closest(
            '#quote_create_confirm, .quote_create_confirm'
        ) as HTMLElement;
        if (createConfirm) {
            void this.handleQuoteCreateConfirm();
            return;
        }

        // Quote with purchase order confirm
        const poConfirm = target.closest(
            '#quote_with_purchase_order_number_confirm, .quote_with_purchase_order_number_confirm'
        ) as HTMLElement;
        if (poConfirm) {
            void this.handleQuotePurchaseOrderConfirm(poConfirm);
            return;
        }

        // Quote to invoice confirm
        const toInvoice = target.closest(
            '#quote_to_invoice_confirm, .quote_to_invoice_confirm'
        ) as HTMLElement;
        if (toInvoice) {
            void this.handleQuoteToInvoiceConfirm(toInvoice);
            return;
        }

        // Quote to sales order confirm
        const toSo = target.closest('#quote_to_so_confirm, .quote_to_so_confirm') as HTMLElement;
        if (toSo) {
            void this.handleQuoteToSalesOrderConfirm(toSo);
            return;
        }

        // Quote to quote confirm (copy)
        const toQuote = target.closest(
            '#quote_to_quote_confirm, .quote_to_quote_confirm'
        ) as HTMLElement;
        if (toQuote) {
            void this.handleQuoteToQuoteConfirm(toQuote);
            return;
        }

        // Quote index: change status via dropdown
        const statusItem = target.closest('.quote-status-item') as HTMLElement;
        if (statusItem) {
            event.preventDefault();
            void this.handleChangeStatus(statusItem);
            return;
        }

        // PDF generation handlers
        this.handlePdfGeneration(target);
    }

    private async handleDeleteItem(deleteBtn: HTMLElement): Promise<void> {
        const id = deleteBtn.dataset['id'];

        if (!id) {
            // Remove from DOM if no ID
            const parentItem = deleteBtn.closest('.item') as HTMLElement;
            parentItem?.remove();
            return;
        }

        try {
            const url = `${location.origin}/invoice/quote/deleteItem/${encodeURIComponent(id)}`;
            const response = await getJson<ApiResponse>(url, { id });
            const data = parsedata(response);

            if (data.success === 1) {
                location.reload();
                const parentItem = deleteBtn.closest('.item') as HTMLElement;
                parentItem?.remove();
                alert('Deleted');
            } else {
                console.warn('delete_item failed', data);
            }
        } catch (error) {
            console.error('delete_item error', error);
            alert('An error occurred while deleting item. See console for details.');
        }
    }

    private async handleDeleteMultipleItems(delMulti: HTMLElement): Promise<void> {
        const originalHtml = delMulti.innerHTML;
        setButtonLoadingOn(delMulti);

        try {
            const itemCheckboxes = document.querySelectorAll(
                "input[name='item_ids[]']:checked"
            ) as NodeListOf<HTMLInputElement>;
            const item_ids = Array.from(itemCheckboxes)
                .map(input => Number.parseInt(input.value, 10))
                .filter(Boolean)
                .toSorted((a, b) => a - b); // ES2024: Sort for consistent ordering

            const response = await getJson<ApiResponse>('/invoice/quoteitem/multiple', {
                item_ids,
            });
            const data = parsedata(response);

            if (data.success === 1) {
                delMulti.innerHTML = '<h2 class="text-center"><i class="bi bi-check-lg"></i></h2>';
                location.reload();
            } else {
                console.warn('quoteitem/multiple failed', data);
                setButtonLoadingOff(delMulti, originalHtml);
            }
        } catch (error) {
            console.error('quoteitem/multiple error', error);
            setButtonLoadingOff(delMulti, originalHtml);
            alert('An error occurred while deleting items. See console for details.');
        }
    }

    private async handleAddRowModal(): Promise<void> {
        const quoteId = getQuoteIdFromUrl();
        const url = `${location.origin}/invoice/quoteitem/add/${encodeURIComponent(quoteId)}`;
        const placeholder = document.getElementById('modal-placeholder-quoteitem');

        if (!placeholder) return;

        try {
            placeholder.innerHTML =
                '<h2 class="text-center"><span class="spinner-border spinner-border-sm" role="status"></span></h2>';
            const response = await fetch(url, { cache: 'no-store', credentials: 'same-origin' });
            const html = await response.text();
            // Secure HTML insertion to prevent XSS
            secureInsertHTML(placeholder, html);
        } catch (error) {
            console.error('Failed to load quoteitem modal', error);
        }
    }

    private handleAddQuoteItemRow(): void {
        const template = document.getElementById('new_quote_item_row') as HTMLElement;
        const table = document.getElementById('item_table') as HTMLElement;

        if (template && table) {
            const clone = template.cloneNode(true) as HTMLElement;
            clone.removeAttribute('id');
            clone.classList.add('item');
            clone.style.display = '';
            table.appendChild(clone);
        }
    }

    private handleAddGenericRow(): void {
        const template = document.getElementById('new_row') as HTMLElement;
        const table = document.getElementById('item_table') as HTMLElement;

        if (template && table) {
            const clone = template.cloneNode(true) as HTMLElement;
            clone.removeAttribute('id');
            clone.classList.add('item');
            clone.style.display = '';
            table.appendChild(clone);
        }
    }

    private async handleAddClientModal(): Promise<void> {
        const url = `${location.origin}/invoice/add-a-client`;
        const placeholder = document.getElementById('modal-placeholder-client');

        if (!placeholder) return;

        try {
            placeholder.innerHTML =
                '<h2 class="text-center"><span class="spinner-border spinner-border-sm" role="status"></span></h2>';
            const response = await fetch(url, { cache: 'no-store', credentials: 'same-origin' });
            const html = await response.text();
            // Secure HTML insertion to prevent XSS
            secureInsertHTML(placeholder, html);
        } catch (error) {
            console.error('Failed to load add-a-client modal', error);
        }
    }

    private async handleQuoteCreateConfirm(): Promise<void> {
        const url = `${location.origin}/invoice/quote/createConfirm`;
        const btn = document.querySelector('.quote_create_confirm') as HTMLElement;
        const originalHtml = btn?.innerHTML || '';

        if (btn) {
            setButtonLoadingOn(btn);
        }

        try {
            const payload: QuoteFormData = {
                client_id: getFieldValue('create_quote_client_id'),
                quote_group_id: getFieldValue('quote_group_id'),
                quote_password: getFieldValue('quote_password'),
            };

            const response = await getJson<ApiResponse>(url, payload);
            const data = parsedata(response);

            if (data.success === 1) {
                if (btn) btn.innerHTML = '<h2 class="text-center"><i class="bi bi-check-lg"></i></h2>';
                secureReload();
            } else if (data.success === 0) {
                if (btn) btn.innerHTML = '<h6 class="text-center"><i class="bi bi-check-lg"></i></h6>';
                secureReload();
                if (data.message) alert(data.message);
            }
        } catch (error) {
            console.error('create_confirm error', error);
            if (btn) {
                setButtonLoadingOff(btn, originalHtml);
            }
            alert(error instanceof RefusalError
                ? error.message
                : 'An error occurred while creating quote. See console for details.');
        }
    }

    private async handleQuotePurchaseOrderConfirm(poConfirm: HTMLElement): Promise<void> {
        const url = `${location.origin}/invoice/quote/approve`;
        const btn =
            (document.querySelector('.quote_with_purchase_order_number_confirm') as HTMLElement) ||
            poConfirm;
        const originalHtml = btn?.innerHTML || '';

        if (btn) {
            setButtonLoadingOn(btn);
        }

        try {
            const payload: QuoteFormData = {
                url_key: getFieldValue('url_key'),
                client_po_number: getFieldValue('quote_with_purchase_order_number'),
                client_po_person: getFieldValue('quote_with_purchase_order_person'),
            };

            const response = await getJson<ApiResponse>(url, payload);
            const data = parsedata(response);

            if (data.success === 1) {
                if (btn) btn.innerHTML = '<h2 class="text-center"><i class="bi bi-check-lg"></i></h2>';
                secureReload();
            } else {
                // Server-side validation/conversion failure (success: 0) --
                // previously silent: the button stayed stuck spinning
                // forever with no feedback at all. Restore the button's
                // own original markup here, not the generic
                // setButtonLoadingOff() fallback -- that fallback renders
                // the same checkmark icon as the success path above,
                // which is exactly what made a real failure look like it
                // had worked.
                if (btn) setButtonLoadingOff(btn, originalHtml);
                alert(data.message || 'Failed to approve quote. Please check the purchase order details and try again.');
            }
        } catch (error) {
            console.error('approve error', error);
            if (btn) {
                // See the comment above -- must pass originalHtml, or the
                // error path renders the same success checkmark icon.
                setButtonLoadingOff(btn, originalHtml);
            }
            alert('An error occurred while approving quote. See console for details.');
        }
    }

    private async handleQuoteToInvoiceConfirm(toInvoice: HTMLElement): Promise<void> {
        const url = `${location.origin}/invoice/quote/quoteToInvoiceConfirm`;
        const btn =
            (document.querySelector('.quote_to_invoice_confirm') as HTMLElement) || toInvoice;
        const originalHtml = btn?.innerHTML || '';

        if (btn) {
            setButtonLoadingOn(btn);
        }

        try {
            const quoteId = getQuoteIdFromUrl();
            const payload: QuoteFormData = {
                quote_id: quoteId,
                client_id: getFieldValue('client_id'),
                group_id: getFieldValue('group_id'),
                password: getFieldValue('password'),
            };

            const response = await getJson<ApiResponse>(url, payload);
            const data = parsedata(response);

            if (btn) btn.innerHTML = '<h2 class="text-center"><i class="bi bi-check-lg"></i></h2>';

            // Redirect to the created invoice if successful
            if (data.success && data.redirect_url && isSameOrigin(data.redirect_url)) {
                globalThis.location.href = data.redirect_url;
            } else if (data.success && data.new_invoice_id) {
                // Fallback to old behavior for backward compatibility
                globalThis.location.href = `${location.origin}/invoice/inv/view/${data.new_invoice_id}`;
            } else {
                // Fallback to reload if no redirect URL is provided
                secureReload();
            }

            if (data.flash_message) alert(data.flash_message);
        } catch (error) {
            console.error('quote_to_invoice_confirm error', error);
            if (btn) {
                setButtonLoadingOff(btn, originalHtml);
            }
            alert('An error occurred while converting quote to invoice. See console for details.');
        }
    }

    private async handleQuoteToSalesOrderConfirm(toSo: HTMLElement): Promise<void> {
        const url = `${location.origin}/invoice/quote/quoteToSoConfirm`;
        const btn = (document.querySelector('.quote_to_so_confirm') as HTMLElement) || toSo;
        const originalHtml = btn?.innerHTML || '';

        if (btn) {
            setButtonLoadingOn(btn);
        }

        try {
            const quoteId = getQuoteIdFromUrl();
            const payload: QuoteFormData = {
                quote_id: quoteId,
                client_id: getFieldValue('client_id'),
                group_id: getFieldValue('so_group_id'),
                po_number: getFieldValue('po_number'),
                po_person: getFieldValue('po_person'),
                password: getFieldValue('password'),
            };

            const response = await getJson<ApiResponse>(url, payload);
            const data = parsedata(response);

            if (btn) btn.innerHTML = '<h2 class="text-center"><i class="bi bi-check-lg"></i></h2>';

            // Redirect to the created sales order if successful
            if (data.success && data.redirect_url && isSameOrigin(data.redirect_url)) {
                globalThis.location.href = data.redirect_url;
            } else {
                // Fallback to reload if no redirect URL is provided
                secureReload();
            }

            if (data.flash_message) alert(data.flash_message);
        } catch (error) {
            console.error('quote_to_so_confirm error', error);
            if (btn) {
                setButtonLoadingOff(btn, originalHtml);
            }
            alert('An error occurred while converting quote to SO. See console for details.');
        }
    }

    private filterCopyQuoteClientList(query: string): void {
        const q = query.toLowerCase();
        document.querySelectorAll<HTMLElement>('#copy-quote-client-list .form-check').forEach(el => {
            const label = el.querySelector('label');
            el.style.display = !q || (label?.textContent?.toLowerCase().includes(q) ?? false) ? '' : 'none';
        });
    }

    private async handleQuoteToQuoteConfirm(toQuote: HTMLElement): Promise<void> {
        const url = `${location.origin}/invoice/quote/quoteToQuoteConfirm`;
        const btn = (document.querySelector('.quote_to_quote_confirm') as HTMLElement) || toQuote;
        const originalHtml = btn?.innerHTML || '';

        if (btn) {
            setButtonLoadingOn(btn);
        }

        try {
            const quoteId = getQuoteIdFromUrl();

            const clientIds: string[] = Array.from(
                document.querySelectorAll<HTMLInputElement>('input[name="copy_quote_client_ids[]"]:checked')
            ).map(cb => cb.value).filter(v => v !== '');

            if (clientIds.length === 0) {
                alert('Please select at least one client.');
                setButtonLoadingOff(btn, originalHtml);
                return;
            }

            const payload: QuoteFormData & { client_ids: string[] } = {
                quote_id: quoteId,
                client_ids: clientIds,
                user_id: getFieldValue('user_id'),
            };

            const response = await getJson<ApiResponse>(url, payload);
            const data = parsedata(response);

            if (data.success === 1) {
                if (btn) btn.innerHTML = '<h2 class="text-center"><i class="bi bi-check-lg"></i></h2>';
                secureReload();
                if (data.flash_message) alert(data.flash_message);
            }
        } catch (error) {
            console.error('quote_to_quote_confirm error', error);
            if (btn) {
                setButtonLoadingOff(btn, originalHtml);
            }
            alert('An error occurred while copying quote. See console for details.');
        }
    }

    private async handleChangeStatus(item: HTMLElement): Promise<void> {
        const statusId = item.dataset['statusId'];
        if (!statusId) return;

        const table = document.getElementById('table-quote');
        if (!table) return;

        const checkboxes = table.querySelectorAll(
            'input[type="checkbox"]:checked'
        ) as NodeListOf<HTMLInputElement>;

        const keylist: string[] = [];
        checkboxes.forEach(cb => {
            if (cb.id) keylist.push(cb.id);
        });

        if (keylist.length === 0) return;

        const url = new URL(`${location.origin}/invoice/quote/changeStatus`);
        url.searchParams.set('status_id', statusId);
        keylist.forEach(id => url.searchParams.append('keylist[]', id));

        try {
            const response = await getJson<ApiResponse>(url.toString(), {});
            const data = parsedata(response);
            if (data.success === 1) {
                secureReload();
            }
        } catch (error) {
            console.error('quote/changeStatus error', error);
        }
    }

    private handlePdfGeneration(target: HTMLElement): void {
        // PDF with custom fields
        if (target.closest('#quote_to_pdf_confirm_with_custom_fields')) {
            const url = `${location.origin}/invoice/quote/pdf/1`;
            globalThis.open(url, '_blank');
            return;
        }

        // PDF without custom fields
        if (target.closest('#quote_to_pdf_confirm_without_custom_fields')) {
            const url = `${location.origin}/invoice/quote/pdf/0`;
            globalThis.open(url, '_blank');
        }
    }

    private async handleClientNoteSave(event: Event): Promise<void> {
        const target = event.target as HTMLElement;
        const saveBtn = target.closest('#save_client_note');
        if (!saveBtn) return;

        const url = `${location.origin}/invoice/client/saveClientNoteNew`;
        const loadUrl = `${location.origin}/invoice/client/loadClientNotes`;

        try {
            const payload: ClientNoteData = {
                client_id: getFieldValue('client_id'),
                client_note: getFieldValue('client_note'),
            };

            const response = await getJson<ApiResponse>(url, payload);
            const data = parsedata(response);

            if (data.success === 1) {
                // Remove error classes
                document.querySelectorAll('.control-group').forEach(group => {
                    group.classList.remove('error');
                });

                // Clear note field
                const noteEl = document.getElementById('client_note') as HTMLInputElement;
                if (noteEl) noteEl.value = '';

                // Reload notes list
                const notesList = document.getElementById('notes_list');
                if (notesList) {
                    const loadUrlWithParams = `${loadUrl}?client_id=${encodeURIComponent(payload.client_id)}`;
                    const notesResponse = await fetch(loadUrlWithParams, {
                        cache: 'no-store',
                        credentials: 'same-origin',
                    });
                    const html = await notesResponse.text();
                    // Secure HTML insertion to prevent XSS
                    secureInsertHTML(notesList, html);
                }
            } else {
                // Show validation errors
                document.querySelectorAll('.control-group').forEach(group => {
                    group.classList.remove('error');
                });

                if (data.validation_errors) {
                    Object.entries(data.validation_errors).forEach(([key]) => {
                        const elm = document.getElementById(key);
                        if (elm?.parentElement) {
                            elm.parentElement.classList.add('has-error');
                        }
                    });
                }
            }
        } catch (error) {
            console.error('save_client_note error', error);
            alert('Status: error An error occurred');
        }
    }

    private async handleQuoteTaxSubmit(event: Event): Promise<void> {
        const target = event.target as HTMLElement;
        const submit = target.closest('#quote_tax_submit');
        if (!submit) return;

        const url = `${location.origin}/invoice/quote/saveQuoteTaxRate`;
        const btn =
            (document.querySelector('.quote_tax_submit') as HTMLElement) || (submit as HTMLElement);

        if (btn) {
            setButtonLoadingOn(btn);
        }

        try {
            const quoteId = getQuoteIdFromUrl();
            const payload: QuoteFormData = {
                quote_id: quoteId,
                tax_rate_id: getFieldValue('tax_rate_id'),
                include_item_tax: getFieldValue('include_item_tax'),
            };

            const response = await getJson<ApiResponse>(url, payload);
            const data = parsedata(response);

            secureReload();
            if (data.flash_message) alert(data.flash_message);
        } catch (error) {
            console.error('save_quote_tax_rate error', error);
            alert('An error occurred while saving quote tax rate. See console for details.');
        }
    }

    private handleInput(event: Event): void {
        const target = event.target as HTMLInputElement;

        // Discount amount input
        if (target.id === 'quote_discount_amount') {
            const percentEl = document.getElementById('quote_discount_percent') as HTMLInputElement;
            if (target.value.length > 0) {
                if (percentEl) {
                    percentEl.value = '0.00';
                    percentEl.disabled = true;
                }
            } else if (percentEl) {
                percentEl.disabled = false;
            }
        }

        // Discount percent input
        if (target.id === 'quote_discount_percent') {
            const amountEl = document.getElementById('quote_discount_amount') as HTMLInputElement;
            if (target.value.length > 0) {
                if (amountEl) {
                    amountEl.value = '0.00';
                    amountEl.disabled = true;
                }
            } else if (amountEl) {
                amountEl.disabled = false;
            }
        }

        // Filter the copy-to-client checkbox list
        if (target.id === 'copy-quote-client-search') {
            this.filterCopyQuoteClientList(target.value);
        }
    }

    private handleFocus(event: Event): void {
        const target = event.target as HTMLElement;

        // Taggable focus tracking
        if (target.classList?.contains('taggable')) {
            (globalThis as any).lastTaggableClicked = target;
        }
    }

    private initializeComponents(): void {
        // Check if DOM is already loaded
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => {
                this.initializeTooltips();
                this.initializeTagSelect();
            });
        } else {
            // DOM is already loaded, initialize immediately
            this.initializeTooltips();
            this.initializeTagSelect();
        }
    }

    private initializeTooltips(): void {
        if ((globalThis as any).bootstrap?.Tooltip !== undefined) {
            document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(element => {
                try {
                    new (globalThis as any).bootstrap.Tooltip(element);
                } catch (error) {
                    console.warn('Tooltip init error:', error);
                }
            });
        }
    }

    private initializeTagSelect(): void {
        document.querySelectorAll('.tag-select').forEach(select => {
            const selectElement = select as HTMLSelectElement;
            selectElement.addEventListener('change', event => {
                const currentTarget = event.currentTarget as HTMLSelectElement;

                if ((globalThis as any).lastTaggableClicked) {
                    this.insertAtCaret((globalThis as any).lastTaggableClicked.id, currentTarget.value);
                }

                // Reset select value
                if ((currentTarget as any)._tomselect?.clear) {
                    (currentTarget as any)._tomselect.clear();
                } else if ((currentTarget as any).tomselect?.clear) {
                    (currentTarget as any).tomselect.clear();
                } else if (currentTarget.multiple) {
                    // ES2024: Process options in reverse order for UI consistency
                    Array.from(currentTarget.options).toReversed().forEach(option => {
                        option.selected = false;
                    });
                } else {
                    currentTarget.value = '';
                }

                event.preventDefault();
                return false;
            });
        });
    }

    private insertAtCaret(elementId: string, text: string): void {
        const element = document.getElementById(elementId) as
            | HTMLInputElement
            | HTMLTextAreaElement;
        if (!element) return;

        const startPos = element.selectionStart || 0;
        const endPos = element.selectionEnd || 0;
        const value = element.value;

        element.value = value.substring(0, startPos) + text + value.substring(endPos);
        element.setSelectionRange(startPos + text.length, startPos + text.length);
        element.focus();
    }
}

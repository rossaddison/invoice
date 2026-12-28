/**
 * The Family add/edit form (resources/views/invoice/family/_form.php): the
 * secondary category list follows the chosen primary category, using the same
 * endpoint as the run calendar's day form (FamilyController::secondaries, JSON
 * `{success, secondary_categories: {id: name}}`).
 *
 * The form's `data-secondaries-url` holds that route with `__ID__` where the
 * primary's id goes. Options are built as text, never as markup. The server
 * renders the list for the saved primary; only a change of primary reloads it.
 * A failed request leaves the list empty, so a secondary cannot be chosen for
 * a primary it was not loaded for.
 */
import { getJson, parsedata } from './utils.js';

const ID_PLACEHOLDER = '__ID__';

function setOptions(select: HTMLSelectElement, options: Record<string, string>): void {
    const prompt = select.options[0]?.value === '' ? select.options[0].textContent : '—';
    select.replaceChildren(new Option(prompt, ''));
    for (const [value, label] of Object.entries(options)) {
        select.append(new Option(label, value));
    }
}

async function loadSecondaries(
    form: HTMLFormElement,
    primary: HTMLSelectElement,
    secondary: HTMLSelectElement,
): Promise<void> {
    const template = form.dataset.secondariesUrl ?? '';
    // only the latest request may fill the list
    const ticket = String(Number(form.dataset.secondaryRequest ?? '0') + 1);
    form.dataset.secondaryRequest = ticket;
    setOptions(secondary, {});
    if (primary.value === '' || !template.includes(ID_PLACEHOLDER)) {
        return;
    }
    const asked = primary.value;
    const url = template.replace(ID_PLACEHOLDER, encodeURIComponent(asked));
    try {
        const reply = await getJson<unknown>(url, { category_primary_id: asked });
        const body = parsedata(reply) as { success?: number; secondary_categories?: Record<string, unknown> };
        if (body.success !== 1 || primary.value !== asked || form.dataset.secondaryRequest !== ticket) {
            return;
        }
        const options: Record<string, string> = {};
        for (const [id, name] of Object.entries(body.secondary_categories ?? {})) {
            options[id] = typeof name === 'string' ? name : String(name);
        }
        setOptions(secondary, options);
    } catch {
        // leave the list empty
    }
}

export function initFamilyFormSecondaries(): void {
    const form = document.getElementById('FamilyForm') as HTMLFormElement | null;
    const primary = document.getElementById('family-form-category-primary-id') as HTMLSelectElement | null;
    const secondary = document.getElementById('family-form-category-secondary-id') as HTMLSelectElement | null;
    if (!form || !primary || !secondary || form.dataset.secondariesReady === '1') {
        return;
    }
    form.dataset.secondariesReady = '1';
    primary.addEventListener('change', () => {
        void loadSecondaries(form, primary, secondary);
    });
}

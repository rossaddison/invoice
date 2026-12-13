/**
 * The HomeCare run calendar's one-day form (resources/views/invoice/homecareschedule/day.php): the sub-area ("run")
 * list follows the chosen run area, using the same endpoint as the family form
 * (FamilyController::secondaries, JSON `{success, secondary_categories: {id: name}}`).
 *
 * The form's `data-secondaries-url` holds that route with `__ID__` where the area's id goes. Options are built as
 * text, never as markup. A failed request leaves the list empty, so a run cannot be chosen for an area it was not
 * loaded for; the server also refuses a run that does not belong to the posted area.
 */
import { getJson, parsedata } from './utils.js';

const ID_PLACEHOLDER = '__ID__';

function setOptions(select: HTMLSelectElement, options: Record<string, string>): void {
    select.replaceChildren(new Option('—', ''));
    for (const [value, label] of Object.entries(options)) {
        select.append(new Option(label, value));
    }
}

async function loadRuns(form: HTMLFormElement, area: HTMLSelectElement, run: HTMLSelectElement): Promise<void> {
    const template = form.dataset.secondariesUrl ?? '';
    // only the latest request may fill the list: area 3, 4, 3 again leaves two
    // requests for area 3, and the first must not reset the user's run choice
    const ticket = String(Number(form.dataset.runRequest ?? '0') + 1);
    form.dataset.runRequest = ticket;
    setOptions(run, {});
    if (area.value === '' || !template.includes(ID_PLACEHOLDER)) {
        return;
    }
    const asked = area.value;
    const url = template.replace(ID_PLACEHOLDER, encodeURIComponent(asked));
    try {
        // getJson + parsedata, as the family form does: the endpoint's reply can arrive as a JSON string that holds
        // the JSON, which a single response.json() would leave as a string
        const reply = await getJson<unknown>(url, { category_primary_id: asked });
        const body = parsedata(reply) as { success?: number; secondary_categories?: Record<string, unknown> };
        // the user may have picked another area while the answer was in flight
        if (body.success !== 1 || area.value !== asked || form.dataset.runRequest !== ticket) {
            return;
        }
        const options: Record<string, string> = {};
        for (const [id, name] of Object.entries(body.secondary_categories ?? {})) {
            options[id] = typeof name === 'string' ? name : String(name);
        }
        setOptions(run, options);
    } catch {
        // leave the list empty
    }
}

export function initHomeCareDayForm(): void {
    const form = document.getElementById('homecare-day-form') as HTMLFormElement | null;
    const area = document.getElementById('homecare-day-area') as HTMLSelectElement | null;
    const run = document.getElementById('homecare-day-run') as HTMLSelectElement | null;
    if (!form || !area || !run || form.dataset.dayFormReady === '1') {
        return;
    }
    form.dataset.dayFormReady = '1';
    // the server renders the list for the saved area; only a change of area reloads it
    area.addEventListener('change', () => {
        void loadRuns(form, area, run);
    });
}

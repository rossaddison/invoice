import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { initHomeCareDayForm } from './homecare-day-form.js';

const URL_TEMPLATE = '/invoice/family/secondaries/__ID__';

function selectOf(id: string, options: Array<[string, string]>): HTMLSelectElement {
    const select = document.createElement('select');
    select.id = id;
    for (const [value, label] of options) {
        select.append(new Option(label, value));
    }
    return select;
}

function page(): void {
    const form = document.createElement('form');
    form.id = 'homecare-day-form';
    form.dataset.secondariesUrl = URL_TEMPLATE;
    form.append(
        selectOf('homecare-day-area', [['', '—'], ['3', 'North'], ['4', 'South']]),
        selectOf('homecare-day-run', [['', '—'], ['7', 'Saved run']]),
    );
    document.body.replaceChildren(form);
}

function area(): HTMLSelectElement {
    return document.getElementById('homecare-day-area') as HTMLSelectElement;
}

function run(): HTMLSelectElement {
    return document.getElementById('homecare-day-run') as HTMLSelectElement;
}

function choose(value: string): void {
    area().value = value;
    area().dispatchEvent(new Event('change', { bubbles: true }));
}

// a response as fetch gives it: getJson reads the text, so the body is the JSON text
function reply(body: unknown, ok = true): { ok: boolean; status: number; text: () => Promise<string> } {
    return { ok, status: ok ? 200 : 500, text: () => Promise.resolve(JSON.stringify(body)) };
}

function answer(body: unknown, ok = true): ReturnType<typeof vi.fn> {
    const fetchMock = vi.fn().mockResolvedValue(reply(body, ok));
    vi.stubGlobal('fetch', fetchMock);
    return fetchMock;
}

function runLabels(): string[] {
    return Array.from(run().options).map(o => o.textContent);
}

describe('initHomeCareDayForm', () => {
    beforeEach(() => {
        page();
    });

    afterEach(() => {
        vi.unstubAllGlobals();
    });

    it('does nothing when the form is absent', () => {
        document.body.innerHTML = '';
        expect(() => {
            initHomeCareDayForm();
        }).not.toThrow();
    });

    it('leaves the list the server rendered until the area changes', () => {
        const fetchMock = answer({ success: 1, secondary_categories: {} });
        initHomeCareDayForm();
        expect(runLabels()).toEqual(['—', 'Saved run']);
        expect(fetchMock).not.toHaveBeenCalled();
    });

    it('loads the sub-areas of the chosen area from the family endpoint', async () => {
        const fetchMock = answer({ success: 1, secondary_categories: { 7: 'North 1', 8: 'North 2' } });
        initHomeCareDayForm();
        choose('3');
        await vi.waitFor(() => expect(runLabels()).toEqual(['—', 'North 1', 'North 2']));

        expect(fetchMock).toHaveBeenCalledWith(
            '/invoice/family/secondaries/3?category_primary_id=3',
            expect.objectContaining({ credentials: 'same-origin' }),
        );
        expect(Array.from(run().options).map(o => o.value)).toEqual(['', '7', '8']);
    });

    it('reads a reply that arrives as a JSON string holding the JSON', async () => {
        // what the endpoint's response factory can send: the encoded object, encoded again
        answer(JSON.stringify({ success: 1, secondary_categories: { 7: 'North 1' } }));
        initHomeCareDayForm();
        choose('3');
        await vi.waitFor(() => expect(runLabels()).toEqual(['—', 'North 1']));
    });

    it('builds the options as text, whatever the server sent', async () => {
        answer({ success: 1, secondary_categories: { 7: '<img src=x onerror=alert(1)>' } });
        initHomeCareDayForm();
        choose('3');
        await vi.waitFor(() => expect(run().options).toHaveLength(2));

        expect(document.querySelector('img')).toBeNull();
        expect(run().options[1].textContent).toBe('<img src=x onerror=alert(1)>');
    });

    it('empties the list at once and does not ask when the area is cleared', () => {
        const fetchMock = answer({ success: 1, secondary_categories: { 7: 'North 1' } });
        initHomeCareDayForm();
        choose('');

        expect(runLabels()).toEqual(['—']);
        expect(fetchMock).not.toHaveBeenCalled();
    });

    it('leaves the list empty when the answer is an error, unsuccessful or the request fails', async () => {
        answer({ success: 1, secondary_categories: { 7: 'North 1' } }, false);
        initHomeCareDayForm();
        choose('3');
        await vi.waitFor(() => expect(vi.mocked(fetch)).toHaveBeenCalledTimes(1));
        expect(runLabels()).toEqual(['—']);

        answer({ success: 0, secondary_categories: { 7: 'North 1' } });
        choose('4');
        await vi.waitFor(() => expect(vi.mocked(fetch)).toHaveBeenCalledTimes(1));
        expect(runLabels()).toEqual(['—']);

        vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new Error('offline')));
        choose('3');
        await vi.waitFor(() => expect(vi.mocked(fetch)).toHaveBeenCalledTimes(1));
        expect(runLabels()).toEqual(['—']);
    });

    it('ignores an answer for an area the user has since left', async () => {
        let release: (value: unknown) => void = () => undefined;
        const slow = new Promise(resolve => {
            release = resolve;
        });
        const fetchMock = vi.fn()
            .mockReturnValueOnce(slow) // North, answered late
            .mockResolvedValueOnce(reply({ success: 1, secondary_categories: { 9: 'South 1' } }));
        vi.stubGlobal('fetch', fetchMock);
        initHomeCareDayForm();
        choose('3');
        choose('4'); // moves on while North's answer is still in flight
        await vi.waitFor(() => expect(runLabels()).toEqual(['—', 'South 1']));

        release(reply({ success: 1, secondary_categories: { 7: 'North 1' } }));
        await Promise.resolve();
        await Promise.resolve();
        await Promise.resolve();

        expect(runLabels()).toEqual(['—', 'South 1']);
    });

    it('ignores an earlier request for an area chosen again later', async () => {
        let releaseFirst: (value: unknown) => void = () => undefined;
        const first = new Promise(resolve => {
            releaseFirst = resolve;
        });
        const fetchMock = vi.fn()
            .mockReturnValueOnce(first) // North, answered last
            .mockResolvedValueOnce(reply({ success: 1, secondary_categories: { 9: 'South 1' } }))
            .mockResolvedValueOnce(reply({ success: 1, secondary_categories: { 7: 'North 1' } }));
        vi.stubGlobal('fetch', fetchMock);
        initHomeCareDayForm();
        choose('3');
        choose('4');
        choose('3');
        await vi.waitFor(() => expect(runLabels()).toEqual(['—', 'North 1']));
        run().value = '7';

        releaseFirst(reply({ success: 1, secondary_categories: { 7: 'North 1', 8: 'North 2' } }));
        await Promise.resolve();
        await Promise.resolve();
        await Promise.resolve();

        expect(runLabels()).toEqual(['—', 'North 1']);
        expect(run().value).toBe('7');
    });

    it('does not attach a second listener when initialised twice', async () => {
        const fetchMock = answer({ success: 1, secondary_categories: { 7: 'North 1' } });
        initHomeCareDayForm();
        initHomeCareDayForm();
        choose('3');
        await vi.waitFor(() => expect(runLabels()).toEqual(['—', 'North 1']));

        expect(fetchMock).toHaveBeenCalledTimes(1);
    });
});

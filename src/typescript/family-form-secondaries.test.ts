import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { initFamilyFormSecondaries } from './family-form-secondaries.js';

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
    form.id = 'FamilyForm';
    form.dataset.secondariesUrl = '/invoice/family/secondaries/__ID__';
    form.append(
        selectOf('family-form-category-primary-id', [['', 'None'], ['3', 'Day A'], ['4', 'Day B']]),
        selectOf('family-form-category-secondary-id', [['', 'None'], ['7', 'Saved run']]),
    );
    document.body.replaceChildren(form);
}

function primary(): HTMLSelectElement {
    return document.getElementById('family-form-category-primary-id') as HTMLSelectElement;
}

function secondary(): HTMLSelectElement {
    return document.getElementById('family-form-category-secondary-id') as HTMLSelectElement;
}

function choose(value: string): void {
    primary().value = value;
    primary().dispatchEvent(new Event('change', { bubbles: true }));
}

function labels(): string[] {
    return Array.from(secondary().options).map(o => o.textContent);
}

function answer(body: unknown): ReturnType<typeof vi.fn> {
    const fetchMock = vi.fn().mockResolvedValue({
        ok: true,
        status: 200,
        text: () => Promise.resolve(JSON.stringify(body)),
    });
    vi.stubGlobal('fetch', fetchMock);
    return fetchMock;
}

describe('initFamilyFormSecondaries', () => {
    beforeEach(() => {
        page();
    });

    afterEach(() => {
        vi.unstubAllGlobals();
    });

    it('does nothing when the form is absent', () => {
        document.body.innerHTML = '';
        expect(() => {
            initFamilyFormSecondaries();
        }).not.toThrow();
    });

    it('leaves the list the server rendered until the primary changes', () => {
        const fetchMock = answer({ success: 1, secondary_categories: {} });
        initFamilyFormSecondaries();
        expect(labels()).toEqual(['None', 'Saved run']);
        expect(fetchMock).not.toHaveBeenCalled();
    });

    it('lists only the secondaries of the chosen primary, keeping the prompt text', async () => {
        const fetchMock = answer({ success: 1, secondary_categories: { 7: 'Run 1', 8: 'Run 2' } });
        initFamilyFormSecondaries();
        choose('3');
        await vi.waitFor(() => expect(labels()).toEqual(['None', 'Run 1', 'Run 2']));

        expect(fetchMock).toHaveBeenCalledWith(
            '/invoice/family/secondaries/3?category_primary_id=3',
            expect.objectContaining({ credentials: 'same-origin' }),
        );
    });

    it('empties the list at once and does not ask when the primary is cleared', () => {
        const fetchMock = answer({ success: 1, secondary_categories: { 7: 'Run 1' } });
        initFamilyFormSecondaries();
        choose('');
        expect(labels()).toEqual(['None']);
        expect(fetchMock).not.toHaveBeenCalled();
    });

    it('builds the options as text, whatever the server sent', async () => {
        answer({ success: 1, secondary_categories: { 7: '<img src=x onerror=alert(1)>' } });
        initFamilyFormSecondaries();
        choose('3');
        await vi.waitFor(() => expect(secondary().options).toHaveLength(2));

        expect(document.querySelector('img')).toBeNull();
        expect(secondary().options[1].textContent).toBe('<img src=x onerror=alert(1)>');
    });

    it('leaves the list empty when the request fails', async () => {
        vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new Error('offline')));
        initFamilyFormSecondaries();
        choose('3');
        await vi.waitFor(() => expect(labels()).toEqual(['None']));
    });
});

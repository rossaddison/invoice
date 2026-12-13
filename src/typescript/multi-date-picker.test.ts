import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { getSelectedDates, initMultiDatePicker } from './multi-date-picker.js';

const ID = 'modal_created_dates_calendar';

function container(): HTMLElement {
    const element = document.getElementById(ID);
    if (element === null) {
        throw new Error('The calendar container is missing.');
    }
    return element;
}

function dayButton(iso: string): HTMLElement {
    return document.querySelector<HTMLElement>(`[data-mdp-date="${iso}"]`)!;
}

describe('initMultiDatePicker', () => {
    beforeEach(() => {
        vi.useFakeTimers();
        vi.setSystemTime(new Date(2026, 10, 15)); // 15 Nov 2026
        document.body.innerHTML =
            `<div id="${ID}" data-summary-id="summary"></div><small id="summary"></small>`;
    });

    it('does nothing when the container is absent', () => {
        document.body.innerHTML = '';
        expect(() => initMultiDatePicker()).not.toThrow();
    });

    it('renders the current month with one button per day', () => {
        initMultiDatePicker();
        expect(document.getElementById(ID)!.textContent).toContain('November 2026');
        expect(document.querySelectorAll('[data-mdp-date]')).toHaveLength(30);
    });

    it('toggles days on and off and keeps them sorted', () => {
        initMultiDatePicker();
        dayButton('2026-11-20').click();
        dayButton('2026-11-03').click();
        const container = document.getElementById(ID)!;
        expect(getSelectedDates(container)).toEqual(['2026-11-03', '2026-11-20']);
        expect(dayButton('2026-11-03').getAttribute('aria-pressed')).toBe('true');

        dayButton('2026-11-03').click();
        expect(getSelectedDates(container)).toEqual(['2026-11-20']);
    });

    it('keeps selections across months', () => {
        initMultiDatePicker();
        dayButton('2026-11-30').click();
        document.querySelector<HTMLElement>('[data-mdp-nav="1"]')!.click();
        expect(document.getElementById(ID)!.textContent).toContain('December 2026');
        dayButton('2026-12-01').click();
        expect(getSelectedDates(document.getElementById(ID)!)).toEqual(['2026-11-30', '2026-12-01']);
    });

    it('wraps from January back to December of the previous year', () => {
        initMultiDatePicker();
        for (let i = 0; i < 11; i++) {
            document.querySelector<HTMLElement>('[data-mdp-nav="-1"]')!.click();
        }
        expect(document.getElementById(ID)!.textContent).toContain('December 2025');
    });

    it('writes the count and dates to the summary element', () => {
        initMultiDatePicker();
        dayButton('2026-11-03').click();
        dayButton('2026-11-04').click();
        expect(document.getElementById('summary')!.textContent).toBe('2: 2026-11-03, 2026-11-04');
    });

    it('does not attach duplicate listeners when initialised twice', () => {
        initMultiDatePicker();
        initMultiDatePicker();
        dayButton('2026-11-03').click();
        expect(getSelectedDates(document.getElementById(ID)!)).toEqual(['2026-11-03']);
    });
});

describe('run codes on the calendar', () => {
    const URL = '/homecareschedule/codes';
    const origin = globalThis.location.origin;

    function answer(days: Record<string, unknown>, ok = true): ReturnType<typeof vi.fn> {
        const fetchMock = vi.fn().mockResolvedValue({ ok, json: () => Promise.resolve({ days }) });
        vi.stubGlobal('fetch', fetchMock);
        return fetchMock;
    }

    afterEach(() => {
        vi.unstubAllGlobals();
    });

    beforeEach(() => {
        vi.useFakeTimers();
        vi.setSystemTime(new Date(2026, 10, 15));
        document.body.innerHTML =
            `<div id="${ID}" data-summary-id="summary" data-run-codes-url="${URL}"></div><small id="summary"></small>`;
    });

    it('marks the scheduled days with their two-letter code and leaves the rest plain', async () => {
        const fetchMock = answer({ '2026-11-03': 'ne', '2026-11-04': '' });
        initMultiDatePicker();
        await vi.advanceTimersByTimeAsync(0);

        expect(fetchMock).toHaveBeenCalledWith(
            `${origin}/homecareschedule/codes?year=2026&month=11`,
            expect.anything(),
        );
        expect(dayButton('2026-11-03').dataset.mdpRun).toBe('NE');
        expect(dayButton('2026-11-03').textContent).toBe('3NE');
        expect(dayButton('2026-11-04').dataset.mdpRun).toBe('•');
        expect(dayButton('2026-11-05').dataset.mdpRun).toBeUndefined();
    });

    it('shows only text, whatever the server sent', async () => {
        answer({ '2026-11-03': '<img src=x onerror=alert(1)>', '2026-11-04': 42 });
        initMultiDatePicker();
        await vi.advanceTimersByTimeAsync(0);

        expect(document.querySelector('img')).toBeNull();
        expect(dayButton('2026-11-03').dataset.mdpRun).toBe('•');
        expect(dayButton('2026-11-04').dataset.mdpRun).toBe('•');
    });

    it('keeps every day selectable, marked or not', async () => {
        answer({ '2026-11-03': 'NE' });
        initMultiDatePicker();
        await vi.advanceTimersByTimeAsync(0);

        dayButton('2026-11-03').click();
        dayButton('2026-11-04').click();
        expect(getSelectedDates(container())).toEqual(['2026-11-03', '2026-11-04']);
        expect(dayButton('2026-11-03').dataset.mdpRun).toBe('NE');
    });

    it('fetches a month once and the next month when the user moves on', async () => {
        const fetchMock = answer({});
        initMultiDatePicker();
        await vi.advanceTimersByTimeAsync(0);
        dayButton('2026-11-03').click();
        document.querySelector<HTMLElement>('[data-mdp-nav="1"]')!.click();
        await vi.advanceTimersByTimeAsync(0);

        expect(fetchMock).toHaveBeenCalledTimes(2);
        expect(fetchMock).toHaveBeenLastCalledWith(
            `${origin}/homecareschedule/codes?year=2026&month=12`,
            expect.anything(),
        );
    });

    it('leaves the calendar unmarked when the answer is an error or the request fails', async () => {
        answer({ '2026-11-03': 'NE' }, false);
        initMultiDatePicker();
        await vi.advanceTimersByTimeAsync(0);
        expect(dayButton('2026-11-03').dataset.mdpRun).toBeUndefined();

        document.body.innerHTML =
            `<div id="${ID}" data-summary-id="summary" data-run-codes-url="${URL}"></div><small id="summary"></small>`;
        vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new Error('offline')));
        initMultiDatePicker();
        await vi.advanceTimersByTimeAsync(0);
        expect(document.querySelectorAll('[data-mdp-date]')).toHaveLength(30);
        expect(dayButton('2026-11-03').dataset.mdpRun).toBeUndefined();
    });

    it('does not fetch a run codes url on another site', async () => {
        const fetchMock = answer({});
        const other = document.createElement('div');
        other.id = ID;
        other.dataset.runCodesUrl = 'https://other.example.test/codes';
        document.body.replaceChildren(other);
        initMultiDatePicker();
        await vi.advanceTimersByTimeAsync(0);

        expect(fetchMock).not.toHaveBeenCalled();
    });

    it('does not fetch when the container has no run codes url', async () => {
        const fetchMock = answer({});
        const bare = document.createElement('div');
        bare.id = ID;
        bare.dataset.summaryId = 'summary';
        const summary = document.createElement('small');
        summary.id = 'summary';
        document.body.replaceChildren(bare, summary);
        initMultiDatePicker();
        await vi.advanceTimersByTimeAsync(0);

        expect(fetchMock).not.toHaveBeenCalled();
    });
});

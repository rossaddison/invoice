import { beforeEach, describe, expect, it, vi } from 'vitest';

function textarea(): HTMLTextAreaElement {
    return document.getElementById('family_commalist') as HTMLTextAreaElement;
}

function click(selector: string): void {
    const element = document.querySelector<HTMLElement>(selector);
    if (element === null) {
        throw new Error(`Nothing matches ${selector}`);
    }
    element.click();
}

function numberButton(value: number): string {
    return `[data-picker="toggle"][data-value="${value}"]`;
}

describe('family commalist picker', () => {
    beforeEach(async () => {
        // the picker keeps its instance at module level: start each test afresh
        vi.resetModules();
        document.body.innerHTML =
            '<textarea id="family_commalist">2, 5</textarea>'
            + '<button id="toggle-picker-btn"></button>'
            + '<div id="commalist-picker-container" style="display: none;">'
            + '<div class="alert"></div></div>';
        await import('./family-commalist-picker.js');
        globalThis.toggleCommalistPicker?.();
    });

    it('draws buttons without inline onclick handlers', () => {
        expect(document.querySelector('[onclick]')).toBeNull();
    });

    it('adds a clicked number to the comma list', () => {
        click(numberButton(7));
        expect(textarea().value).toBe('2, 5, 7');
    });

    it('removes a clicked number that is already selected', () => {
        click(numberButton(5));
        expect(textarea().value).toBe('2');
    });

    it('selects a quick range and clears all', () => {
        click('[data-picker="select-range"][data-start="1"][data-end="10"]');
        expect(textarea().value).toBe('1, 2, 3, 4, 5, 6, 7, 8, 9, 10');
        click('[data-picker="clear-all"]');
        expect(textarea().value).toBe('');
    });

    it('selects and deselects every number on the current page', () => {
        click('[data-picker="select-page"]');
        expect(textarea().value.split(', ')).toHaveLength(50);
        click('[data-picker="deselect-page"]');
        expect(textarea().value).toBe('');
    });

    it('goes to a numbered page and back to the previous one', () => {
        click('[data-picker="go-to-page"][data-value="2"]');
        click(numberButton(51));
        expect(textarea().value).toBe('2, 5, 51');
        click('[data-picker="prev-page"]');
        click(numberButton(7));
        expect(textarea().value).toBe('2, 5, 7, 51');
    });

    it('goes to the next page and selects a number there', () => {
        click('[data-picker="next-page"]');
        click(numberButton(51));
        expect(textarea().value).toBe('2, 5, 51');
    });
});

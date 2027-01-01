import { beforeEach, describe, expect, it } from 'vitest';
import { initDwellingMapsPaste, parseCoordinates, pasteCoordinates, refreshMapsLink } from './dwelling-maps-paste.js';

const form = (): void => {
    document.body.innerHTML = `
        <input id="dwelling_postcode" value="">
        <input id="dwelling_latitude" type="number" step="any">
        <input id="dwelling_longitude" type="number" step="any">
        <a id="link" href="https://www.google.com/maps" data-search-from="dwelling_postcode"
            data-search-base="https://www.google.com/maps/search/?api=1&query=" data-empty-href="https://www.google.com/maps"\n            data-has-coordinates="0">Open</a>
        <input id="paste" data-maps-paste="1" data-latitude-target="dwelling_latitude"
            data-longitude-target="dwelling_longitude" data-status-target="status"
            data-msg-done="Filled" data-msg-bad="Not coordinates">
        <div id="status"></div>`;
};

const value = (id: string): string => (document.getElementById(id) as HTMLInputElement).value;
const text = (id: string): string => document.getElementById(id)?.textContent ?? '';

describe('parseCoordinates', () => {
    it('reads what Google Maps copies on a right-click', () => {
        expect(parseCoordinates('51.50001, -0.12000')).toEqual({ latitude: 51.50001, longitude: -0.12 });
    });

    it('accepts a comma without a space, a space or a semicolon', () => {
        expect(parseCoordinates('51.5,-0.12')).toEqual({ latitude: 51.5, longitude: -0.12 });
        expect(parseCoordinates('51.5 -0.12')).toEqual({ latitude: 51.5, longitude: -0.12 });
        expect(parseCoordinates('51.5; -0.12')).toEqual({ latitude: 51.5, longitude: -0.12 });
    });

    it('reads the position out of a Google Maps address', () => {
        const at = 'https://www.google.com/maps/@51.500010,-0.120000,19z';
        expect(parseCoordinates(at)).toEqual({ latitude: 51.50001, longitude: -0.12 });
        const data = 'https://www.google.com/maps/place/x/data=!3d51.5!4d-0.12';
        expect(parseCoordinates(data)).toEqual({ latitude: 51.5, longitude: -0.12 });
    });

    it('prefers the pin of a place link to the centre of the map', () => {
        const place = 'https://www.google.com/maps/place/x/@51.5,-0.12,14z/data=!3d51.501!4d-0.125';
        expect(parseCoordinates(place)).toEqual({ latitude: 51.501, longitude: -0.125 });
    });

    it('rounds to six decimal places', () => {
        expect(parseCoordinates('51.123456789, -0.987654321')).toEqual({ latitude: 51.123457, longitude: -0.987654 });
    });

    it('refuses anything that is not a real position', () => {
        expect(parseCoordinates('')).toBeNull();
        expect(parseCoordinates('hello')).toBeNull();
        expect(parseCoordinates('51.5')).toBeNull();
        expect(parseCoordinates('0, 0')).toBeNull();
        expect(parseCoordinates('91, 0.5')).toBeNull();
        expect(parseCoordinates('51.5, 181')).toBeNull();
        // not zero as typed, but zero once rounded to six decimal places
        expect(parseCoordinates('0.0000001, 0.0000001')).toBeNull();
    });
});

describe('pasteCoordinates', () => {
    beforeEach(form);

    it('fills both fields and says so', () => {
        const box = document.getElementById('paste') as HTMLInputElement;
        box.value = '51.50001, -0.12000';
        pasteCoordinates(box);
        expect(value('dwelling_latitude')).toBe('51.50001');
        expect(value('dwelling_longitude')).toBe('-0.12');
        expect(text('status')).toBe('Filled');
        expect(document.getElementById('status')?.classList.contains('text-success')).toBe(true);
    });

    it('leaves the fields alone and says so when the text is not coordinates', () => {
        (document.getElementById('dwelling_latitude') as HTMLInputElement).value = '50.1';
        (document.getElementById('dwelling_longitude') as HTMLInputElement).value = '-1.2';
        const box = document.getElementById('paste') as HTMLInputElement;
        box.value = 'not numbers';
        pasteCoordinates(box);
        expect(value('dwelling_latitude')).toBe('50.1');
        expect(value('dwelling_longitude')).toBe('-1.2');
        expect(text('status')).toBe('Not coordinates');
        expect(document.getElementById('status')?.classList.contains('text-danger')).toBe(true);
    });

    it('clears the message when the box is emptied', () => {
        const box = document.getElementById('paste') as HTMLInputElement;
        box.value = 'not numbers';
        pasteCoordinates(box);
        box.value = '';
        pasteCoordinates(box);
        expect(text('status')).toBe('');
    });

    it('fills the fields when text is typed or pasted into the box', () => {
        initDwellingMapsPaste();
        const box = document.getElementById('paste') as HTMLInputElement;
        box.value = '51.5, -0.12';
        box.dispatchEvent(new Event('input', { bubbles: true }));
        expect(value('dwelling_latitude')).toBe('51.5');
    });
});

describe('refreshMapsLink', () => {
    beforeEach(form);

    it('searches for the postcode as it is typed now', () => {
        (document.getElementById('dwelling_postcode') as HTMLInputElement).value = ' ZZ1 1AA ';
        const link = document.getElementById('link') as HTMLAnchorElement;
        refreshMapsLink(link);
        expect(link.href).toBe('https://www.google.com/maps/search/?api=1&query=ZZ1%201AA');
    });

    it('keeps the link when no postcode is typed', () => {
        const link = document.getElementById('link') as HTMLAnchorElement;
        refreshMapsLink(link);
        expect(link.href).toBe('https://www.google.com/maps');
    });

    it('goes back to Google Maps without a search when the postcode is cleared', () => {
        const postcode = document.getElementById('dwelling_postcode') as HTMLInputElement;
        const link = document.getElementById('link') as HTMLAnchorElement;
        postcode.value = 'ZZ1 1AA';
        refreshMapsLink(link);
        expect(link.href).toContain('ZZ1%201AA');
        postcode.value = '  ';
        refreshMapsLink(link);
        expect(link.href).toBe('https://www.google.com/maps');
    });

    it('keeps a link to a saved position', () => {
        (document.getElementById('dwelling_postcode') as HTMLInputElement).value = 'ZZ1 1AA';
        const link = document.getElementById('link') as HTMLAnchorElement;
        link.dataset['hasCoordinates'] = '1';
        link.href = 'https://www.google.com/maps/search/?api=1&query=51.5%2C-0.12';
        refreshMapsLink(link);
        expect(link.href).toContain('51.5%2C-0.12');
    });

    it('refreshes when the link is clicked', () => {
        initDwellingMapsPaste();
        (document.getElementById('dwelling_postcode') as HTMLInputElement).value = 'ZZ2 2BB';
        const link = document.getElementById('link') as HTMLAnchorElement;
        link.addEventListener('click', (event) => {
            event.preventDefault();
        });
        link.click();
        expect(link.href).toContain('ZZ2%202BB');
    });
});

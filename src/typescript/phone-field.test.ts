import { beforeEach, describe, expect, it, vi } from 'vitest';
import { composePhone, countryChoices, enhancePhoneField, exampleFor, initPhoneFields } from './phone-field.js';

const FIELD = (attributes = '', value = ''): string =>
    `<form id="f"><label for="client_mobile">Mobile</label>` +
    `<input type="tel" id="client_mobile" name="ClientForm[client_mobile]" value="${value}" data-phone-field ` +
    `data-phone-region="GB" data-phone-strict="1" data-phone-msg-invalid="Enter a valid number." ` +
    `data-phone-label-code="Country calling code" data-phone-placeholder="Phone number" ${attributes}></form>`;

const input = (): HTMLInputElement => document.getElementById('client_mobile') as HTMLInputElement;
const hidden = (): HTMLInputElement =>
    document.querySelector('input[type="hidden"][name="ClientForm[client_mobile]"]') as HTMLInputElement;
const select = (): HTMLSelectElement => document.getElementById('client_mobile-region') as HTMLSelectElement;
const feedback = (): HTMLElement | null => document.getElementById('client_mobile-phone-feedback');
const type = (text: string): void => {
    input().value = text;
    input().dispatchEvent(new Event('input'));
};
const leave = (): void => {
    input().dispatchEvent(new FocusEvent('blur'));
};

describe('composePhone', () => {
    it.each([
        { typed: '07700 900000', region: 'GB', value: '+447700900000' },
        { typed: '7700900000', region: 'GB', value: '+447700900000' },
        { typed: '+447700900000', region: 'GB', value: '+447700900000' },
        { typed: '+447700900000', region: undefined, value: '+447700900000' },
    ] as const)('reads $typed as $value', ({ typed, region, value }) => {
        const result = composePhone(typed, region);

        expect(result.valid).toBe(true);
        expect(result.value).toBe(value);
    });

    it('accepts a number from a reserved or newly allocated range, which only the length can vouch for', () => {
        // +447700900000 is the placeholder this app has always shown, and +441632960021 is what its test data uses
        expect(composePhone('07700 900000', 'GB')).toMatchObject({ valid: true, value: '+447700900000' });
        expect(composePhone('+441632960021', 'GB')).toMatchObject({ valid: true, value: '+441632960021' });
    });

    it('rejects text that cannot be a number', () => {
        for (const text of ['abc', '12', '+0', '07']) {
            expect(composePhone(text, 'GB').valid).toBe(false);
        }
    });

    it('leaves a number with an extension as typed, because E.164 cannot carry the extension', () => {
        const result = composePhone('01632 960123 ext 4', 'GB');

        expect(result.valid).toBe(false);
        expect(result.value).toBe('01632 960123 ext 4');
    });

    it('treats an empty field as valid and submits nothing', () => {
        expect(composePhone('  ', 'GB')).toEqual({ value: '', valid: true, region: 'GB', national: '' });
    });

    it('keeps what was typed when it is not a valid number, so the server can refuse it', () => {
        const result = composePhone('abc', 'GB');

        expect(result.valid).toBe(false);
        expect(result.value).toBe('abc');
    });

    it('takes the country from a number that starts with +, whatever country is shown', () => {
        const result = composePhone('+33612345678', 'GB');

        expect(result.region).toBe('FR');
        expect(result.value).toBe('+33612345678');
    });

    it('gives a national format to show next to the drop-down', () => {
        expect(composePhone('+447700900000', 'GB').national).toBe('07700 900000');
    });
});

describe('exampleFor', () => {
    it('knows an example mobile number for a country and none for no country', () => {
        expect(exampleFor('GB')).toMatch(/^07/);
        expect(exampleFor(undefined)).toBeUndefined();
    });
});

describe('enhancePhoneField', () => {
    beforeEach(() => {
        document.body.innerHTML = FIELD();
    });

    it('wraps the input in an input-group with a country drop-down on the default country', () => {
        enhancePhoneField(input());

        expect(input().closest('.input-group')).not.toBeNull();
        expect(select().value).toBe('GB');
        expect(select().getAttribute('aria-label')).toBe('Country calling code');
        expect([...select().options].find((o) => o.value === 'GB')?.textContent).toBe('GB +44');
    });

    it('moves the name to a hidden input so the E.164 value is what is submitted', () => {
        enhancePhoneField(input());

        expect(input().hasAttribute('name')).toBe(false);
        expect(hidden()).not.toBeNull();
        expect(input().id).toBe('client_mobile');
    });

    it('turns a national number typed by the person into E.164 in the hidden input', () => {
        enhancePhoneField(input());

        type('07700 900000');

        expect(hidden().value).toBe('+447700900000');
    });

    it('shows the number in national format when the person leaves the field', () => {
        enhancePhoneField(input());
        type('7700900000');

        leave();

        expect(input().value).toBe('07700 900000');
        expect(hidden().value).toBe('+447700900000');
        expect(feedback()).toBeNull();
    });

    it('shows a red message with an icon for a number that does not parse, and keeps the raw text to be refused', () => {
        enhancePhoneField(input());
        type('abc');

        leave();

        expect(input().classList.contains('is-invalid')).toBe(true);
        expect(input().getAttribute('aria-invalid')).toBe('true');
        expect(feedback()?.textContent).toBe('Enter a valid number.');
        expect(feedback()?.getAttribute('role')).toBe('alert');
        expect(feedback()?.querySelector('i.bi-exclamation-circle-fill')).not.toBeNull();
        expect(hidden().value).toBe('abc');
    });

    it('clears the message once the number is corrected', () => {
        enhancePhoneField(input());
        type('abc');
        leave();

        type('07700 900000');
        leave();

        expect(feedback()).toBeNull();
        expect(input().classList.contains('is-invalid')).toBe(false);
    });

    it('reads the number again for the new country when the drop-down changes', () => {
        enhancePhoneField(input());
        type('612345678');
        expect(hidden().value).toBe('+44612345678');

        select().value = 'FR';
        select().dispatchEvent(new Event('change'));

        expect(hidden().value).toBe('+33612345678');
        expect(feedback()).toBeNull();
    });

    it('clears a red message when a country is chosen for which the number is possible', () => {
        enhancePhoneField(input());
        type('12345');
        leave();
        expect(feedback()).not.toBeNull();

        select().value = 'US';
        type('2125551234');
        select().dispatchEvent(new Event('change'));

        expect(hidden().value).toBe('+12125551234');
        expect(feedback()).toBeNull();
    });

    it('switches the drop-down to the country a typed + number names', () => {
        enhancePhoneField(input());

        type('+33612345678');
        leave();

        expect(select().value).toBe('FR');
        expect(hidden().value).toBe('+33612345678');
    });

    it('updates the placeholder to an example for the country', () => {
        enhancePhoneField(input());
        expect(input().placeholder).toMatch(/^07/);

        select().value = 'FR';
        select().dispatchEvent(new Event('change'));

        expect(input().placeholder).toMatch(/^0[67]/);
    });

    it('submits nothing for an empty field', () => {
        enhancePhoneField(input());

        type('07700 900000');
        type('');
        leave();

        expect(hidden().value).toBe('');
        expect(feedback()).toBeNull();
    });

    it('is safe to call twice on the same input', () => {
        enhancePhoneField(input());
        enhancePhoneField(input());

        expect(document.querySelectorAll('.input-group').length).toBe(1);
        expect(document.querySelectorAll('input[type="hidden"]').length).toBe(1);
    });

    it('does nothing to an input with no name', () => {
        document.body.innerHTML = '<input type="tel" id="x" data-phone-field>';

        enhancePhoneField(document.getElementById('x') as HTMLInputElement);

        expect(document.querySelectorAll('.input-group').length).toBe(0);
    });
});

describe('enhancePhoneField with floating labels (the theme in use)', () => {
    const FLOATING =
        '<form><div class="form-floating mb-3" id="box">' +
        '<input type="tel" id="client_mobile" name="client_mobile" placeholder="Mobile" data-phone-field ' +
        'data-phone-region="GB" data-phone-strict="1" data-phone-msg-invalid="Enter a valid number.">' +
        '<label for="client_mobile">Mobile</label></div></form>';

    it('keeps the input and its label together in a form-floating box inside the input-group, after the drop-down', () => {
        document.body.innerHTML = FLOATING;

        enhancePhoneField(document.getElementById('client_mobile') as HTMLInputElement);

        const group = document.querySelector('.input-group') as HTMLElement;
        const floating = group.querySelector(':scope > .form-floating') as HTMLElement;
        expect(group.firstElementChild?.tagName).toBe('SELECT');
        expect(floating).not.toBeNull();
        expect([...floating.children].map((c) => c.tagName)).toEqual(['INPUT', 'LABEL']);
        expect((floating.querySelector('label') as HTMLLabelElement).htmlFor).toBe('client_mobile');
    });

    it('stops the outer container floating, so the label is not floated a second time', () => {
        document.body.innerHTML = FLOATING;

        enhancePhoneField(document.getElementById('client_mobile') as HTMLInputElement);

        expect(document.getElementById('box')?.classList.contains('form-floating')).toBe(false);
        expect(document.getElementById('box')?.classList.contains('mb-3')).toBe(true);
    });

    it('puts the red message under the whole input-group, not inside the floating box', () => {
        document.body.innerHTML = FLOATING;
        const field = document.getElementById('client_mobile') as HTMLInputElement;
        enhancePhoneField(field);
        field.value = 'abc';

        field.dispatchEvent(new FocusEvent('blur'));

        const message = document.getElementById('client_mobile-phone-feedback') as HTMLElement;
        expect(message.previousElementSibling?.classList.contains('input-group')).toBe(true);
    });

    it('leaves a label that sits above the field where it is', () => {
        document.body.innerHTML = FIELD();

        enhancePhoneField(input());

        const label = document.querySelector('label[for="client_mobile"]') as HTMLElement;
        expect(label.closest('.input-group')).toBeNull();
        expect(document.querySelector('.input-group .form-floating')).toBeNull();
    });
});

describe('the starting country and the row', () => {
    it('starts on the United Kingdom when the form gave no country at all', () => {
        document.body.innerHTML = FIELD().replace('data-phone-region="GB"', 'data-phone-region=""');

        enhancePhoneField(input());

        expect(select().value).toBe('GB');
    });

    it('starts on the form country, which the server takes from the client or the default country setting', () => {
        document.body.innerHTML = FIELD().replace('data-phone-region="GB"', 'data-phone-region="FR"');

        enhancePhoneField(input());

        expect(select().value).toBe('FR');
    });
    it('never lets the row wrap, so the number box cannot drop under the drop-down in a narrow column', () => {
        document.body.innerHTML = FIELD();

        enhancePhoneField(input());

        expect(document.querySelector('.input-group')?.classList.contains('flex-nowrap')).toBe(true);
    });

    it('lays the row out itself, because the app stylesheet makes every .input-group a table, which stacked it', () => {
        document.body.innerHTML = FIELD();

        enhancePhoneField(input());

        const group = document.querySelector('.input-group') as HTMLElement;
        expect(group.style.display).toBe('flex');
        expect(group.style.flexWrap).toBe('nowrap');
        expect(group.style.alignItems).toBe('stretch');
    });

    it('gives the floating box the rest of the row with a basis of zero, so its own width cannot force a wrap', () => {
        document.body.innerHTML =
            '<form><div class="form-floating mb-3"><input type="tel" id="client_mobile" name="client_mobile" ' +
            'data-phone-field data-phone-region="GB"><label for="client_mobile">Mobile</label></div></form>';

        enhancePhoneField(input());

        const floating = document.querySelector('.input-group > .form-floating') as HTMLElement;
        expect(floating.style.flex).toContain('1 1 0');
        expect(floating.style.minWidth).toBe('0px');
    });
});

describe('the drop-down offers the app country list', () => {
    const LIST = JSON.stringify({ GB: 'Vương quốc Anh', FR: 'Pháp', VN: 'Việt Nam', ZZ: 'Not a country', AC: 'Đảo Ascension' });

    it('reads the app list: its countries, sorted by their name in the user language, with the name as a tooltip', () => {
        const choices = countryChoices(LIST);

        expect(choices.map((c) => c.code)).toEqual(['AC', 'FR', 'VN', 'GB'].sort((a, b) => {
            const names: Record<string, string> = { GB: 'Vương quốc Anh', FR: 'Pháp', VN: 'Việt Nam', AC: 'Đảo Ascension' };
            return names[a]!.localeCompare(names[b]!);
        }));
        expect(choices.find((c) => c.code === 'FR')?.name).toBe('Pháp');
    });

    it('leaves out an entry no phone number can be written for', () => {
        expect(countryChoices(LIST).map((c) => c.code)).not.toContain('ZZ');
    });

    it('builds the select from the list the form passed, not from every country', () => {
        document.body.innerHTML = FIELD(`data-phone-countries='${JSON.stringify({ GB: 'United Kingdom', FR: 'France' })}'`);

        enhancePhoneField(input());

        expect([...select().options].map((o) => o.value).sort()).toEqual(['FR', 'GB']);
        expect([...select().options].find((o) => o.value === 'FR')?.title).toBe('France');
        expect([...select().options].find((o) => o.value === 'FR')?.textContent).toBe('FR +33');
    });

    it('falls back to every country the phone data knows when no list is given', () => {
        document.body.innerHTML = FIELD();

        enhancePhoneField(input());

        expect(select().options.length).toBeGreaterThan(200);
    });

    it('falls back to every country when the list is not valid JSON or is empty', () => {
        for (const raw of ['{not json', '[]', '{}', '"text"', 'null']) {
            expect(countryChoices(raw).length).toBeGreaterThan(200);
        }
    });

    it('keeps a country the list does not offer out of the drop-down but still reads a + number for it', () => {
        document.body.innerHTML = FIELD(`data-phone-countries='${JSON.stringify({ GB: 'United Kingdom' })}'`);
        enhancePhoneField(input());

        type('+33612345678');
        leave();

        // FR is not in this list, so the drop-down cannot show it; the number is still read and submitted correctly
        expect(hidden().value).toBe('+33612345678');
    });
});
describe('the drop-down keeps a width of its own', () => {
    it('is not left at the 1% width Bootstrap gives a select in an input-group, which shrank it to a sliver', () => {
        document.body.innerHTML = FIELD();

        enhancePhoneField(input());

        expect(select().style.width).toBe('8.5rem');
        expect(select().style.flex).toContain('0 0 auto');
    });
});

describe('enhancePhoneField with a stored value', () => {
    it('shows a stored E.164 number as the national number on the right country', () => {
        document.body.innerHTML = FIELD('', '+447700900000');

        enhancePhoneField(input());

        expect(select().value).toBe('GB');
        expect(input().value).toBe('07700 900000');
        expect(hidden().value).toBe('+447700900000');
        expect(feedback()).toBeNull();
    });

    it('reads a legacy local number, stored without +, and shows it correctly instead of as invalid', () => {
        // the server shows "+07700900000" to flag it; data-phone-stored carries the number as it is stored
        document.body.innerHTML = FIELD('data-phone-stored="07700900000"', '+07700900000');

        enhancePhoneField(input());

        expect(select().value).toBe('GB');
        expect(input().value).toBe('07700 900000');
        expect(hidden().value).toBe('+447700900000');
        expect(feedback()).toBeNull();
    });

    it('flags a stored number that is not valid straight away and keeps it as stored', () => {
        document.body.innerHTML = FIELD('data-phone-stored="12"', '12');

        enhancePhoneField(input());

        expect(feedback()).not.toBeNull();
        expect(hidden().value).toBe('12');
    });

    it('does not show a red message for a free-format phone, only for a strict mobile', () => {
        document.body.innerHTML = FIELD('', '').replace('data-phone-strict="1"', 'data-phone-strict="0"');
        enhancePhoneField(input());

        type('01632 960123 ext 4');
        leave();

        expect(feedback()).toBeNull();
        expect(hidden().value).toBe('01632 960123 ext 4');
    });
});

describe('initPhoneFields', () => {
    it('enhances every marked input and leaves others alone', () => {
        document.body.innerHTML = FIELD() + '<input id="other" name="other" value="x">';

        initPhoneFields();

        expect(document.querySelectorAll('.input-group').length).toBe(1);
        expect((document.getElementById('other') as HTMLInputElement).name).toBe('other');
    });
});

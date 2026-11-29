import {
    getCountries,
    getCountryCallingCode,
    getExampleNumber,
    parsePhoneNumberFromString,
} from 'libphonenumber-js';
import type { CountryCode } from 'libphonenumber-js';
import mobileExamples from 'libphonenumber-js/examples.mobile.json';

/**
 * The phone field: a country calling-code drop-down in front of the number, so a person types only the national
 * number (07700 900000, or 7700 900000), and the value that is submitted is always E.164 (+447700900000).
 *
 * It enhances the plain `<input type="tel" data-phone-field>` that PhoneField.php renders. Without JavaScript that input
 * still works on its own (a number starting with + and the country code). With it, the input is wrapped in a Bootstrap
 * input-group with the drop-down, the real name moves to a hidden input that carries the E.164 value, and a red message
 * with an icon appears under the field when the number does not parse for the country shown.
 *
 * Data attributes on the input (all written by PhoneField.php, translated there):
 *   data-phone-region          ISO 3166-1 alpha-2 code the drop-down starts on (the form's country), may be empty
 *   data-phone-countries       JSON of the app's own country list for the user's language ({"GB":"United Kingdom",...}), so
 *                              the drop-down matches the form's country select; without it, every country libphonenumber knows
 *   data-phone-strict          "1" when the server requires E.164 (mobile); "0" for a free-format phone
 *   data-phone-stored          the value as stored, without the "+" the server adds to flag a legacy local number
 *   data-phone-msg-invalid     the red message
 *   data-phone-label-code      the drop-down's accessible name
 *   data-phone-placeholder     the placeholder when no example number is known for the country
 */

export interface PhoneComposition {
    /** What is submitted: E.164 when the number is valid, otherwise the text as typed (so the server can refuse it). */
    value: string;
    valid: boolean;
    /** The country the number belongs to: the one it names when it starts with +, else the one given. */
    region: CountryCode | undefined;
    /** The number as it is shown next to the drop-down. */
    national: string;
}

/**
 * Turns what was typed, and the country shown in the drop-down, into the value to submit. An empty field is valid and
 * submits nothing. A number starting with + is read as international whatever country is shown.
 *
 * A number is accepted when it is *possible* for its country (the right length), not only when libphonenumber's number
 * ranges call it valid: the ranges lag new allocations, and they reject the reserved ranges that documentation and test
 * data use (+447700900000 is this app's own placeholder). A possible number is saved as E.164; only text that cannot be
 * a number is kept as typed, for the server to refuse.
 */
export function composePhone(typed: string, region: CountryCode | undefined): PhoneComposition {
    const text = typed.trim();
    if (text === '') {
        return { value: '', valid: true, region, national: '' };
    }
    const parsed = text.startsWith('+')
        ? parsePhoneNumberFromString(text)
        : parsePhoneNumberFromString(text, region);
    // E.164 cannot carry an extension ("ext 4"): such a number is left as typed rather than losing it
    if (parsed?.isPossible() && parsed.ext === undefined) {
        return {
            value: parsed.number,
            valid: true,
            region: parsed.country ?? region,
            national: parsed.formatNational(),
        };
    }
    return { value: text, valid: false, region, national: typed };
}

/** The national format of an example mobile number for the country, for the placeholder; undefined when none is known. */
export function exampleFor(region: CountryCode | undefined): string | undefined {
    if (region === undefined) {
        return undefined;
    }
    return getExampleNumber(region, mobileExamples)?.formatNational();
}

/** The country the drop-down starts on when the form gave none (no client country and no default country setting). */
const FALLBACK_REGION: CountryCode = 'GB';

/**
 * The countries to offer, as code and name: the app's own list when the form passed it (limited to countries a phone number
 * can be written for), else every country libphonenumber knows with the browser's name for it.
 */
export function countryChoices(raw: string | undefined): Array<{ code: CountryCode; name: string | undefined }> {
    const known = new Set<string>(getCountries());
    const fromApp = parseCountryList(raw);
    if (fromApp !== undefined) {
        return Object.entries(fromApp)
            .filter(([code]) => known.has(code))
            .map(([code, name]) => ({ code: code as CountryCode, name }))
            .sort((a, b) => (a.name ?? a.code).localeCompare(b.name ?? b.code));
    }
    const names = (() => {
        try {
            return new Intl.DisplayNames([document.documentElement.lang || 'en'], { type: 'region' });
        } catch {
            return undefined;
        }
    })();
    return [...getCountries()].sort((a, b) => a.localeCompare(b)).map((code) => ({ code, name: names?.of(code) }));
}

function parseCountryList(raw: string | undefined): Record<string, string> | undefined {
    if (raw === undefined || raw === '') {
        return undefined;
    }
    try {
        const parsed: unknown = JSON.parse(raw);
        if (typeof parsed !== 'object' || parsed === null || Array.isArray(parsed)) {
            return undefined;
        }
        const list: Record<string, string> = {};
        for (const [code, name] of Object.entries(parsed)) {
            if (typeof name === 'string' && name !== '') {
                list[code.toUpperCase()] = name;
            }
        }
        return Object.keys(list).length > 0 ? list : undefined;
    } catch {
        return undefined;
    }
}

function asRegion(code: string | undefined): CountryCode | undefined {
    if (code === undefined || code === '') {
        return undefined;
    }
    const upper = code.toUpperCase();
    return (getCountries() as string[]).includes(upper) ? (upper as CountryCode) : undefined;
}

function buildRegionSelect(input: HTMLInputElement, selected: CountryCode | undefined): HTMLSelectElement {
    const select = document.createElement('select');
    select.className = 'form-select';
    // Bootstrap gives a select in an input-group width 1% and lets it grow; it must keep a width of its own
    select.style.flex = '0 0 auto';
    select.style.width = '8.5rem';
    select.id = `${input.id}-region`;
    select.setAttribute('aria-label', input.dataset['phoneLabelCode'] ?? 'Country calling code');
    select.dataset['phoneRegion'] = '1';
    for (const { code, name } of countryChoices(input.dataset['phoneCountries'])) {
        const option = document.createElement('option');
        option.value = code;
        option.textContent = `${code} +${getCountryCallingCode(code)}`;
        if (name !== undefined) {
            option.title = name;
        }
        option.selected = code === selected;
        select.append(option);
    }
    return select;
}

function renderFeedback(input: HTMLInputElement, message: string | null): void {
    const id = `${input.id}-phone-feedback`;
    document.getElementById(id)?.remove();
    input.classList.toggle('is-invalid', message !== null);
    if (message === null) {
        input.removeAttribute('aria-invalid');
        return;
    }
    input.setAttribute('aria-invalid', 'true');
    const line = document.createElement('div');
    line.id = id;
    line.className = 'invalid-feedback d-block';
    line.setAttribute('role', 'alert');
    const icon = document.createElement('i');
    icon.className = 'bi bi-exclamation-circle-fill me-1';
    icon.setAttribute('aria-hidden', 'true');
    line.append(icon, document.createTextNode(message));
    (input.closest('[data-phone-group]') ?? input).after(line);
}

/**
 * Puts the drop-down and the input side by side. With floating labels (the theme in use: a container with form-floating, the
 * input before its label) Bootstrap wants the input-group to hold the drop-down and then a form-floating box with the input
 * and its label, so the label moves in with the input and the container stops floating. Otherwise (a label above the field)
 * the input simply joins the drop-down.
 */
function placeInGroup(group: HTMLElement, select: HTMLSelectElement, input: HTMLInputElement): void {
    const container = input.parentElement;
    const label =
        input.id === ''
            ? null
            : ([...document.querySelectorAll<HTMLLabelElement>('label')].find((l) => l.htmlFor === input.id) ?? null);
    if (container?.classList.contains('form-floating') === true && label !== null) {
        container.classList.remove('form-floating');
        const floating = document.createElement('div');
        floating.className = 'form-floating';
        // take the rest of the row, whatever the input's own width: a basis of 0 means it cannot force a wrap
        floating.style.flex = '1 1 0%';
        floating.style.width = '1%';
        floating.style.minWidth = '0';
        floating.append(input, label);
        group.append(select, floating);
        return;
    }
    group.classList.add('input-group-lg');
    group.append(select, input);
}

/** Wraps one input. Safe to call twice on the same input: the second call does nothing. */
export function enhancePhoneField(input: HTMLInputElement): void {
    if (input.dataset['phoneEnhanced'] === '1' || input.name === '') {
        return;
    }
    input.dataset['phoneEnhanced'] = '1';
    const strict = input.dataset['phoneStrict'] === '1';
    const message = input.dataset['phoneMsgInvalid'] ?? 'Enter a valid phone number.';
    const fallbackPlaceholder = input.dataset['phonePlaceholder'] ?? input.placeholder;
    const defaultRegion = asRegion(input.dataset['phoneRegion']) ?? FALLBACK_REGION;

    // the E.164 value is submitted from a hidden input that takes over the name
    const hidden = document.createElement('input');
    hidden.type = 'hidden';
    hidden.name = input.name;
    input.removeAttribute('name');

    const stored = input.dataset['phoneStored'] ?? input.value;
    const initial = composePhone(stored, defaultRegion);
    const select = buildRegionSelect(input, initial.region ?? defaultRegion);
    const group = document.createElement('div');
    group.className = 'input-group flex-nowrap';
    group.dataset['phoneGroup'] = '1';
    // The app's components.css redefines .input-group as display: table (an old Bootstrap 3 rule loaded after Bootstrap 5's
    // display: flex), which stacks the drop-down above the number. The row is laid out here, inline, so it does not depend on it:
    // one flex row that never wraps, so in a narrow column the number cannot drop under the drop-down.
    group.style.display = 'flex';
    group.style.flexWrap = 'nowrap';
    group.style.alignItems = 'stretch';
    group.style.width = '100%';
    input.before(group);
    placeInGroup(group, select, input);
    group.after(hidden);

    const currentRegion = (): CountryCode | undefined => asRegion(select.value);
    const setPlaceholder = (): void => {
        input.placeholder = exampleFor(currentRegion()) ?? fallbackPlaceholder;
    };
    const sync = (reformat: boolean): PhoneComposition => {
        const result = composePhone(input.value, currentRegion());
        hidden.value = result.value;
        if (result.valid && result.region !== undefined && result.region !== currentRegion()) {
            select.value = result.region;
            setPlaceholder();
        }
        if (reformat && result.valid) {
            input.value = result.national;
        }
        return result;
    };
    const showState = (result: PhoneComposition): void => {
        renderFeedback(input, strict && !result.valid ? message : null);
    };

    // the stored value, split into the drop-down and the national number
    input.value = initial.valid ? initial.national : stored;
    hidden.value = initial.value;
    setPlaceholder();
    if (!initial.valid && stored.trim() !== '') {
        showState(initial);
    }

    input.addEventListener('input', () => {
        sync(false);
        if (input.classList.contains('is-invalid')) {
            showState(composePhone(input.value, currentRegion()));
        }
    });
    input.addEventListener('blur', () => showState(sync(true)));
    select.addEventListener('change', () => {
        setPlaceholder();
        const result = sync(false);
        if (input.value.trim() !== '') {
            showState(result);
        }
    });
    input.form?.addEventListener('submit', () => {
        sync(false);
    });
}

/** Enhances every phone field on the page now, and any added to it later. */
export function initPhoneFields(root: ParentNode = document): void {
    for (const input of root.querySelectorAll<HTMLInputElement>('input[data-phone-field]')) {
        enhancePhoneField(input);
    }
}

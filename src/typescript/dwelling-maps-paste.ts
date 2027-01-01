/**
 * Dwelling form: fill Latitude and Longitude from what Google Maps copies.
 *
 * At a desk, right-click the spot in Google Maps: the first menu item is its
 * coordinates ("51.50001, -0.12000"), and clicking it copies them. Pasting
 * that into the box splits it into the two fields. A Google Maps address
 * works too: the place's pin ("!3d51.5!4d-0.12") if it has one, else the map
 * centre (".../@51.50001,-0.12000,19z"). Anything that is not a real
 * position (out of range, or the 0,0 of "no fix") is refused with a message.
 *
 * The words come from data-* attributes written in the user's language. The
 * listeners are delegated from the document.
 */

export interface Coordinates {
    latitude: number;
    longitude: number;
}

// each pattern captures the latitude, then the longitude: a number of up to three digits
const PLAIN = /^(-?\d{1,3}(?:\.\d+)?)[\s,;]+(-?\d{1,3}(?:\.\d+)?)$/;
const AT_URL = /@(-?\d{1,3}(?:\.\d+)?),(-?\d{1,3}(?:\.\d+)?)/;
const DATA_URL = /!3d(-?\d{1,3}(?:\.\d+)?)!4d(-?\d{1,3}(?:\.\d+)?)/;

/** Six decimal places is about a tenth of a metre, more than a map click can honestly give. */
const round6 = (value: number): number => Math.round(value * 1e6) / 1e6;

function isPosition(latitude: number, longitude: number): boolean {
    const inRange = Math.abs(latitude) <= 90 && Math.abs(longitude) <= 180;
    // exactly 0,0 is what a device reports when it has no fix at all
    return inRange && !(latitude === 0 && longitude === 0);
}

export function parseCoordinates(text: string): Coordinates | null {
    const trimmed = text.trim();
    // in a place link the !3d/!4d pair is the pin and the @ pair only where the map is centred
    const found = PLAIN.exec(trimmed) ?? DATA_URL.exec(trimmed) ?? AT_URL.exec(trimmed);
    if (!found) return null;
    // round first: two tiny values can round to the 0,0 of "no fix"
    const latitude = round6(Number(found[1]));
    const longitude = round6(Number(found[2]));
    if (!isPosition(latitude, longitude)) return null;
    return { latitude, longitude };
}

function setStatus(box: HTMLInputElement, message: string, ok: boolean): void {
    const id = box.dataset['statusTarget'] ?? '';
    const status = id ? document.getElementById(id) : null;
    if (!status) return;
    status.textContent = message;
    status.classList.toggle('text-success', ok);
    status.classList.toggle('text-danger', !ok);
}

function fill(targetId: string | undefined, value: number): void {
    const field = targetId ? document.getElementById(targetId) : null;
    if (!(field instanceof HTMLInputElement)) return;
    field.value = String(value);
    field.dispatchEvent(new Event('input', { bubbles: true }));
}

export function pasteCoordinates(box: HTMLInputElement): void {
    const text = box.value;
    if (text.trim() === '') {
        setStatus(box, '', true);
        return;
    }
    const position = parseCoordinates(text);
    if (!position) {
        setStatus(box, box.dataset['msgBad'] ?? '', false);
        return;
    }
    fill(box.dataset['latitudeTarget'], position.latitude);
    fill(box.dataset['longitudeTarget'], position.longitude);
    setStatus(box, box.dataset['msgDone'] ?? '', true);
}

/**
 * The "Open in Google Maps" link searches for the postcode as it is typed now,
 * not as it was saved, so a new dwelling can use it before it is saved.
 */
export function refreshMapsLink(link: HTMLAnchorElement): void {
    const sourceId = link.dataset['searchFrom'];
    const source = sourceId ? document.getElementById(sourceId) : null;
    const base = link.dataset['searchBase'];
    if (!(source instanceof HTMLInputElement) || !base) return;
    if (link.dataset['hasCoordinates'] === '1') return;
    const postcode = source.value.trim();
    // a cleared postcode must not leave the link on the last search
    const empty = link.dataset['emptyHref'];
    if (postcode === '') {
        if (empty) link.href = empty;
        return;
    }
    link.href = base + encodeURIComponent(postcode);
}

/**
 * Must be called when the DOM is already ready (index.ts handles that timing).
 */
export function initDwellingMapsPaste(): void {
    document.addEventListener('input', (event: Event) => {
        const box = (event.target as HTMLElement | null)?.closest<HTMLInputElement>('input[data-maps-paste]');
        if (box) pasteCoordinates(box);
    });
    document.addEventListener('click', (event: MouseEvent) => {
        const link = (event.target as HTMLElement | null)?.closest<HTMLAnchorElement>('a[data-search-from]');
        if (link) refreshMapsLink(link);
    });
}

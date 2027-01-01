/**
 * HomeCare invoice index, card view: the pull point's GPS button.
 *
 * An admin standing at a pull point taps the button; the phone's position is read and posted to the URL in the
 * button's data-gps-url, where the server checks it (accuracy, range, pull point only) and replaces the Dwelling's
 * coordinates. When the Dwelling already has coordinates (data-has-gps="1") the admin is asked first, with the
 * words in data-gps-confirm: not data-confirm, which data-actions.ts asks on every click, so a cancel there
 * cannot stop this handler and the admin would be asked twice.
 *
 * Every word shown to the admin comes from data-* attributes the server wrote in the user's language.
 * The click handler is delegated from the document, so it keeps working when HTMX swaps the cards in.
 */

interface GpsSaveResponse {
    success: boolean;
    message?: string;
    latitude?: number;
    longitude?: number;
}

export interface GpsDeps {
    geolocation: Pick<Geolocation, 'getCurrentPosition'> | undefined;
    post: (url: string, body: URLSearchParams) => Promise<GpsSaveResponse>;
    confirm: (message: string) => boolean;
}

const DIRECTIONS_URL = 'https://www.google.com/maps/dir/?api=1&destination=';

function setStatus(button: HTMLElement, message: string, ok: boolean): void {
    const status = button.parentElement?.querySelector<HTMLElement>('[data-gps-status]');
    if (!status) return;
    status.textContent = message;
    status.classList.toggle('text-success', ok);
    status.classList.toggle('text-danger', !ok);
    status.classList.toggle('text-secondary', false);
}

function readPosition(geolocation: NonNullable<GpsDeps['geolocation']>): Promise<GeolocationPosition> {
    return new Promise((resolve, reject) => {
        geolocation.getCurrentPosition(resolve, reject, {
            enableHighAccuracy: true,
            timeout: 20000,
            maximumAge: 0,
        });
    });
}

async function postFix(url: string, body: URLSearchParams): Promise<GpsSaveResponse> {
    const response = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: body.toString(),
    });
    if (!response.ok) {
        return { success: false, message: `HTTP ${response.status}` };
    }
    return (await response.json()) as GpsSaveResponse;
}

const defaultDeps = (): GpsDeps => ({
    geolocation: typeof navigator === 'undefined' ? undefined : navigator.geolocation,
    post: postFix,
    confirm: (message: string): boolean => globalThis.confirm(message),
});

function markAsSet(button: HTMLButtonElement, latitude: number, longitude: number): void {
    button.dataset['hasGps'] = '1';
    button.textContent = `🔄 ${button.dataset['labelRefresh'] ?? ''}`;
    // the card's map link now goes to the exact position instead of the address
    const mapLink = button
        .closest('.card')
        ?.querySelector<HTMLAnchorElement>('a[href^="' + DIRECTIONS_URL + '"]');
    if (mapLink) {
        const destination = encodeURIComponent(String(latitude) + ',' + String(longitude));
        mapLink.href = `${DIRECTIONS_URL}${destination}&travelmode=driving`;
    }
}

export async function setDwellingGps(button: HTMLButtonElement, deps: GpsDeps = defaultDeps()): Promise<void> {
    const data = button.dataset;
    if (data['hasGps'] === '1' && !deps.confirm(data['gpsConfirm'] ?? '')) return;
    if (!deps.geolocation) {
        setStatus(button, data['msgUnsupported'] ?? '', false);
        return;
    }

    button.disabled = true;
    setStatus(button, data['msgReading'] ?? '', true);
    try {
        const position = await readPosition(deps.geolocation);
        const body = new URLSearchParams();
        body.append('_csrf', data['csrf'] ?? '');
        body.append('id', data['dwellingId'] ?? '');
        body.append('latitude', String(position.coords.latitude));
        body.append('longitude', String(position.coords.longitude));
        body.append('accuracy', String(position.coords.accuracy));

        let result: GpsSaveResponse;
        try {
            result = await deps.post(data['gpsUrl'] ?? '', body);
        } catch {
            setStatus(button, data['msgNetwork'] ?? '', false);
            return;
        }
        setStatus(button, result.message ?? '', result.success);
        if (result.success && result.latitude !== undefined && result.longitude !== undefined) {
            markAsSet(button, result.latitude, result.longitude);
        }
    } catch (error) {
        const denied = (error as Partial<GeolocationPositionError>).code === 1;
        setStatus(button, (denied ? data['msgDenied'] : data['msgUnavailable']) ?? '', false);
    } finally {
        button.disabled = false;
    }
}

/**
 * Must be called when the DOM is already ready (index.ts handles that timing).
 */
export function initDwellingGps(deps?: GpsDeps): void {
    document.addEventListener('click', (event: MouseEvent) => {
        const button = (event.target as HTMLElement | null)?.closest<HTMLButtonElement>('button[data-dwelling-gps]');
        if (!button || button.disabled) return;
        void setDwellingGps(button, deps);
    });
}

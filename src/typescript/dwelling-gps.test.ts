import { beforeEach, describe, expect, it, vi } from 'vitest';
import { setDwellingGps, type GpsDeps } from './dwelling-gps.js';

const card = (hasGps: boolean): HTMLButtonElement => {
    document.body.innerHTML = `
        <div class="card">
            <a href="https://www.google.com/maps/dir/?api=1&destination=1%20High%20Street&travelmode=driving">map</a>
            <div class="card-footer">
                <button type="button" data-dwelling-gps="1" data-gps-url="/dwelling/set-gps" data-dwelling-id="7"
                    data-csrf="tok" data-has-gps="${hasGps ? '1' : '0'}" data-label-refresh="Refresh GPS"
                    data-gps-confirm="Replace?" data-msg-reading="Reading" data-msg-denied="Denied"
                    data-msg-unavailable="Unavailable" data-msg-unsupported="Unsupported" data-msg-network="Offline">Set GPS</button>
                <span data-gps-status></span>
            </div>
        </div>`;
    return document.querySelector('button')!;
};

const status = (): string => document.querySelector('[data-gps-status]')!.textContent ?? '';

const reading = (accuracy = 8): Pick<Geolocation, 'getCurrentPosition'> => ({
    getCurrentPosition: (ok) =>
        ok({ coords: { latitude: 51.5, longitude: -0.12, accuracy } } as unknown as GeolocationPosition),
});

const deps = (over: Partial<GpsDeps> = {}): GpsDeps => ({
    geolocation: reading(),
    post: vi.fn().mockResolvedValue({ success: true, message: 'Saved', latitude: 51.5, longitude: -0.12 }),
    confirm: vi.fn().mockReturnValue(true),
    ...over,
});

describe('setDwellingGps', () => {
    beforeEach(() => {
        document.body.innerHTML = '';
    });

    it('posts the reading with the csrf token and dwelling id, then shows the server message', async () => {
        const button = card(false);
        const d = deps();

        await setDwellingGps(button, d);

        const [url, body] = (d.post as ReturnType<typeof vi.fn>).mock.calls[0] as [string, URLSearchParams];
        expect(url).toBe('/dwelling/set-gps');
        expect(body.get('_csrf')).toBe('tok');
        expect(body.get('id')).toBe('7');
        expect(body.get('latitude')).toBe('51.5');
        expect(body.get('longitude')).toBe('-0.12');
        expect(body.get('accuracy')).toBe('8');
        expect(status()).toBe('Saved');
        expect(button.disabled).toBe(false);
    });

    it('turns the button into a refresh button and points the map link at the position after a save', async () => {
        const button = card(false);

        await setDwellingGps(button, deps());

        expect(button.dataset['hasGps']).toBe('1');
        expect(button.textContent).toBe('🔄 Refresh GPS');
        const href = document.querySelector('a')!.getAttribute('href')!;
        expect(href).toContain('destination=51.5%2C-0.12');
    });

    it('asks before replacing existing coordinates and does nothing when declined', async () => {
        const button = card(true);
        const d = deps({ confirm: vi.fn().mockReturnValue(false) });

        await setDwellingGps(button, d);

        expect(d.confirm).toHaveBeenCalledWith('Replace?');
        expect(d.post).not.toHaveBeenCalled();
    });

    it('does not ask when there are no coordinates yet', async () => {
        const d = deps();

        await setDwellingGps(card(false), d);

        expect(d.confirm).not.toHaveBeenCalled();
    });

    it('shows the server refusal and keeps the button as a set button', async () => {
        const button = card(false);
        const d = deps({ post: vi.fn().mockResolvedValue({ success: false, message: 'Too inaccurate' }) });

        await setDwellingGps(button, d);

        expect(status()).toBe('Too inaccurate');
        expect(button.dataset['hasGps']).toBe('0');
        expect(button.textContent).toBe('Set GPS');
    });

    it('explains a refused location permission', async () => {
        const button = card(false);
        const denied = {
            getCurrentPosition: (_ok: unknown, fail: (e: unknown) => void) => fail({ code: 1 }),
        } as unknown as Pick<Geolocation, 'getCurrentPosition'>;
        const d = deps({ geolocation: denied });

        await setDwellingGps(button, d);

        expect(status()).toBe('Denied');
        expect(d.post).not.toHaveBeenCalled();
        expect(button.disabled).toBe(false);
    });

    it('explains a position that cannot be read', async () => {
        const unavailable = {
            getCurrentPosition: (_ok: unknown, fail: (e: unknown) => void) => fail({ code: 2 }),
        } as unknown as Pick<Geolocation, 'getCurrentPosition'>;

        await setDwellingGps(card(false), deps({ geolocation: unavailable }));

        expect(status()).toBe('Unavailable');
    });

    it('says so when the browser has no geolocation', async () => {
        const d = deps({ geolocation: undefined });

        await setDwellingGps(card(false), d);

        expect(status()).toBe('Unsupported');
        expect(d.post).not.toHaveBeenCalled();
    });

    it('says so when the save cannot reach the server', async () => {
        const d = deps({ post: vi.fn().mockRejectedValue(new Error('offline')) });

        await setDwellingGps(card(false), d);

        expect(status()).toBe('Offline');
    });
});

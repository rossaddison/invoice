import { afterEach, describe, expect, it, vi } from 'vitest';
import { getJson } from './utils.js';

function reply(status: number, body: string): Response {
    return new Response(body, { status });
}

describe('getJson refusal', () => {
    afterEach(() => {
        vi.restoreAllMocks();
    });

    it('shows the server message of a 409 before it throws', async () => {
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue(
            reply(409, '{"error":"Use a separate database"}'),
        ));
        const alertSpy = vi.spyOn(globalThis, 'alert').mockImplementation(() => {});

        await expect(getJson('/quote/add')).rejects.toThrow('409');
        expect(alertSpy).toHaveBeenCalledWith('Use a separate database');
    });

    it('stays quiet for other failures', async () => {
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue(reply(500, 'oops')));
        const alertSpy = vi.spyOn(globalThis, 'alert').mockImplementation(() => {});

        await expect(getJson('/quote/add')).rejects.toThrow('500');
        expect(alertSpy).not.toHaveBeenCalled();
    });

    it('stays quiet for a 409 that is not JSON', async () => {
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue(reply(409, 'conflict')));
        const alertSpy = vi.spyOn(globalThis, 'alert').mockImplementation(() => {});

        await expect(getJson('/quote/add')).rejects.toThrow('409');
        expect(alertSpy).not.toHaveBeenCalled();
    });
});

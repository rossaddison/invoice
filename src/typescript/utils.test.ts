import { afterEach, describe, expect, it, vi } from 'vitest';
import { getJson, RefusalError } from './utils.js';

function reply(status: number, body: string): Response {
    return new Response(body, { status });
}

describe('getJson refusal', () => {
    afterEach(() => {
        vi.restoreAllMocks();
    });

    it('throws the server message of a 409 as a RefusalError', async () => {
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue(
            reply(409, '{"error":"Use a separate database"}'),
        ));
        const alertSpy = vi.spyOn(globalThis, 'alert').mockImplementation(() => {});

        const failure = await getJson('/quote/add').catch((e: unknown) => e);
        expect(failure).toBeInstanceOf(RefusalError);
        expect((failure as Error).message).toBe('Use a separate database');
        expect(alertSpy).not.toHaveBeenCalled();
    });

    it('stays quiet for other failures', async () => {
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue(reply(500, 'oops')));
        const alertSpy = vi.spyOn(globalThis, 'alert').mockImplementation(() => {});

        const failure = await getJson('/quote/add').catch((e: unknown) => e);
        expect(failure).not.toBeInstanceOf(RefusalError);
        expect((failure as Error).message).toContain('500');
        expect(alertSpy).not.toHaveBeenCalled();
    });

    it('stays quiet for a 409 that is not JSON', async () => {
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue(reply(409, 'conflict')));
        const alertSpy = vi.spyOn(globalThis, 'alert').mockImplementation(() => {});

        const failure = await getJson('/quote/add').catch((e: unknown) => e);
        expect(failure).not.toBeInstanceOf(RefusalError);
        expect(alertSpy).not.toHaveBeenCalled();
    });
});

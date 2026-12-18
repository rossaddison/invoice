import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { initMobilePreview, MobilePreviewToggle } from './mobile-preview-toggle.js';

const MOBILE_TEXT = '📱 Mobile Preview';
const DESKTOP_TEXT = '🖥️ Close Preview';
const COLLAPSED_KEY = 'mp-collapsed';

function button(selector: string): HTMLButtonElement {
    const found = document.querySelector<HTMLButtonElement>(selector);
    if (found === null) throw new Error('Missing element ' + selector);
    return found;
}

function toggleBtn(): HTMLButtonElement {
    return button('.mp-btn');
}

function sideTab(): HTMLButtonElement {
    return button('.mp-side-tab');
}

function dismissBtn(): HTMLButtonElement {
    return button('.mp-dismiss');
}

function setWindowName(name: string): void {
    (globalThis as unknown as { name: string }).name = name;
}

function markStaff(): void {
    document.body.dataset['mobilePreview'] = '1';
}

function stubScreenWidth(phone: boolean): void {
    vi.stubGlobal('matchMedia', (query: string) => ({
        matches: phone,
        media: query,
        addEventListener: vi.fn(),
    }));
}

/** A matchMedia whose answer can change later, like a resized window. */
function stubResizableWidth(phone: boolean): (nowPhone: boolean) => void {
    const listeners: (() => void)[] = [];
    const list = {
        matches: phone,
        addEventListener: (_type: string, fn: () => void): void => {
            listeners.push(fn);
        },
    };
    vi.stubGlobal('matchMedia', () => list);
    return (nowPhone: boolean): void => {
        list.matches = nowPhone;
        listeners.forEach((fn) => {
            fn();
        });
    };
}

describe('MobilePreviewToggle', () => {
    let mockWin: { closed: boolean; close: ReturnType<typeof vi.fn> };

    beforeEach(() => {
        vi.useFakeTimers();
        mockWin = { closed: false, close: vi.fn() };
        vi.spyOn(globalThis, 'open').mockReturnValue(mockWin as unknown as WindowProxy);
    });

    afterEach(() => {
        vi.clearAllTimers();
        vi.useRealTimers();
        vi.restoreAllMocks();
        vi.unstubAllGlobals();
        globalThis.localStorage.clear();
        setWindowName('');
        document.body.innerHTML = '';
        document.body.removeAttribute('data-mobile-preview');
        document.head.innerHTML = '';
    });

    it('renders a toggle button and side tab, and injects mp-styles once', () => {
        new MobilePreviewToggle();
        new MobilePreviewToggle();

        expect(toggleBtn()).not.toBeNull();
        expect(sideTab()).not.toBeNull();
        expect(document.querySelectorAll('#mp-styles')).toHaveLength(1);
        expect(toggleBtn().querySelector('span')?.textContent).toBe(MOBILE_TEXT);
        expect(dismissBtn()).not.toBeNull();
    });

    it('opens a 390px-wide popup window on click', () => {
        new MobilePreviewToggle();
        toggleBtn().click();

        expect(globalThis.open).toHaveBeenCalledWith(
            globalThis.location.href,
            'mp-preview',
            expect.stringContaining('width=390'),
        );
        expect(toggleBtn().classList.contains('mp-on')).toBe(true);
        expect(toggleBtn().querySelector('span')?.textContent).toBe(DESKTOP_TEXT);
    });

    it('leaves the button in its off state when the popup is blocked', () => {
        vi.spyOn(globalThis, 'open').mockReturnValue(null);
        new MobilePreviewToggle();
        toggleBtn().click();

        expect(toggleBtn().classList.contains('mp-on')).toBe(false);
        expect(toggleBtn().querySelector('span')?.textContent).toBe(MOBILE_TEXT);
    });

    it('closes the popup and resets the label on the second click', () => {
        new MobilePreviewToggle();
        toggleBtn().click();
        toggleBtn().click();

        expect(mockWin.close).toHaveBeenCalledOnce();
        expect(toggleBtn().classList.contains('mp-on')).toBe(false);
        expect(toggleBtn().querySelector('span')?.textContent).toBe(MOBILE_TEXT);
    });

    it('does not close a popup the user already closed', () => {
        new MobilePreviewToggle();
        toggleBtn().click();
        mockWin.closed = true;
        toggleBtn().click();

        expect(mockWin.close).not.toHaveBeenCalled();
    });

    it('collapses to the side tab, deactivating first, and restores', () => {
        new MobilePreviewToggle();
        toggleBtn().click();
        dismissBtn().click();

        expect(toggleBtn().classList.contains('mp-on')).toBe(false);
        expect(toggleBtn().style.display).toBe('none');
        expect(sideTab().classList.contains('mp-visible')).toBe(true);

        sideTab().click();

        expect(toggleBtn().style.display).toBe('');
        expect(sideTab().classList.contains('mp-visible')).toBe(false);
    });

    it('resets its state when the popup is closed from the popup itself', () => {
        new MobilePreviewToggle();
        toggleBtn().click();
        mockWin.closed = true;
        vi.advanceTimersByTime(800);

        expect(toggleBtn().classList.contains('mp-on')).toBe(false);
        expect(toggleBtn().querySelector('span')?.textContent).toBe(MOBILE_TEXT);
    });

    it('does nothing on the poll when it was never activated', () => {
        new MobilePreviewToggle();
        vi.advanceTimersByTime(800);

        expect(toggleBtn().classList.contains('mp-on')).toBe(false);
    });

    describe('collapsed state follows the staff member from page to page', () => {
        it('remembers a collapse', () => {
            new MobilePreviewToggle();
            dismissBtn().click();

            expect(globalThis.localStorage.getItem(COLLAPSED_KEY)).toBe('1');
        });

        it('forgets it again on restore', () => {
            new MobilePreviewToggle();
            dismissBtn().click();
            sideTab().click();

            expect(globalThis.localStorage.getItem(COLLAPSED_KEY)).toBeNull();
        });

        it('starts collapsed on the next page', () => {
            globalThis.localStorage.setItem(COLLAPSED_KEY, '1');
            new MobilePreviewToggle();

            expect(toggleBtn().style.display).toBe('none');
            expect(sideTab().classList.contains('mp-visible')).toBe(true);
        });

        it('still works when storage is blocked', () => {
            vi.spyOn(Storage.prototype, 'getItem').mockImplementation(() => {
                throw new Error('blocked');
            });
            vi.spyOn(Storage.prototype, 'setItem').mockImplementation(() => {
                throw new Error('blocked');
            });

            expect(() => new MobilePreviewToggle()).not.toThrow();
            expect(() => {
                dismissBtn().click();
            }).not.toThrow();
            expect(toggleBtn().style.display).toBe('none');
        });
    });
});

describe('initMobilePreview', () => {
    afterEach(() => {
        vi.unstubAllGlobals();
        setWindowName('');
        document.body.innerHTML = '';
        document.body.removeAttribute('data-mobile-preview');
        document.head.innerHTML = '';
        globalThis.localStorage.clear();
        vi.clearAllTimers();
    });

    it('starts the button for staff on a desktop-width page', () => {
        markStaff();
        stubScreenWidth(false);

        initMobilePreview();

        expect(document.querySelectorAll('.mp-btn')).toHaveLength(1);
    });

    it('removes the button when the window narrows to phone width', () => {
        markStaff();
        const resize = stubResizableWidth(false);
        initMobilePreview();
        expect(document.querySelectorAll('.mp-btn')).toHaveLength(1);

        resize(true);

        expect(document.querySelector('.mp-btn')).toBeNull();
        expect(document.querySelector('.mp-side-tab')).toBeNull();
    });

    it('brings the button back when the window widens again', () => {
        markStaff();
        const resize = stubResizableWidth(true);
        initMobilePreview();
        expect(document.querySelector('.mp-btn')).toBeNull();

        resize(false);
        expect(document.querySelectorAll('.mp-btn')).toHaveLength(1);

        resize(false);
        expect(document.querySelectorAll('.mp-btn')).toHaveLength(1);
    });

    it('starts it where matchMedia does not exist at all', () => {
        markStaff();
        vi.stubGlobal('matchMedia', undefined);

        initMobilePreview();

        expect(document.querySelectorAll('.mp-btn')).toHaveLength(1);
    });

    it('shows nothing to anyone who is not staff', () => {
        stubScreenWidth(false);

        initMobilePreview();

        expect(document.querySelector('.mp-btn')).toBeNull();
    });

    it('shows nothing when the flag is anything but 1', () => {
        document.body.dataset['mobilePreview'] = '0';
        stubScreenWidth(false);

        initMobilePreview();

        expect(document.querySelector('.mp-btn')).toBeNull();
    });

    it('shows nothing inside the preview popup itself', () => {
        markStaff();
        stubScreenWidth(false);
        setWindowName('mp-preview');

        initMobilePreview();

        expect(document.querySelector('.mp-btn')).toBeNull();
    });

    it('shows nothing on a phone-width screen', () => {
        markStaff();
        stubScreenWidth(true);

        initMobilePreview();

        expect(document.querySelector('.mp-btn')).toBeNull();
    });

    it('asks for the md breakpoint', () => {
        markStaff();
        const matchMedia = vi.fn().mockReturnValue({
            matches: false,
            addEventListener: vi.fn(),
        });
        vi.stubGlobal('matchMedia', matchMedia);

        initMobilePreview();

        expect(matchMedia).toHaveBeenCalledWith('(max-width: 767.98px)');
    });

    it('never adds a second button on repeat calls', () => {
        markStaff();
        stubScreenWidth(false);

        initMobilePreview();
        initMobilePreview();

        expect(document.querySelectorAll('.mp-btn')).toHaveLength(1);
    });
});

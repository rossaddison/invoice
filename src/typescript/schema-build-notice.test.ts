import { afterEach, beforeEach, describe, expect, it } from 'vitest';
import {
    hideSchemaBuildOverlay,
    initSchemaBuildNotice,
    showSchemaBuildOverlay,
} from './schema-build-notice.js';

const OVERLAY = 'schema-build-overlay';

function page(body: string): void {
    const parsed = new DOMParser().parseFromString(body, 'text/html');
    document.body.replaceChildren(...Array.from(parsed.body.childNodes));
}

const NOTICE = '<div id="schema-build-notice" data-loading-text="Building, wait"></div>';

function clickOn(el: Element, init: MouseEventInit = {}): MouseEvent {
    const event = new MouseEvent('click', { bubbles: true, cancelable: true, button: 0, ...init });
    const stop = (e: Event): void => { e.preventDefault(); };
    document.addEventListener('click', stop, { once: true });
    el.dispatchEvent(event);
    document.removeEventListener('click', stop);
    return event;
}

describe('schema build overlay', () => {
    beforeEach(() => { document.body.innerHTML = ''; });
    afterEach(() => { document.body.innerHTML = ''; });

    it('shows the text once and can be hidden', () => {
        showSchemaBuildOverlay('Please wait');
        showSchemaBuildOverlay('Please wait');
        expect(document.querySelectorAll(`#${OVERLAY}`).length).toBe(1);
        expect(document.getElementById(OVERLAY)?.textContent).toBe('Please wait');
        hideSchemaBuildOverlay();
        expect(document.getElementById(OVERLAY)).toBeNull();
    });
});

describe('initSchemaBuildNotice', () => {
    it('does nothing on a page without the notice', () => {
        page('<a id="l" href="/x">x</a>');
        initSchemaBuildNotice();
        clickOn(document.getElementById('l') as Element);
        expect(document.getElementById(OVERLAY)).toBeNull();
    });

    it('covers the page when a same-site link is followed', () => {
        page(`${NOTICE}<a id="l" href="/invoice/inv"><span id="s">x</span></a>`);
        initSchemaBuildNotice();
        clickOn(document.getElementById('s') as Element);
        expect(document.getElementById(OVERLAY)?.textContent).toBe('Building, wait');
    });

    it.each([
        ['an in-page anchor', '<a id="l" href="#top">x</a>'],
        ['a new tab', '<a id="l" href="/x" target="_blank">x</a>'],
        ['another site', '<a id="l" href="https://other.example.test/x">x</a>'],
        ['a download', '<a id="l" href="/x.pdf" download>x</a>'],
    ])('leaves %s alone', (_name, link) => {
        page(`${NOTICE}${link}`);
        hideSchemaBuildOverlay();
        initSchemaBuildNotice();
        clickOn(document.getElementById('l') as Element);
        expect(document.getElementById(OVERLAY)).toBeNull();
    });

    it('leaves a modified click alone', () => {
        page(`${NOTICE}<a id="l" href="/x">x</a>`);
        hideSchemaBuildOverlay();
        initSchemaBuildNotice();
        clickOn(document.getElementById('l') as Element, { ctrlKey: true });
        expect(document.getElementById(OVERLAY)).toBeNull();
    });

    it('covers the page on a form submit but not for a new tab', () => {
        page(`${NOTICE}<form id="f"></form><form id="g" target="_blank"></form>`);
        hideSchemaBuildOverlay();
        initSchemaBuildNotice();
        document.getElementById('g')?.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
        expect(document.getElementById(OVERLAY)).toBeNull();
        document.getElementById('f')?.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
        expect(document.getElementById(OVERLAY)).not.toBeNull();
    });

    it('removes the overlay when the page is shown again from the cache', () => {
        page(NOTICE);
        initSchemaBuildNotice();
        showSchemaBuildOverlay('x');
        window.dispatchEvent(new Event('pageshow'));
        expect(document.getElementById(OVERLAY)).toBeNull();
    });
});

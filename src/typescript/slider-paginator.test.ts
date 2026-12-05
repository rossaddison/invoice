import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

/**
 * The module keeps one "started" flag, so each test loads a fresh copy of it (vi.resetModules) and a fresh document;
 * otherwise listeners from an earlier test, on an earlier document, would answer for this one.
 */
async function load(): Promise<typeof import('./slider-paginator.js')> {
    vi.resetModules();
    return import('./slider-paginator.js');
}

/** The module listens on document, which outlives a test, so what it adds is taken off again after each test. */
const added: Array<[string, EventListenerOrEventListenerObject]> = [];
const realAdd = document.addEventListener.bind(document);

function trackListeners(): void {
    vi.spyOn(document, 'addEventListener').mockImplementation((type, listener, options) => {
        added.push([type, listener as EventListenerOrEventListenerObject]);
        realAdd(type, listener, options);
    });
}

function removeTrackedListeners(): void {
    for (const [type, listener] of added.splice(0)) {
        document.removeEventListener(type, listener);
    }
}

function paginationSlider(value = '3', attributes: Record<string, string> = {}): HTMLInputElement {
    document.body.innerHTML = '<nav><input type="range" id="s" min="1" max="6" step="1"><output></output></nav>';
    const slider = document.getElementById('s') as HTMLInputElement;
    slider.setAttribute('data-yii-dataview-pagination-slider', '');
    slider.dataset.urlPattern = '/inv/index?page=YII-DATAVIEW-PAGE-PLACEHOLDER';
    slider.dataset.firstPageUrl = '/inv/index';
    for (const [name, v] of Object.entries(attributes)) {
        slider.setAttribute(name, v);
    }
    slider.value = value;
    return slider;
}

function pageSizeSlider(position = '3', attributes: Record<string, string> = {}): HTMLInputElement {
    document.body.innerHTML = '<div><input type="range" id="z" min="0" max="6" step="1"><output></output></div>';
    const slider = document.getElementById('z') as HTMLInputElement;
    slider.setAttribute('data-yii-dataview-page-size-slider', '');
    slider.dataset.pageSizes = '1,3,5,25,50,100,250';
    slider.dataset.defaultPageSize = '25';
    slider.dataset.defaultUrl = '/inv/index?sort=-id';
    slider.dataset.urlPattern = '/inv/index?pagesize=YII-DATAVIEW-PAGE-SIZE-PLACEHOLDER';
    for (const [name, v] of Object.entries(attributes)) {
        slider.setAttribute(name, v);
    }
    slider.value = position;
    return slider;
}

function fire(slider: HTMLElement, type: 'input' | 'change'): void {
    slider.dispatchEvent(new Event(type, { bubbles: true }));
}

describe('slider-paginator', () => {
    beforeEach(() => {
        document.body.innerHTML = '';
        trackListeners();
    });

    afterEach(() => {
        removeTrackedListeners();
        vi.restoreAllMocks();
        vi.unstubAllGlobals();
    });

    describe('pageUrl', () => {
        it('puts the page number into the pattern', async () => {
            const { pageUrl } = await load();
            expect(pageUrl(paginationSlider('4'))).toBe('/inv/index?page=4');
        });

        it('uses the first page URL for page 1, not a pattern with 1 in it', async () => {
            const { pageUrl } = await load();
            expect(pageUrl(paginationSlider('1'))).toBe('/inv/index');
        });
    });

    describe('chosenPageSize', () => {
        it('reads the size at the slider position, not the position itself', async () => {
            const { chosenPageSize } = await load();
            expect(chosenPageSize(pageSizeSlider('0'))).toBe('1');
            expect(chosenPageSize(pageSizeSlider('3'))).toBe('25');
            expect(chosenPageSize(pageSizeSlider('6'))).toBe('250');
        });
    });

    describe('pageSizeUrl', () => {
        it('uses the pattern for a size other than the default', async () => {
            const { pageSizeUrl } = await load();
            expect(pageSizeUrl(pageSizeSlider('4'))).toBe('/inv/index?pagesize=50');
        });

        it('uses the default URL for the default size', async () => {
            const { pageSizeUrl } = await load();
            expect(pageSizeUrl(pageSizeSlider('3'))).toBe('/inv/index?sort=-id');
        });

        it('calls the saved-preference template when there is one, then returns to the list', async () => {
            const { pageSizeUrl } = await load();
            const slider = pageSizeSlider('5', { 'data-listlimit-url': '/setting/listlimit/7/__SIZE__/inv' });
            expect(pageSizeUrl(slider)).toBe(
                '/setting/listlimit/7/100/inv?redirect=' + encodeURIComponent('/inv/index?sort=-id'),
            );
        });

        it('calls the saved-preference template even for the default size, which must be saved too', async () => {
            const { pageSizeUrl } = await load();
            const slider = pageSizeSlider('3', { 'data-listlimit-url': '/setting/listlimit/7/__SIZE__/inv' });
            expect(pageSizeUrl(slider)).toContain('/setting/listlimit/7/25/inv');
        });

        it('leaves out the redirect when there is no default URL', async () => {
            const { pageSizeUrl } = await load();
            const slider = pageSizeSlider('5', { 'data-listlimit-url': '/setting/listlimit/7/__SIZE__/inv' });
            delete slider.dataset.defaultUrl;
            expect(pageSizeUrl(slider)).toBe('/setting/listlimit/7/100/inv');
        });
    });

    describe('while dragging', () => {
        it('shows the page and the total beside a pagination slider and requests nothing', async () => {
            const { initSliderPaginator, navigation } = await load();
            const go = vi.spyOn(navigation, 'go').mockImplementation(() => {});
            initSliderPaginator();
            const slider = paginationSlider('5');

            fire(slider, 'input');

            expect((slider.nextElementSibling as HTMLOutputElement).value).toBe('5 / 6');
            expect(go).not.toHaveBeenCalled();
        });

        it('shows the size, not the position, beside a page size slider and requests nothing', async () => {
            const { initSliderPaginator, navigation } = await load();
            const go = vi.spyOn(navigation, 'go').mockImplementation(() => {});
            initSliderPaginator();
            const slider = pageSizeSlider('6');

            fire(slider, 'input');

            expect((slider.nextElementSibling as HTMLOutputElement).value).toBe('250');
            expect(go).not.toHaveBeenCalled();
        });

        it('ignores an input event from anything that is not one of the sliders', async () => {
            const { initSliderPaginator, navigation } = await load();
            const go = vi.spyOn(navigation, 'go').mockImplementation(() => {});
            initSliderPaginator();
            document.body.innerHTML = '<input id="plain" type="range"><output>keep</output>';
            const plain = document.getElementById('plain') as HTMLInputElement;

            fire(plain, 'input');
            fire(plain, 'change');

            expect((plain.nextElementSibling as HTMLOutputElement).value).toBe('keep');
            expect(go).not.toHaveBeenCalled();
        });
    });

    describe('on release', () => {
        it('loads the chosen page', async () => {
            const { initSliderPaginator, navigation } = await load();
            const go = vi.spyOn(navigation, 'go').mockImplementation(() => {});
            initSliderPaginator();

            fire(paginationSlider('4'), 'change');

            expect(go).toHaveBeenCalledExactlyOnceWith('/inv/index?page=4');
        });

        it('loads the first page URL when the thumb is put back to page 1', async () => {
            const { initSliderPaginator, navigation } = await load();
            const go = vi.spyOn(navigation, 'go').mockImplementation(() => {});
            initSliderPaginator();

            fire(paginationSlider('1'), 'change');

            expect(go).toHaveBeenCalledExactlyOnceWith('/inv/index');
        });

        it('swaps the list in place with htmx when the slider names its target', async () => {
            const { initSliderPaginator, navigation } = await load();
            const go = vi.spyOn(navigation, 'go').mockImplementation(() => {});
            const ajax = vi.fn().mockResolvedValue(undefined);
            vi.stubGlobal('htmx', { ajax });
            const replaceState = vi.spyOn(globalThis.history, 'replaceState');
            initSliderPaginator();
            const slider = paginationSlider('4', { 'data-hx-target': '#list' });
            document.body.insertAdjacentHTML('beforeend', '<div id="list"></div>');

            fire(slider, 'change');

            expect(ajax).toHaveBeenCalledExactlyOnceWith('get', '/inv/index?page=4', {
                target: '#list',
                swap: 'outerHTML',
            });
            expect(replaceState).toHaveBeenCalledWith(null, '', '/inv/index?page=4');
            expect(go).not.toHaveBeenCalled();
        });

        it('loads the page normally when the named target is not on the page', async () => {
            const { initSliderPaginator, navigation } = await load();
            const go = vi.spyOn(navigation, 'go').mockImplementation(() => {});
            const ajax = vi.fn();
            vi.stubGlobal('htmx', { ajax });
            initSliderPaginator();

            fire(paginationSlider('4', { 'data-hx-target': '#gone' }), 'change');

            expect(ajax).not.toHaveBeenCalled();
            expect(go).toHaveBeenCalledExactlyOnceWith('/inv/index?page=4');
        });

        it('goes to the page size URL', async () => {
            const { initSliderPaginator, navigation } = await load();
            const go = vi.spyOn(navigation, 'go').mockImplementation(() => {});
            initSliderPaginator();

            fire(pageSizeSlider('4'), 'change');

            expect(go).toHaveBeenCalledExactlyOnceWith('/inv/index?pagesize=50');
        });
    });

    describe('the page number on the thumb', () => {
        const label = (): HTMLElement | null => document.querySelector('.invs-pager-thumb');

        it('puts a label before the slider, holding the current page, out of the way of assistive technology', async () => {
            const { syncThumb } = await load();
            const slider = paginationSlider('3');

            syncThumb(slider);

            expect(label()?.textContent).toBe('3');
            expect(label()?.getAttribute('aria-hidden')).toBe('true');
            expect(slider.previousElementSibling).toBe(label());
            // the slider's next sibling must still be its read-out
            expect(slider.nextElementSibling?.tagName).toBe('OUTPUT');
        });

        it('says how far along the track the thumb is, from 0 at the first page to 1 at the last', async () => {
            const { syncThumb } = await load();
            const slider = paginationSlider('1');
            const bar = slider.parentElement as HTMLElement;

            syncThumb(slider);
            expect(bar.style.getPropertyValue('--thumb-position')).toBe('0');
            slider.value = '6';
            syncThumb(slider);
            expect(bar.style.getPropertyValue('--thumb-position')).toBe('1');
            slider.value = '3';
            syncThumb(slider);
            expect(bar.style.getPropertyValue('--thumb-position')).toBe('0.4');
        });

        it('makes one label however many times it is synced, and records the number of digits', async () => {
            const { syncThumb } = await load();
            const slider = paginationSlider('12', { max: '250' });

            syncThumb(slider);
            syncThumb(slider);

            expect(document.querySelectorAll('.invs-pager-thumb')).toHaveLength(1);
            expect(label()?.dataset.length).toBe('2');
        });

        it('sits at the start when there is only one page', async () => {
            const { syncThumb } = await load();
            const slider = paginationSlider('1', { max: '1' });

            syncThumb(slider);

            expect((slider.parentElement as HTMLElement).style.getPropertyValue('--thumb-position')).toBe('0');
        });

        it('follows the thumb while it is dragged', async () => {
            const { initSliderPaginator } = await load();
            const slider = paginationSlider('1');
            initSliderPaginator();

            slider.value = '5';
            fire(slider, 'input');

            expect(label()?.textContent).toBe('5');
            expect((slider.parentElement as HTMLElement).style.getPropertyValue('--thumb-position')).toBe('0.8');
        });

        it('is on the list as first drawn, and on the list htmx swaps in', async () => {
            const { initSliderPaginator } = await load();
            paginationSlider('2');
            initSliderPaginator();
            expect(label()?.textContent).toBe('2');

            // htmx replaces the list: the new slider has no label until the script has been through it again
            paginationSlider('4');
            expect(label()).toBeNull();
            document.dispatchEvent(new Event('htmx:afterSwap'));

            expect(label()?.textContent).toBe('4');
        });

        it('is not put on the page size slider', async () => {
            const { initSliderPaginator } = await load();
            const slider = pageSizeSlider('3');
            initSliderPaginator();

            fire(slider, 'input');

            expect(label()).toBeNull();
        });
    });

    describe('a plain range input with a read-out', () => {
        it('shows its value beside it while it moves, and goes nowhere', async () => {
            const { initSliderPaginator, navigation } = await load();
            const go = vi.spyOn(navigation, 'go').mockImplementation(() => {});
            initSliderPaginator();
            document.body.innerHTML =
                '<div><input type="range" min="20" max="48" value="20" data-range-output="true"><output>20</output></div>';
            const range = document.querySelector('input') as HTMLInputElement;
            range.value = '36';

            fire(range, 'input');
            fire(range, 'change');

            expect((document.querySelector('output') as HTMLOutputElement).value).toBe('36');
            expect(go).not.toHaveBeenCalled();
        });
    });

    describe('initSliderPaginator', () => {
        it('listens once however many times it is called', async () => {
            const { initSliderPaginator, navigation } = await load();
            const go = vi.spyOn(navigation, 'go').mockImplementation(() => {});
            initSliderPaginator();
            initSliderPaginator();
            initSliderPaginator();

            fire(paginationSlider('2'), 'change');

            expect(go).toHaveBeenCalledTimes(1);
        });

        it('keeps working for sliders put on the page after it started, as htmx does', async () => {
            const { initSliderPaginator, navigation } = await load();
            const go = vi.spyOn(navigation, 'go').mockImplementation(() => {});
            initSliderPaginator();
            document.body.innerHTML = '';

            fire(paginationSlider('3'), 'change');

            expect(go).toHaveBeenCalledWith('/inv/index?page=3');
        });
    });
});

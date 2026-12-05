/**
 * Delegated handlers for the two sliders in App\Widget\DataView: SliderPagination (the page) and SliderPageSize (the
 * number of rows per page). The widgets render a marker attribute instead of an inline `oninput`/`onchange` when
 * useInlineJs(false) is set, because the content security policy's script-src is 'self'. The logic here must stay
 * equivalent to the inline handlers in those two PHP classes.
 *
 * While the thumb is dragged only the read-out beside it changes. Nothing is requested until the user lets go, which is
 * when the browser fires `change`: one drag, one request.
 */

const PAGINATION_SLIDER = '[data-yii-dataview-pagination-slider]';
const PAGE_SIZE_SLIDER = '[data-yii-dataview-page-size-slider]';
const RANGE_WITH_OUTPUT = 'input[type="range"][data-range-output]';

/** Same placeholders as PaginationContext::URL_PLACEHOLDER and PageSizeContext::URL_PLACEHOLDER. */
const PAGE_PLACEHOLDER = 'YII-DATAVIEW-PAGE-PLACEHOLDER';
const PAGE_SIZE_PLACEHOLDER = 'YII-DATAVIEW-PAGE-SIZE-PLACEHOLDER';

/** The marker an app puts in a `data-listlimit-url` template where the chosen size goes. */
const LIST_LIMIT_SIZE_PLACEHOLDER = '__SIZE__';

/** Where to go: replaceable so a test need not touch location, which jsdom does not let a test redefine. */
export const navigation = {
    go(url: string): void {
        globalThis.location.assign(url);
    },
};

/** The page chosen with a pagination slider is the first page's own URL, else the pattern with the number put in. */
export function pageUrl(slider: HTMLInputElement): string {
    const first = slider.dataset.firstPageUrl ?? '';
    const pattern = slider.dataset.urlPattern ?? '';
    return slider.value === '1' ? first : pattern.replace(PAGE_PLACEHOLDER, encodeURIComponent(slider.value));
}

/** A page size slider steps over a list of sizes: its value is a position in that list, not a size. */
export function chosenPageSize(slider: HTMLInputElement): string {
    const sizes = (slider.dataset.pageSizes ?? '').split(',');
    return sizes[Number(slider.value)] ?? '';
}

/**
 * Where the chosen page size goes. An app that keeps the size as a saved preference gives a `data-listlimit-url`
 * template, which is called with the size and then sent back to `data-default-url` (the list as it is now, from the first
 * page). Without one the size is a query parameter, exactly as the upstream select does it.
 */
export function pageSizeUrl(slider: HTMLInputElement): string {
    const size = chosenPageSize(slider);
    const defaultUrl = slider.dataset.defaultUrl ?? '';
    const listLimitUrl = slider.dataset.listlimitUrl;
    if (listLimitUrl) {
        const url = listLimitUrl.replace(LIST_LIMIT_SIZE_PLACEHOLDER, encodeURIComponent(size));
        return defaultUrl ? `${url}?redirect=${encodeURIComponent(defaultUrl)}` : url;
    }
    return size === slider.dataset.defaultPageSize
        ? defaultUrl
        : (slider.dataset.urlPattern ?? '').replace(PAGE_SIZE_PLACEHOLDER, encodeURIComponent(size));
}

function updateReadout(slider: HTMLInputElement, text: string): void {
    const output = slider.nextElementSibling;
    if (output instanceof HTMLOutputElement) {
        output.value = text;
    }
}

/**
 * Swap the list in place when the page has htmx and the slider says which element to swap, as the pager's own links do
 * (`hx-boost`); otherwise load the page.
 */
function goToPage(slider: HTMLInputElement, url: string): void {
    const target = slider.dataset.hxTarget;
    if (target && globalThis.htmx && document.querySelector(target)) {
        void globalThis.htmx.ajax('get', url, { target, swap: slider.dataset.hxSwap ?? 'outerHTML' });
        globalThis.history.replaceState(null, '', url);
        return;
    }
    navigation.go(url);
}

function onInput(event: Event): void {
    const slider = event.target;
    if (!(slider instanceof HTMLInputElement)) {
        return;
    }
    if (slider.matches(PAGINATION_SLIDER)) {
        updateReadout(slider, `${slider.value} / ${slider.max}`);
    } else if (slider.matches(PAGE_SIZE_SLIDER)) {
        updateReadout(slider, chosenPageSize(slider));
    } else if (slider.matches(RANGE_WITH_OUTPUT)) {
        // a plain range input, such as the slider thickness setting: show its number beside it
        updateReadout(slider, slider.value);
    }
}

function onChange(event: Event): void {
    const slider = event.target;
    if (!(slider instanceof HTMLInputElement)) {
        return;
    }
    if (slider.matches(PAGINATION_SLIDER)) {
        goToPage(slider, pageUrl(slider));
    } else if (slider.matches(PAGE_SIZE_SLIDER)) {
        navigation.go(pageSizeUrl(slider));
    }
}

let started = false;

/**
 * Listens on document, so the sliders keep working after htmx swaps the list. Safe to call more than once.
 */
export function initSliderPaginator(): void {
    if (started) {
        return;
    }
    started = true;
    document.addEventListener('input', onInput);
    document.addEventListener('change', onChange);
}

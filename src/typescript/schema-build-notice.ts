/**
 * While BUILD_DATABASE is set the server rebuilds the ORM schema on every
 * request. The rebuild happens before the next page is sent, so the only
 * place to say so is the page being left: when a link or a form is used,
 * cover the page with a "building the schema" message until the next page
 * arrives. The server renders #schema-build-notice only for signed-in users
 * and only while the setting is on, so this does nothing anywhere else.
 */

const NOTICE_ID = 'schema-build-notice';
const OVERLAY_ID = 'schema-build-overlay';
const OVERLAY_Z_INDEX = '2000';

function buildOverlay(text: string): HTMLElement {
    const overlay = document.createElement('div');
    overlay.id = OVERLAY_ID;
    overlay.className =
        'position-fixed top-0 start-0 w-100 h-100 d-flex flex-column ' +
        'align-items-center justify-content-center bg-dark bg-opacity-75 text-white';
    overlay.style.zIndex = OVERLAY_Z_INDEX;
    overlay.setAttribute('role', 'alert');
    const spinner = document.createElement('div');
    spinner.className = 'spinner-border mb-3';
    const message = document.createElement('div');
    message.className = 'fs-5 text-center px-3';
    message.textContent = text;
    overlay.append(spinner, message);
    return overlay;
}

export function showSchemaBuildOverlay(text: string): void {
    if (document.getElementById(OVERLAY_ID) === null) {
        document.body.append(buildOverlay(text));
    }
}

export function hideSchemaBuildOverlay(): void {
    document.getElementById(OVERLAY_ID)?.remove();
}

function leavesThePage(link: HTMLAnchorElement, event: MouseEvent): boolean {
    const href = link.getAttribute('href') ?? '';
    const sameOrigin = link.origin === window.location.origin;
    const inPage = href === '' || href.startsWith('#') || href.startsWith('javascript:');
    const newTab = link.target !== '' && link.target !== '_self';
    const modified = event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0;
    return sameOrigin && !inPage && !newTab && !modified && !link.hasAttribute('download');
}

export function initSchemaBuildNotice(): void {
    const notice = document.getElementById(NOTICE_ID);
    if (notice === null) return;
    const text = notice.dataset.loadingText ?? '';

    document.addEventListener('click', (event: MouseEvent) => {
        const link = (event.target as HTMLElement | null)?.closest('a');
        if (link instanceof HTMLAnchorElement && !event.defaultPrevented && leavesThePage(link, event)) {
            showSchemaBuildOverlay(text);
        }
    });
    document.addEventListener('submit', (event: Event) => {
        const form = event.target as HTMLFormElement | null;
        const newTab = form?.target !== undefined && form.target !== '' && form.target !== '_self';
        if (!event.defaultPrevented && !newTab) showSchemaBuildOverlay(text);
    });
    // Back/forward restores the page from the browser's cache with the overlay still on it.
    window.addEventListener('pageshow', hideSchemaBuildOverlay);
}

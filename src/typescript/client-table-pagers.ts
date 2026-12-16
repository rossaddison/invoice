/**
 * The client page's pagers (resources/views/invoice/client/view.php): each of
 * its tables pages on its own, with its own `<table>_page` query parameter,
 * and a click swaps only that table.
 *
 * A pager link is made when its table is drawn, so after another table has
 * been paged its link still holds the old page of that table: followed
 * normally htmx puts it right, but a Ctrl-click or middle-click opens a new tab
 * from the stale link. After every swap this copies the address bar's pages
 * into the other tables' links, so any of them opens the page as it is now.
 */
const CONTAINER_PREFIX = 'client-';
const PAGE_SUFFIX = '_page';

function pageParameter(container: Element): string {
    return container.id.slice(CONTAINER_PREFIX.length) + PAGE_SUFFIX;
}

function containers(): Element[] {
    return Array.from(document.querySelectorAll(`[id^="${CONTAINER_PREFIX}"]`)).filter(
        (element) => element.querySelector('a.page-link') !== null,
    );
}

/** Puts each table's page from the address bar into every other table's links. */
export function syncClientTablePagers(): void {
    const tables = containers();
    const address = new URLSearchParams(globalThis.location.search);
    for (const table of tables) {
        const own = pageParameter(table);
        const others = tables.map(pageParameter).filter((name) => name !== own);
        for (const link of table.querySelectorAll<HTMLAnchorElement>('a.page-link')) {
            const target = new URL(link.href, globalThis.location.href);
            for (const name of others) {
                const page = address.get(name);
                if (page === null) {
                    target.searchParams.delete(name);
                } else {
                    target.searchParams.set(name, page);
                }
            }
            link.href = target.pathname + target.search + target.hash;
        }
    }
}

export function initClientTablePagers(): void {
    syncClientTablePagers();
    // htmx has put the new address in the bar by then; the back button moves it too
    for (const event of ['htmx:afterSettle', 'htmx:pushedIntoHistory', 'popstate']) {
        document.addEventListener(event, syncClientTablePagers);
    }
}

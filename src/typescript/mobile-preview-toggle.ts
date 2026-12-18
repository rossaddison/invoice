/**
 * A floating "📱 Mobile Preview" button that opens the current page in a
 * popup window sized like an Android phone (390×844), so a real mobile
 * layout can be eyeballed without leaving the desktop browser or opening
 * devtools' own device toolbar.
 *
 * Offered on every page, to staff only: the layouts put data-mobile-preview="1"
 * on <body> for whoever may edit invoices, and initMobilePreview() below
 * starts the button from that flag. It was previously started separately by
 * inv/index, inv/guest, the HomeCare card view and the run calendar, so
 * every other page (quotes, sales orders, clients, settings, forms) had no
 * way to preview at phone width.
 */
const COLLAPSED_KEY = 'mp-collapsed';

/** At or below Bootstrap's md breakpoint the page already is the phone view. */
const PHONE_WIDTH_QUERY = '(max-width: 767.98px)';

function readCollapsed(): boolean {
    try {
        return globalThis.localStorage.getItem(COLLAPSED_KEY) === '1';
    } catch {
        return false;
    }
}

function writeCollapsed(collapsed: boolean): void {
    try {
        if (collapsed) globalThis.localStorage.setItem(COLLAPSED_KEY, '1');
        else globalThis.localStorage.removeItem(COLLAPSED_KEY);
    } catch {
        // Storage blocked (private mode): the button just reappears next page.
    }
}

/**
 * The name of this browsing context. TypeScript's DOM lib types a bare global
 * `name` as `void`, so it is read through a narrow cast rather than through
 * the `window` alias (this repository uses globalThis throughout).
 */
function windowName(): string {
    return (globalThis as unknown as { name: string }).name;
}

/** The phone-width query, or undefined where matchMedia does not exist. */
function phoneQuery(): MediaQueryList | undefined {
    const scope = globalThis as { matchMedia?: (q: string) => MediaQueryList };
    return scope.matchMedia?.(PHONE_WIDTH_QUERY);
}

let current: MobilePreviewToggle | null = null;

/**
 * Starts the Mobile Preview button on the current page when, and only when:
 * the layout flagged the visitor as staff; this is not already the preview
 * popup itself; the screen is not phone width; and no button exists yet (so
 * repeated calls, or a page that re-runs init, never add a second).
 *
 * The width is followed, not just read once: narrowing the window to phone
 * width removes the button (closing any open preview), and widening it again
 * brings it back.
 */
export function initMobilePreview(): void {
    if (document.body.dataset['mobilePreview'] !== '1') return;
    if (windowName() === 'mp-preview') return;
    if (document.querySelector('.mp-btn') !== null) return;
    const phone = phoneQuery();
    const sync = (): void => {
        if (phone?.matches === true) {
            current?.destroy();
            current = null;
        } else if (document.querySelector('.mp-btn') === null) {
            current = new MobilePreviewToggle();
        }
    };
    sync();
    phone?.addEventListener('change', sync);
}

export class MobilePreviewToggle {
    private isActive = false;
    private previewWin: WindowProxy | null = null;
    private readonly toggleBtn: HTMLButtonElement;
    private readonly sideTab: HTMLButtonElement;
    private pollTimer: ReturnType<typeof setInterval> | undefined;

    constructor() {
        this.injectStyles();
        this.toggleBtn = this.createButton();
        this.sideTab   = this.createSideTab();
        this.watchPopup();
        if (readCollapsed()) this.hideButton();
    }

    private injectStyles(): void {
        if (document.getElementById('mp-styles')) return;
        const s = document.createElement('style');
        s.id = 'mp-styles';
        s.textContent =
            '.mp-btn{position:fixed;bottom:72px;right:20px;z-index:10001;' +
            'display:flex;align-items:center;gap:6px;' +
            'padding:9px 14px 9px 18px;background:#212529;color:#fff;' +
            'border:2px solid #495057;border-radius:22px;cursor:pointer;' +
            'font-size:13px;font-weight:600;' +
            'box-shadow:0 4px 14px rgba(0,0,0,.35);' +
            'transition:background .2s,transform .15s;}' +
            '.mp-btn:hover{background:#495057;transform:translateY(-2px);}' +
            '.mp-btn.mp-on{background:#0d6efd;border-color:#0d6efd;}' +
            '.mp-dismiss{display:inline-flex;align-items:center;justify-content:center;' +
            'width:20px;height:20px;margin-left:2px;' +
            'background:rgba(255,255,255,.15);border:none;border-radius:50%;' +
            'color:#fff;font-size:14px;line-height:1;cursor:pointer;' +
            'flex-shrink:0;padding:0;transition:background .15s;}' +
            '.mp-dismiss:hover{background:rgba(255,255,255,.35);}' +
            '.mp-side-tab{position:fixed;top:50%;left:0;z-index:10001;' +
            'transform:translateY(-50%);width:28px;height:28px;padding:0;' +
            'background:#212529;color:#fff;' +
            'border:2px solid #495057;border-left:none;' +
            'border-radius:0 8px 8px 0;cursor:pointer;' +
            'font-size:15px;line-height:28px;text-align:center;' +
            'box-shadow:3px 0 10px rgba(0,0,0,.3);' +
            'transition:background .2s;display:none;}' +
            '.mp-side-tab:hover{background:#495057;}' +
            '.mp-side-tab.mp-visible{display:block;}';
        document.head.appendChild(s);
    }

    private createButton(): HTMLButtonElement {
        const btn = document.createElement('button');
        btn.className = 'mp-btn';
        btn.title = 'Preview at Android 390 px width';

        const label = document.createElement('span');
        label.textContent = '📱 Mobile Preview';
        btn.appendChild(label);

        const dismiss = document.createElement('button');
        dismiss.className = 'mp-dismiss';
        dismiss.title = 'Collapse to left margin';
        dismiss.textContent = '‹';
        dismiss.addEventListener('click', (e: MouseEvent) => { e.stopPropagation(); this.collapse(); });
        btn.appendChild(dismiss);

        btn.addEventListener('click', () => this.toggle());
        document.body.appendChild(btn);
        return btn;
    }

    private createSideTab(): HTMLButtonElement {
        const tab = document.createElement('button');
        tab.className = 'mp-side-tab';
        tab.title = 'Restore Mobile Preview button';
        tab.textContent = '📱';
        tab.addEventListener('click', () => this.restore());
        document.body.appendChild(tab);
        return tab;
    }

    private hideButton(): void {
        this.toggleBtn.style.display = 'none';
        this.sideTab.classList.add('mp-visible');
    }

    private collapse(): void {
        if (this.isActive) this.deactivate();
        this.hideButton();
        writeCollapsed(true);
    }

    private restore(): void {
        this.sideTab.classList.remove('mp-visible');
        this.toggleBtn.style.display = '';
        writeCollapsed(false);
    }

    private activate(): void {
        const features = 'width=390,height=844,resizable=yes,scrollbars=yes,location=no,menubar=no,toolbar=no,status=no';
        const previewWin = globalThis.open(globalThis.location.href, 'mp-preview', features);
        // CodeRabbit (PR #1248): globalThis.open() returns null when the
        // popup is blocked (or otherwise refused) -- previously isActive/
        // the button label/mp-on were all set unconditionally first, so a
        // blocked popup left the UI claiming "Close Preview" with nothing
        // actually open. Bail out before touching any of that state.
        if (previewWin === null) return;

        this.previewWin = previewWin;
        this.isActive = true;
        const span = this.toggleBtn.querySelector('span');
        if (span) span.textContent = '🖥️ Close Preview';
        this.toggleBtn.classList.add('mp-on');
    }

    private deactivate(): void {
        this.isActive = false;
        if (this.previewWin !== null && !this.previewWin.closed) this.previewWin.close();
        this.previewWin = null;
        const span = this.toggleBtn.querySelector('span');
        if (span) span.textContent = '📱 Mobile Preview';
        this.toggleBtn.classList.remove('mp-on');
    }

    private toggle(): void {
        if (this.isActive) this.deactivate(); else this.activate();
    }

    /** Closes any open preview and removes the button, tab and poll. */
    destroy(): void {
        if (this.isActive) this.deactivate();
        clearInterval(this.pollTimer);
        this.toggleBtn.remove();
        this.sideTab.remove();
    }

    private watchPopup(): void {
        this.pollTimer = setInterval(() => {
            if (this.isActive && this.previewWin?.closed === true) {
                this.isActive = false;
                this.previewWin = null;
                const span = this.toggleBtn.querySelector('span');
                if (span) span.textContent = '📱 Mobile Preview';
                this.toggleBtn.classList.remove('mp-on');
            }
        }, 800);
    }
}

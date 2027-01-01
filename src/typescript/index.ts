console.log("Invoice TypeScript bundle loaded");

// Main TypeScript entry point for Invoice Application
import './htmx.js';
import { CreateCreditHandler } from './create-credit.js';
import { QuoteHandler } from './quote.js';
import { ClientHandler } from './client.js';
import { InvoiceHandler } from './invoice.js';
import { ProductHandler } from './product.js';
import { TaskHandler } from './tasks.js';
import { SalesOrderHandler } from './salesorder.js';
import { FamilyHandler } from './family.js';
import { SettingsHandler } from './settings.js';
import { initTooltips, initSimpleSelects, showFullpageLoader, hideFullpageLoader, initPasswordMeter } from './scripts.js';
import './family-commalist-picker.js';
import { initStripePayment } from './payment-stripe.js';
import { initBraintreePayment } from './payment-braintree.js';
import { initAdyenPayment } from './payment-adyen.js';
import { initBacsQuickPay } from './bacs-quickpay.js';
import { initTelegramProviderPopup } from './telegram-providers.js';
import { initStreetOrder } from './family-street-order.js';
import { initStepPopovers } from './google-translate-popover.js';
import { AllowanceChargeToggleHandler } from './allowance-charge-toggle.js';
import { initFlashMessageTimer } from './flash-message-timer.js';
import { initSchemaBuildNotice } from './schema-build-notice.js';
import { initFamilyFormValidation } from './family-form-validation.js';
import { initFamilyFormSecondaries } from './family-form-secondaries.js';
import { initDataActions } from './data-actions.js';
import { initHtmxHooks } from './htmx-hooks.js';
import { collapseAllocationSidesOnPhones } from './alloc-collapse.js';
import { initCustomFieldPosition } from './customfield-position.js';
import { initTabHashRestore } from './tab-hash-restore.js';
import { initJavascriptAnalysisFaq, initCodeceptionChecklistFaq } from './faq-pages.js';
import { initInvIndex } from './inv-index.js';
import { initDwellingGps } from './dwelling-gps.js';
import { initDwellingMapsPaste } from './dwelling-maps-paste.js';
import { initMobilePreview } from './mobile-preview-toggle.js';
import { initSliderPaginator } from './slider-paginator.js';
import { initQuoteIndex } from './quote-index.js';
import { initSalesOrderIndex } from './salesorder-index.js';
import { initE164PhoneFields } from './phone-e164.js';
import { initPhoneFields } from './phone-field.js';
import { initHomeCareOffline } from './homecare-offline.js';
import { initHomeCareInstallPrompt } from './homecare-install-prompt.js';
import { initCompanyPrivate } from './company-private.js';
import { initStickyNavbarOffset } from './sticky-navbar-offset.js';
import { initCalendar } from './calendar.js';
import { initMultiDatePicker } from './multi-date-picker.js';
import { initHomeCareDayForm } from './homecare-day-form.js';
import { initClientTablePagers } from './client-table-pagers.js';
import { initClientAddresses } from './client-addresses.js';
import { initNavFlyoutSubmenu } from './nav-flyout-submenu.js';

declare global {
    // var (not `interface Window`) — see htmx.ts for why.
    var NProgress:
        | {
              start(): void;
              done(): void;
          }
        | undefined;
}

/**
 * Initialize Invoice Application
 */
class InvoiceApp {
    readonly #handlers: ReadonlyArray<object>;

    constructor() {
        // Handlers self-register event listeners on document; array satisfies S1068 by reading .length below
        this.#handlers = [
            new CreateCreditHandler(),
            new QuoteHandler(),
            new ClientHandler(),
            new InvoiceHandler(),
            new ProductHandler(),
            new TaskHandler(),
            new SalesOrderHandler(),
            new FamilyHandler(),
            new SettingsHandler(),
        ];

        this.initializeTooltips();
        this.initializeTaggableFocus();

        // Initialize enhanced scripts functionality
        initTooltips();
        initSimpleSelects();
        initPasswordMeter();

        // Set up fullpage loader handlers
        this.initializeFullpageLoader();

        new AllowanceChargeToggleHandler(); // NOSONAR typescript:S1848 — constructor binds DOM event listeners; instantiation is the side effect

        // CSP-motivated migrations off inline <script>/onclick — each no-ops
        // on pages without its target elements, so safe to call everywhere.
        initFlashMessageTimer();
        initSchemaBuildNotice();
        initFamilyFormValidation();
        initFamilyFormSecondaries();
        initDataActions();
        initHtmxHooks();
        collapseAllocationSidesOnPhones();
        initCustomFieldPosition();
        initTabHashRestore();
        initStickyNavbarOffset();
        initJavascriptAnalysisFaq();
        initCodeceptionChecklistFaq();
        initE164PhoneFields();
        initPhoneFields();
        initCalendar();
        initMultiDatePicker();
        initHomeCareDayForm(); // no-ops unless the run calendar's one-day form is on the page
        initClientTablePagers(); // no-ops unless the client page's tables have pagers
        initClientAddresses();
        initNavFlyoutSubmenu();
        initDwellingGps(); // delegated click: no-ops unless a pull point card's GPS button is on the page
        initDwellingMapsPaste(); // delegated input/click: no-ops unless the dwelling form's Google Maps paste box is on the page
        initMobilePreview(); // every page, staff only (data-mobile-preview on <body>)
        initSliderPaginator(); // delegated input/change: no-ops unless a page or page size slider is on the page
        globalThis.NProgress?.start();
        globalThis.NProgress?.done();
        if (document.getElementById('table-invoice')) {
            initInvIndex();
        }
        if (document.getElementById('table-invoice-guest')) {
            initInvIndex('table-invoice-guest', 'inv-guest-filter-config');
        }
        initHomeCareOffline(); // no-ops unless the worker-only download button is present
        initHomeCareInstallPrompt(); // no-ops unless the worker-only install banner is present
        if (document.getElementById('table-quote')) {
            initQuoteIndex();
        }
        if (document.getElementById('table-quote-guest')) {
            initQuoteIndex('table-quote-guest');
        }
        if (document.getElementById('table-salesorder')) {
            initSalesOrderIndex();
        }
        if (document.getElementById('table-salesorder-guest')) {
            initSalesOrderIndex('table-salesorder-guest');
        }

        console.log(
            `Invoice TypeScript App initialized with ${this.#handlers.length} core handlers`
        );
    }

    /**
     * Initialize Bootstrap tooltips — Bootstrap must be loaded before this runs.
     * Registration order in layout/invoice.php ensures bootstrap.bundle.js
     * executes before the IIFE, so globalThis.bootstrap is available here.
     */
    private initializeTooltips(): void {
        const bs = globalThis.bootstrap;
        if (!bs?.Tooltip) return;
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(element => {
            try {
                bs.Tooltip.getOrCreateInstance(element);
            } catch (error) {
                console.warn('Tooltip initialization failed:', error);
            }
        });
    }

    /**
     * Keep track of last taggable focused element
     */
    private initializeTaggableFocus(): void {
        document.addEventListener(
            'focus',
            (event: FocusEvent) => {
                const target = event.target as Element;
                if (target?.classList?.contains('taggable')) {
                    globalThis.lastTaggableClicked = target;
                }
            },
            true
        );
    }

    /**
     * Initialize fullpage loader functionality
     */
    private initializeFullpageLoader(): void {
        document.addEventListener('click', (e) => {
            const target = e.target as HTMLElement;
            if (target.classList.contains('ajax-loader')) {
                showFullpageLoader();
            }
            if (target.classList.contains('fullpage-loader-close')) {
                hideFullpageLoader();
            }
        });
    }
}

// Initialize the application when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        const _app = new InvoiceApp();
        initStripePayment();
        initBraintreePayment();
        initAdyenPayment();
        initBacsQuickPay();
        initTelegramProviderPopup();
        initStreetOrder();
        initStepPopovers();
        initCompanyPrivate();
    });
} else {
    const _app = new InvoiceApp();
    initStripePayment();
    initBraintreePayment();
    initAdyenPayment();
    initBacsQuickPay();
    initTelegramProviderPopup();
    initStreetOrder();
    initStepPopovers();
    initCompanyPrivate();
}

// Export for potential external usage
export { InvoiceApp, initInvIndex, initQuoteIndex, initSalesOrderIndex };

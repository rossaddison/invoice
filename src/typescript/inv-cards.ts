import { MobilePreviewToggle } from './mobile-preview-toggle.js';

/** The id of the HomeCare card list's container (see InvsCardsWidget::DOM_ID). */
export const CARDS_CONTAINER_ID = 'InvsCardsView';

/**
 * The HomeCare card view of the invoice index has no grid table, so initInvIndex() (which only runs when
 * #table-invoice exists, and is what normally creates the "📱 Mobile Preview" button) never runs there. The card
 * layout is the very thing that needs checking at phone width, so the same button is started here.
 *
 * Guarded like calendar.ts: it does nothing off the card view, and does not add a second button.
 */
export function initInvCards(): void {
    if (document.getElementById(CARDS_CONTAINER_ID) === null) return;
    if (document.querySelector('.mp-btn') !== null) return;
    new MobilePreviewToggle(); // NOSONAR typescript:S1848 — constructor binds DOM event listeners; instantiation is the side effect
}

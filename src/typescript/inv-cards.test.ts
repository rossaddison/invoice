import { afterEach, describe, expect, it } from 'vitest';
import { initInvCards } from './inv-cards.js';

describe('initInvCards', () => {
    afterEach(() => {
        document.body.innerHTML = '';
        document.getElementById('mp-styles')?.remove();
    });

    it('starts the mobile preview button on the card view', () => {
        document.body.innerHTML = '<div id="InvsCardsView"></div>';

        initInvCards();

        expect(document.querySelectorAll('.mp-btn')).toHaveLength(1);
    });

    it('does nothing when the card view is not on the page', () => {
        document.body.innerHTML = '<table id="table-invoice"></table>';

        initInvCards();

        expect(document.querySelector('.mp-btn')).toBeNull();
    });

    it('does not add a second button when one already exists', () => {
        document.body.innerHTML = '<div id="InvsCardsView"></div>';

        initInvCards();
        initInvCards();

        expect(document.querySelectorAll('.mp-btn')).toHaveLength(1);
    });
});

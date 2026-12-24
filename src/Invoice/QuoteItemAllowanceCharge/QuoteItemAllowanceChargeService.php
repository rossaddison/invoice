<?php

declare(strict_types=1);

namespace App\Invoice\QuoteItemAllowanceCharge;

use App\Infrastructure\Persistence\QuoteItemAllowanceCharge\QuoteItemAllowanceCharge;
use App\Invoice\AllowanceCharge\AllowanceChargeRepository as ACR;
use App\Invoice\Quote\QuoteRepository as QR;
use App\Invoice\QuoteAmount\QuoteAmountRepository as QAR;
use App\Invoice\QuoteItem\QuoteItemRepository as QIR;
use App\Invoice\QuoteItemAllowanceCharge\QuoteItemAllowanceChargeRepository as ACQIR;
use App\Invoice\QuoteItemAmount\QuoteItemAmountRepository as QIAR;
use App\Invoice\QuoteTaxRate\QuoteTaxRateRepository as QTRR;
use App\Invoice\Setting\SettingRepository as SR;

final readonly class QuoteItemAllowanceChargeService
{
    public function __construct(
        private ACQIR $repository,
        private ACR $acR,
        private QR $qR,
        private QIR $qiR,
    ) {
    }

    /**
     * @param array $array
     * @param QuoteItemAllowanceCharge $model
     * @return void
     */
    private function persist(
        array $array,
        QuoteItemAllowanceCharge $model
    ): void {
        if (isset($array['allowance_charge_id'])) {
            $allowance_charge = $this->acR->repoAllowanceChargequery(
                (int) $array['allowance_charge_id']
            );
            if ($allowance_charge) {
                $model->setAllowanceCharge($allowance_charge);
            }
        }
        if (isset($array['quote_id'])) {
            $quote = $this->qR->repoQuoteUnLoadedquery(
                (int) $array['quote_id']
            );
            if ($quote) {
                $model->setQuote($quote);
            }
        }
        if (isset($array['quote_item_id'])) {
            $quote_item = $this->qiR->repoQuoteItemquery(
                (int) $array['quote_item_id']
            );
            if ($quote_item) {
                $model->setQuoteItem($quote_item);
            }
        }
    }

    /**
     * @param QuoteItemAllowanceCharge $model
     * @param array $array
     * @param float $vat_or_tax
     */
    public function saveQuoteItemAllowanceCharge(
        QuoteItemAllowanceCharge $model,
        array $array,
        float $vat_or_tax
    ): void {
        $this->persist($array, $model);

        isset($array['quote_id']) ?
            $model->setQuoteId((int) $array['quote_id']) : '';
        isset($array['quote_item_id']) ?
            $model->setQuoteItemId(
                (int) $array['quote_item_id']
            ) : '';
        isset($array['allowance_charge_id']) ?
            $model->setAllowanceChargeId(
                (int) $array['allowance_charge_id']
            ) : '';
        isset($array['amount']) ?
            $model->setAmount((int) $array['amount']) : '';
        $model->setVatOrTax($vat_or_tax);
        $this->repository->save($model);
    }

    public function deleteQuoteItemAllowanceCharge(
        QuoteItemAllowanceCharge $model,
        QIAR $qiaR,
        ACQIR $acqiR
    ): void {
        // before deleting the allowance/charge, record its
        // related quote_item_id so that we can update the
        // quote_item_amount record
        $quote_item_id = $model->reqQuoteItemId();
        // delete the allowance / charge
        $this->repository->delete($model);
        $quote_item_amount = $qiaR->repoQuoteItemAmountquery(
            $quote_item_id
        );
        // rebuild the accumulative totals for the
        // quote_item_amount
        if (null !== $quote_item_amount) {
            $all_charges = 0.00;
            $all_charges_vat_or_tax = 0.00;
            $all_allowances = 0.00;
            $all_allowances_vat_or_tax = 0.00;
            $acqis = $acqiR->repoQuoteItemquery($quote_item_id);
            /** @var QuoteItemAllowanceCharge $acqi */
            foreach ($acqis as $acqi) {
                // charge add
                if ($acqi->getAllowanceCharge()?->getIdentifier()
                    === true) { // LooseEqualityComparison
                    $all_charges += (float) $acqi->getAmount();
                    $all_charges_vat_or_tax +=
                        (float) $acqi->getVatOrTax();
                } else {
                    // allowance subtract
                    $all_allowances += (float) $acqi->getAmount();
                    $all_allowances_vat_or_tax +=
                        (float) $acqi->getVatOrTax();
                }
            }
            // Record the rebuilt accumulative charges and
            // allowances totals in the QuoteItemAmount Entity
            $quote_item_amount->setCharge($all_charges);
            $quote_item_amount->setAllowance($all_allowances);
            $all_vat_or_tax = $all_charges_vat_or_tax -
                $all_allowances_vat_or_tax;
            $current_item_quantity =
                $quote_item_amount->getQuoteItem()?->getQuantity()
                ?? 0.00;
            $current_item_price =
                $quote_item_amount->getQuoteItem()?->getPrice()
                ?? 0.00;
            $discount_per_item =
                $quote_item_amount->getQuoteItem()?->getDiscountAmount()
                ?? 0.00;
            $quantity_price = $current_item_quantity *
                $current_item_price;
            $current_discount_item_total = $current_item_quantity *
                $discount_per_item;
            $tax_percent =
                $quote_item_amount->getQuoteItem()
                ?->getTaxRate()?->getTaxRatePercent();
            $qpIncAc = $quantity_price + $all_charges -
                $all_allowances;
            // The item rate applies to quantity x price less the discount
            // only; the charges and allowances add their own VAT once.
            $current_tax_total = ($quantity_price -
                $current_discount_item_total)
                * ($tax_percent ?? 0.00) / 100.00;
            $new_tax_total = $current_tax_total + $all_vat_or_tax;
            // include all item allowance charges in the subtotal
            $quote_item_amount->setSubtotal($qpIncAc);
            $quote_item_amount->setDiscount(
                $current_discount_item_total
            );
            $quote_item_amount->setTaxTotal($new_tax_total);
            $overall_total = $qpIncAc -
                $current_discount_item_total + $new_tax_total;
            $quote_item_amount->setTotal($overall_total);
            $qiaR->save($quote_item_amount);
        }
    }
}

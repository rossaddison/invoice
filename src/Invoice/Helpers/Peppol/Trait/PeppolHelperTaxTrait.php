<?php

declare(strict_types=1);

namespace App\Invoice\Helpers\Peppol\Trait;

use App\Infrastructure\Persistence\{
    Inv\Inv,
    InvAllowanceCharge\InvAllowanceCharge,
    InvItem\InvItem,
    TaxRate\TaxRate,
};
use App\Invoice\Ubl\Schema;
use App\Invoice\Delivery\DeliveryRepository as DelRepo;
use App\Invoice\InvAllowanceCharge\InvAllowanceChargeRepository as ACIR;
use App\Invoice\InvItemAmount\InvItemAmountRepository as IIAR;
use App\Invoice\TaxRate\TaxRateRepository as TRR;
use App\Invoice\Helpers\Peppol\Exception\{
    PeppolDeliveryLocationIDNotFoundException as DelLocIdNf,
    PeppolInvoicePeriodDetailsIncompleteException as InvPeriodDetIncompleteNf,
    PeppolTaxCategoryCodeNotFoundException as TCCNf,
    PeppolTaxCategoryPercentNotFoundException as TCPNf,
};

trait PeppolHelperTaxTrait
{
    /**
     * @param Inv $invoice
     * @param DelRepo $delRepo
     * @throws InvPeriodDetIncompleteNf
     * @throws DelLocIdNf
     * @return string
     */
    public function descriptionCode(Inv $invoice, DelRepo $delRepo): string
    {
        // LooseEqualityComparison
        if ($this->s->getSetting('include_delivery_period') === '1'
                            && !empty($this->s->getSetting('stand_in_code'))) {
            if ((int) $invoice->getDeliveryLocationId() > 0) {
                $delivery = $delRepo->repoInvoicequery($invoice->reqId());
                if ((null !== $delivery)
                        && (!empty($invoice->getStandInCode()))) {
                    $description_code = $invoice->getStandInCode();
                } else {
                    throw new InvPeriodDetIncompleteNf();
                }
            } else {
                throw new DelLocIdNf($this->t);
            }
        } else {
            $description_code = '';
        }
        return $description_code;
    }

    /**
     * The document level allowances and charges as UBL elements, one list of
     * child elements for each cac:AllowanceCharge, built the way the line
     * level ones are: cbc and cac names, a true or false indicator, the
     * amount with its currency, a VAT tax category and no tax total.
     *
     * @param Inv $invoice
     * @param ACIR $aciR
     * @throws TCCNf
     * @throws TCPNf
     * @return list<list<array>>
     */
    public function documentLevelAllowanceCharges(Inv $invoice, ACIR $aciR): array
    {
        $b = Schema::CBC;
        $a = Schema::CAC;
        $list = [];
        /** @var InvAllowanceCharge $ac */
        foreach ($aciR->repoACIquery($invoice->reqId()) as $ac) {
            $template = $ac->getAllowanceCharge();
            $reason = $template?->getReason() ?? '';
            $multiplier = $template?->getMultiplierFactorNumeric() ?? 0;
            $base = $template?->getBaseAmount() ?? 0;
            $children = [
                [
                    'name' => "{$b}ChargeIndicator",
                    'value' => $template?->getIdentifier() ? 'true' : 'false',
                ],
                [
                    'name' => "{$b}AllowanceChargeReasonCode",
                    'value' => $template?->getReasonCode(),
                ],
            ];
            if ($reason !== '') {
                $children[] = [
                    'name' => "{$b}AllowanceChargeReason",
                    'value' => $reason,
                ];
            }
            // The template's percentage and base are shown only when they
            // give the amount applied; otherwise they would contradict it.
            $consistent = $multiplier > 0 && $base > 0
                && abs($base * $multiplier / 100 - ($ac->getAmount() ?? 0.00))
                    < 0.005;
            if ($consistent) {
                $children[] = [
                    'name' => "{$b}MultiplierFactorNumeric",
                    'value' => $multiplier,
                ];
            }
            $children[] = [
                'name' => "{$b}Amount",
                'value' => $this->s->currencyConverter($ac->getAmount() ?? 0.00),
                'attributes' => ['currencyID' => $this->documentCurrency],
            ];
            if ($consistent) {
                $children[] = [
                    'name' => "{$b}BaseAmount",
                    'value' => $this->s->currencyConverter($base),
                    'attributes' => ['currencyID' => $this->documentCurrency],
                ];
            }
            $children[] = [
                'name' => "{$a}TaxCategory",
                'value' => $this->documentLevelTaxCategory(
                    $template?->getTaxRate()
                ),
            ];
            $list[] = $children;
        }
        return $list;
    }

    /**
     * @throws TCCNf
     * @throws TCPNf
     * @return list<array>
     */
    private function documentLevelTaxCategory(?TaxRate $taxRate): array
    {
        $code = $taxRate?->getPeppolTaxRateCode();
        if (null === $taxRate || null === $code) {
            throw new TCCNf($this->t, $taxRate?->reqId());
        }
        $percent = $taxRate->getTaxRatePercent();
        if (null === $percent) {
            throw new TCPNf($this->t);
        }
        return [
            ['name' => Schema::CBC . 'ID', 'value' => $code],
            ['name' => Schema::CBC . 'Percent', 'value' => $percent],
            [
                'name' => Schema::CAC . 'TaxScheme',
                'value' => [
                    [
                        'name' => Schema::CBC . 'ID',
                        'value' => self::TAX_CATEGORY_VAT,
                    ],
                ],
            ],
        ];
    }

    /**
     * What the document level allowances and charges add up to, and the VAT
     * on them. They are in the document totals, not in the item totals.
     *
     * @return array{
     *     allowances: float,
     *     charges: float,
     *     allowanceVat: float,
     *     chargeVat: float
     * }
     */
    private function documentLevelTotals(Inv $invoice, ACIR $aciR): array
    {
        $totals = [
            'allowances' => 0.00,
            'charges' => 0.00,
            'allowanceVat' => 0.00,
            'chargeVat' => 0.00,
        ];
        /** @var InvAllowanceCharge $ac */
        foreach ($aciR->repoACIquery($invoice->reqId()) as $ac) {
            $isCharge = $ac->getAllowanceCharge()?->getIdentifier() ?? false;
            $totals[$isCharge ? 'charges' : 'allowances'] +=
                $ac->getAmount() ?? 0.00;
            $totals[$isCharge ? 'chargeVat' : 'allowanceVat'] +=
                $ac->getVatOrTax() ?? 0.00;
        }
        return $totals;
    }

    /**
     * Used later in src\Invoice\Ubl\TaxTotal xmlSerialize
     * @param float $supp_tax_cc_tax_amount
     * @return array
     */
    private function taxAmounts(float $supp_tax_cc_tax_amount): array
    {
        $doc_cc_tax_amount =
                    (float) $this->s->currencyConverter($supp_tax_cc_tax_amount);
        return [
            'supp_tax_cc_tax_amount' => $supp_tax_cc_tax_amount,
            'supp_tax_cc' => $this->from_currency,
            'doc_cc_tax_amount' => $doc_cc_tax_amount,
            'doc_cc' => $this->to_currency,
        ];
    }

    /**
     * @param Inv $invoice
     * @param IIAR $iiaR
     * @param TRR $trR
     * @throws TCCNf
     * @throws TCPNf
     * @return array
     */
    private function buildTaxSubtotalArray(
        Inv $invoice,
        IIAR $iiaR,
        TRR $trR,
        ?ACIR $aciR = null,
    ): array {
        $array = [];
        $taxable_amount_total = 0;
        $tax_amount_total = 0;
        foreach ($this->distinctItemTaxRateIds($invoice) as $id) {
            $taxRate = $trR->repoTaxRatequery($id);
            if (null !== $taxRate) {
                $tax_category = $taxRate->getPeppolTaxRateCode();
                $tax_percent = $taxRate->getTaxRatePercent();
                if (null === $tax_category) {
                    throw new TCCNf($this->t, $id);
                }
                if (null === $tax_percent) {
                    throw new TCPNf($this->t);
                }
                if (!empty($id)) {
                    $taxable_amount_total = 0.00;
                    $tax_amount_total = 0.00;
                    $this->sumItemsForTaxRate($invoice, $id, $iiaR, $taxable_amount_total, $tax_amount_total);
                }

                // One breakdown for each distinct category and percent:
                // two tax rate records alike in both are one breakdown.
                $key = $this->taxBreakdownKey($tax_category, $tax_percent);
                $array[$key] ??= [
                    'TaxableAmounts' => 0.00,
                    'TaxAmount' => 0.00,
                    'TaxCategory' => $tax_category,
                    'TaxCategoryPercent' => $tax_percent,
                    'DocumentCurrency' => $this->documentCurrency,
                ];
                $array[$key]['TaxableAmounts'] += $taxable_amount_total;
                $array[$key]['TaxAmount'] += $tax_amount_total;
            }
        }
        if (null !== $aciR) {
            $this->addDocumentLevelToTaxSubtotals($array, $invoice, $aciR);
        }
        return $array;
    }

    /**
     * The tax rate ids the invoice's items use, each once, in order.
     *
     * @return list<int>
     */
    private function distinctItemTaxRateIds(Inv $invoice): array
    {
        $ids = [];
        foreach ($invoice->getItems() as $item) {
            if (!in_array($item->reqTaxRateId(), $ids, true)) {
                $ids[] = $item->reqTaxRateId();
            }
        }
        return $ids;
    }

    /**
     * A document level charge is taxed, so its amount and VAT belong in the
     * subtotal of its tax category, an allowance's are taken off. Its rate
     * may be one no item has.
     *
     * @param array<int|string, array{
     *     TaxableAmounts: float|int,
     *     TaxAmount: float|int,
     *     TaxCategory: string,
     *     TaxCategoryPercent: float,
     *     DocumentCurrency: string
     * }> $array
     * @throws TCCNf
     * @throws TCPNf
     */
    private function addDocumentLevelToTaxSubtotals(
        array &$array,
        Inv $invoice,
        ACIR $aciR,
    ): void {
        /** @var InvAllowanceCharge $ac */
        foreach ($aciR->repoACIquery($invoice->reqId()) as $ac) {
            $template = $ac->getAllowanceCharge();
            $taxRate = $template?->getTaxRate();
            $category = $taxRate?->getPeppolTaxRateCode();
            if (null === $taxRate || null === $category) {
                throw new TCCNf($this->t, $taxRate?->reqId());
            }
            $percent = $taxRate->getTaxRatePercent();
            if (null === $percent) {
                throw new TCPNf($this->t);
            }
            $id = $this->taxBreakdownKey($category, $percent);
            $sign = $template?->getIdentifier() ? 1.00 : -1.00;
            $array[$id] ??= [
                'TaxableAmounts' => 0.00,
                'TaxAmount' => 0.00,
                'TaxCategory' => $category,
                'TaxCategoryPercent' => $percent,
                'DocumentCurrency' => $this->documentCurrency,
            ];
            $array[$id]['TaxableAmounts'] += $sign * ($ac->getAmount() ?? 0.00);
            $array[$id]['TaxAmount'] += $sign * ($ac->getVatOrTax() ?? 0.00);
        }
    }

    /**
     * The key of a VAT breakdown: its category and percent.
     */
    private function taxBreakdownKey(string $category, float $percent): string
    {
        return $category . '|' . rtrim(rtrim(
            number_format($percent, 4, '.', ''),
            '0',
        ), '.');
    }
    private function sumItemsForTaxRate(
        Inv $invoice,
        int $id,
        IIAR $iiaR,
        float &$taxable_amount_total,
        float &$tax_amount_total,
    ): void {
        foreach ($invoice->getItems() as $item) {
            if ($id === $item->getTaxRate()?->reqId()) { // LooseEqualityComparison
                $item_amount = $iiaR->repoInvItemAmountquery($item->reqId());
                if (null !== $item_amount) {
                    $item_sub_total = $item_amount->getSubtotal();
                    if (null !== $item_sub_total) {
                        // The tax is worked on the subtotal less the
                        // line discount, so that is the taxable amount.
                        $taxable_amount_total += $item_sub_total
                            - ($item_amount->getDiscount() ?? 0.00);
                    }
                    $item_tax_total = $item_amount->getTaxTotal();
                    if (null !== $item_tax_total) {
                        $tax_amount_total += $item_tax_total;
                    }
                }
            }
        }
    }

    /**
     * If the DateTimeImmutable formatted tax point is 1901/01/01, it is NOT a tax point
     * @param Inv $invoice
     * @return bool
     */
    private function noTaxPointDate(Inv $invoice): bool
    {
        $date = $invoice->getDateTaxPoint()->format(self::DATE_FORMAT_YMD);
        return $date === '1901/01/01';
    }
}

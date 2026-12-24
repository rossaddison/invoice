<?php

declare(strict_types=1);

namespace App\Invoice\InvItemAllowanceCharge;

use App\Infrastructure\Persistence\InvItemAllowanceCharge\InvItemAllowanceCharge;
use App\Invoice\AllowanceCharge\AllowanceChargeRepository as ACR;
use App\Invoice\Inv\InvRepository as IR;
use App\Invoice\InvAmount\InvAmountRepository as IAR;
use App\Invoice\InvItem\InvItemRepository as IIR;
use App\Invoice\InvItemAllowanceCharge\InvItemAllowanceChargeRepository as ACIIR;
use App\Invoice\InvItemAmount\InvItemAmountRepository as IIAR;
use App\Invoice\InvTaxRate\InvTaxRateRepository as ITRR;
use App\Invoice\Setting\SettingRepository as SR;

final readonly class InvItemAllowanceChargeService
{
    public function __construct(
        private ACIIR $repository,
        private ACR $acR,
        private IR $iR,
        private IIR $iiR,
    ) {
    }

    /**
     * @param InvItemAllowanceCharge $model
     * @param array $array
     * @param float $vat_or_tax
     */
    public function saveInvItemAllowanceCharge(
        InvItemAllowanceCharge $model,
        array $array,
        float $vat_or_tax
    ): void {
        $this->persist($model, $array);
        isset($array['inv_id']) ?
            $model->setInvId((int) $array['inv_id']) : '';
        isset($array['inv_item_id']) ?
            $model->setInvItemId(
                (int) $array['inv_item_id']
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

    private function persist(
        InvItemAllowanceCharge $model,
        array $array
    ): void {
        $ac = 'allowance_charge_id';
        if (isset($array[$ac])) {
            $model->setAllowanceCharge(
                $this->acR->repoAllowanceChargequery(
                    (int) $array[$ac]
                )
            );
        }
        $inv = 'inv_id';
        if (isset($array[$inv])) {
            $invEntity = $this->iR->repoInvUnLoadedquery(
                (int) $array[$inv]
            );
            if ($invEntity) {
                $model->setInv($invEntity);
            }
        }
        $inv_item = 'inv_item_id';
        if (isset($array[$inv_item])) {
            $invItemEntity = $this->iiR->repoInvItemquery(
                (int) $array[$inv_item]
            );
            if ($invItemEntity) {
                $model->setInvItem($invItemEntity);
            }
        }
    }

    public function deleteInvItemAllowanceCharge(
        InvItemAllowanceCharge $model,
        IIAR $iiaR,
        ACIIR $aciiR,
    ): void {
        // before deleting the allowance/charge,
        // record its related inv_item_id so that we can
        // update the inv_item_amount record
        $inv_item_id = $model->reqInvItemId();
        // delete the allowance / charge
        $this->repository->delete($model);
        $inv_item_amount = $iiaR->repoInvItemAmountquery(
            $inv_item_id
        );
        // rebuild the accumulative totals
        // for the inv_item_amount
        if (null !== $inv_item_amount) {
            $all_charges = 0.00;
            $all_charges_vat_or_tax = 0.00;
            $all_allowances = 0.00;
            $all_allowances_vat_or_tax = 0.00;
            $aciis = $aciiR->repoInvItemquery($inv_item_id);
            /** @var InvItemAllowanceCharge $acii */
            foreach ($aciis as $acii) {
                // charge add
                if ($acii->getAllowanceCharge()
                        ?->getIdentifier() === true) { // LooseEqualityComparison
                    $all_charges +=
                        (float) $acii->getAmount();
                    $all_charges_vat_or_tax +=
                        (float) $acii->getVatOrTax();
                } else {
                    // allowance subtract
                    $all_allowances +=
                        (float) $acii->getAmount();
                    $all_allowances_vat_or_tax +=
                        (float) $acii->getVatOrTax();
                }
            }
            // Record the rebuilt accumulative charges
            // and allowances totals in the
            // InvItemAmount Entity
            $inv_item_amount->setCharge($all_charges);
            $inv_item_amount->setAllowance($all_allowances);
            $all_vat_or_tax = $all_charges_vat_or_tax
                - $all_allowances_vat_or_tax;
            $current_item_quantity =
                $inv_item_amount->getInvItem()
                    ?->getQuantity() ?? 0.00;
            $current_item_price =
                $inv_item_amount->getInvItem()
                    ?->getPrice() ?? 0.00;
            $discount_per_item =
                $inv_item_amount->getInvItem()
                    ?->getDiscountAmount() ?? 0.00;
            $quantity_price =
                $current_item_quantity * $current_item_price;
            $current_discount_item_total =
                $current_item_quantity * $discount_per_item;
            $tax_percent =
                $inv_item_amount->getInvItem()
                    ?->getTaxRate()
                    ?->getTaxRatePercent();
            $qpIncAc = $quantity_price
                + $all_charges
                - $all_allowances;
            $current_tax_total =
                ($qpIncAc - $current_discount_item_total)
                * ($tax_percent ?? 0.00) / 100.00;
            $new_tax_total =
                $current_tax_total + $all_vat_or_tax;
            // include all item allowance charges
            // in the subtotal
            $inv_item_amount->setSubtotal($qpIncAc);
            $inv_item_amount->setDiscount(
                $current_discount_item_total
            );
            $inv_item_amount->setTaxTotal($new_tax_total);
            $overall_total = $qpIncAc
                - $current_discount_item_total
                + $new_tax_total;
            $inv_item_amount->setTotal($overall_total);
            $iiaR->save($inv_item_amount);
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Invoice\InvTaxRate;

use App\Infrastructure\Persistence\InvTaxRate\InvTaxRate;
use App\Invoice\Inv\InvRepository as IR;
use App\Invoice\TaxRate\TaxRateRepository as TRR;

final readonly class InvTaxRateService
{
    public function __construct(
        private InvTaxRateRepository $repository,
        private IR $iR,
        private TRR $trR,
    ) {
    }

    /**
     * Related logic: see
     * resources/views/invoice/inv/modal_add_inv_tax.php
     * @param InvTaxRate $model
     * @param array $array
     */
    public function saveInvTaxRate(
        InvTaxRate $model,
        array $array
    ): void {
        $this->persist($model, $array);
        // The form is required to have a tax value
        // even if it is a zero rate
        isset($array['inv_id']) ?
            $model->setInvId((int) $array['inv_id']) : '';
        // The form is required to have a tax value
        // even if it is a zero rate
        isset($array['tax_rate_id']) ?
            $model->setTaxRateId(
                (int) $array['tax_rate_id']
            ) : '';
        isset($array['include_item_tax']) ?
            $model->setIncludeItemTax(
                (int) $array['include_item_tax']
            ) : '';
        isset($array['inv_tax_rate_amount']) ?
            $model->setInvTaxRateAmount(
                (float) $array['inv_tax_rate_amount']
            ) : '';

        $this->repository->save($model);
    }

    private function persist(
        InvTaxRate $model,
        array $array
    ): void {
        $inv = 'inv_id';
        if (isset($array[$inv])) {
            $invEntity = $this->iR->repoInvUnLoadedquery(
                (int) $array[$inv]
            );
            if ($invEntity) {
                $model->setInv($invEntity);
            }
        }
        $tax_rate = 'tax_rate_id';
        if (isset($array[$tax_rate])) {
            $model->setTaxRate(
                $this->trR->repoTaxRatequery(
                    (int) $array[$tax_rate]
                )
            );
        }
    }

    /**
     * @param string|null $new_inv_id
     */
    public function initializeCreditInvTaxRate(
        int $basis_inv_id,
        ?string $new_inv_id
    ): void {
        $basis_invoice_tax_rates =
            $this->repository->repoInvquery(
                $basis_inv_id
            );
        /** @var InvTaxRate $basis_invoice_tax_rate */
        foreach ($basis_invoice_tax_rates as $basis_invoice_tax_rate) {
            $new_invoice_tax_rate = new InvTaxRate();
            $new_invoice_tax_rate->setInvId(
                (int) $new_inv_id
            );
            $new_invoice_tax_rate->setTaxRateId(
                $basis_invoice_tax_rate
                    ->reqTaxRateId()
            );
            if ($basis_invoice_tax_rate
                    ->getIncludeItemTax() === 1 // LooseEqualityComparison
                || ($basis_invoice_tax_rate
                    ->getIncludeItemTax() === 0)) { // LooseEqualityComparison
                $new_invoice_tax_rate->setIncludeItemTax(
                    $basis_invoice_tax_rate
                        ->getIncludeItemTax() ?? 0
                );
            }
            $new_invoice_tax_rate->setInvTaxRateAmount(
                ($basis_invoice_tax_rate
                    ->getInvTaxRateAmount() ?? 0.00)
                * -1.00
            );
            $this->repository->save($new_invoice_tax_rate);
        }
    }

    /**
     * @param array|InvTaxRate $model
     */
    public function deleteInvTaxRate(array|InvTaxRate $model): void
    {
        $this->repository->delete($model);
    }
}

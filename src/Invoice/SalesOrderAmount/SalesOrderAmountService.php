<?php

declare(strict_types=1);

namespace App\Invoice\SalesOrderAmount;

use App\Infrastructure\Persistence\SalesOrderAmount\SalesOrderAmount as SoAmount;
use App\Infrastructure\Persistence\SalesOrderItem\SalesOrderItem as SoItem;
use App\Invoice\Helpers\NumberHelper;
use App\Invoice\QuoteAmount\QuoteAmountRepository as QAR;
use App\Invoice\SalesOrder\SalesOrderRepository as SOR;
use App\Invoice\SalesOrderAmount\SalesOrderAmountRepository as SOAR;
use App\Invoice\SalesOrderItemAmount\SalesOrderItemAmountRepository as SOIAR;
use App\Invoice\SalesOrderTaxRate\SalesOrderTaxRateRepository as SOTRR;

final readonly class SalesOrderAmountService
{
    public function __construct(
        private SOAR $repository,
        private SOR $soR,
    ) {
    }

    private function persist(
        SoAmount $model,
        array $array
    ): void {
        $sales_order = $this->soR->repoSalesOrderUnLoadedquery(
            (int) $array['sales_order_id']
        );
        if ($sales_order) {
            $model->setSalesOrder($sales_order);
            $model->setSalesOrderId($sales_order->reqId());
        }
    }

    /**
     * @param SoAmount $model
     * @param int $sales_order_id
     */
    public function initializeSalesOrderAmount(
        SoAmount $model,
        int $sales_order_id
    ): void {
        $model->setSalesOrderId($sales_order_id);
        $model->setItemSubtotal(0.00);
        $model->setItemTaxTotal(0.00);
        $model->setPackhandleshipTotal(0.00);
        $model->setPackhandleshipTax(0.00);
        $model->setTaxTotal(0.00);
        $model->setTotal(0.00);
        $this->repository->save($model);
    }

    /**
     * @param SoAmount $model
     * @param array $array
     */
    public function saveSalesOrderAmountViaCalculations(
        SoAmount $model,
        array $array
    ): void {
        /** @var float $itemSubtotal */
        $itemSubtotal = $array['item_subtotal'];
        /** @var float $itemTaxtotal */
        $itemTaxtotal = $array['item_taxtotal'];
        /** @var float $taxTotalValue */
        $taxTotalValue = $array['tax_total'];
        /** @var float $total */
        $total = $array['total'];
        $this->persist($model, $array);
        $model->setItemSubtotal($itemSubtotal);
        $model->setItemTaxTotal($itemTaxtotal);
        $model->setPackhandleshipTotal(
            (float) $array['packhandleship_total']
        );
        $model->setPackhandleshipTax(
            (float) $array['packhandleship_tax']
        );
        $model->setTaxTotal($taxTotalValue);
        $model->setTotal($total);
        $this->repository->save($model);
    }

    /**
     * @param SoAmount $model
     * @param SalesOrderAmountForm $form
     */
    public function saveSalesOrderAmount(
        SoAmount $model,
        SalesOrderAmountForm $form
    ): void {
        null !== $form->getSalesOrderId() ?
            $model->setSalesOrderId($form->getSalesOrderId()) : '';
        $model->setItemSubtotal(
            $form->getItemSubtotal() ?? 0.00
        );
        $model->setItemTaxTotal(
            $form->getItemTaxTotal() ?? 0.00
        );
        $model->setPackhandleshipTotal(
            (float) $form->getPackhandleshipTotal()
        );
        $model->setPackhandleshipTax(
            (float) $form->getPackhandleshipTax()
        );
        $model->setTaxTotal($form->getTaxTotal() ?? 0.00);
        $model->setTotal($form->getTotal() ?? 0.00);
        $this->repository->save($model);
    }

    /**
     * Update the SalesOrder Amounts when a salesorder item
     * allowance or charge is added to a salesorder item. Also
     * update the SalesOrder totals using Numberhelper
     * calculate quote_taxes function
     * Related logic: see SalesOrderItemAllowanceChargeController
     * functions add & edit
     * @param int $sales_order_id
     * @param SOAR $soaR
     * @param SOIAR $soiaR
     * @param SOTRR $sotrR
     * @param NumberHelper $numberHelper
     */
    public function updateSalesOrderAmount(
        int $sales_order_id,
        SOAR $soaR,
        SOIAR $soiaR,
        SOTRR $sotrR,
        NumberHelper $numberHelper
    ): void {
        $model = $this->repository->repoSalesOrderquery($sales_order_id);
        if (null !== $model) {
            $salesorder = $model->getSalesOrder();
            if (null !== $salesorder) {
                /**
                 * Related logic: see Entity\SalesOrder
                 *  #[HasMany(target: SoItem::class)]
                 *   private ArrayCollection $items;
                 */
                $items = $salesorder->getItems();
                $subtotal = 0.00;
                $packHandleShipTotal = 0.00;
                $packHandleShipTax = 0.00;
                $taxTotal = 0.00;
                /**
                 * @var SoItem $item
                 */
                foreach ($items as $item) {
                    $salesorderItemId = (string) $item->reqId();
                    $salesorderItemAmount =
                        $soiaR->repoSalesOrderItemAmountquery(
                            (int) $salesorderItemId
                        );
                    if ($salesorderItemAmount) {
                        $subtotal +=
                            $salesorderItemAmount->getSubtotal()
                            ?? 0.00;
                        $taxTotal +=
                            $salesorderItemAmount->getTaxTotal()
                            ?? 0.00;
                    }
                }

                $model->setItemSubtotal($subtotal);
                $model->setItemTaxTotal($taxTotal);
                $model->setPackhandleshipTotal(
                    $packHandleShipTotal
                );
                $model->setPackhandleshipTax($packHandleShipTax);
                $additionalTaxTotal =
                    $numberHelper->calculateSalesorderTaxes(
                        $sales_order_id,
                        $sotrR,
                        $soaR
                    );
                $model->setTaxTotal($additionalTaxTotal);
                $model->setTotal(
                    $subtotal + $taxTotal + $additionalTaxTotal
                );
                $this->repository->save($model);
            }
        }
    }

    /**
     * @param SoAmount $model
     */
    public function deleteSalesOrderAmount(SoAmount $model): void
    {
        $this->repository->delete($model);
    }
}

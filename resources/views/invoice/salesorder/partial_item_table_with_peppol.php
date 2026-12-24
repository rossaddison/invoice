<?php

declare(strict_types=1);

use Yiisoft\Html\Html;

/**
 * @var App\Invoice\Group\GroupRepository $gR
 * @var App\Invoice\Product\ProductRepository $pR
 * @var App\Invoice\SalesOrderItemAmount\SalesOrderItemAmountRepository $soiaR
 * @var App\Invoice\TaxRate\TaxRateRepository $trR
 * @var App\Invoice\Unit\UnitRepository $uR
 * @var App\Infrastructure\Persistence\SalesOrder\SalesOrder $so
 * @var App\Infrastructure\Persistence\SalesOrderAmount\SalesOrderAmount $so_amount
 * @var App\Infrastructure\Persistence\SalesOrderTaxRate\SalesOrderTaxRate $soTaxRates
 * @var App\Invoice\Helpers\NumberHelper $numberHelper
 * @var App\Invoice\Setting\SettingRepository $s
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var array $soItems
 * @var string $csrf
 * @var bool $invEdit
 * @var bool $invView
 * */

$vat = $s->getSetting('enable_vat_registration');
?>

<div class="table-striped table-responsive">
        <table id="item_table" class="items table-primary table table-bordered m-0">
            <thead style="display: none">
            <tr>
                <th></th>
                <th><?= $translator->translate('item'); ?></th>
                <th><?= $translator->translate('description'); ?></th>
                <th><?= $translator->translate('quantity'); ?></th>
                <th><?= $translator->translate('price'); ?></th>
                <th><?= $translator->translate('tax.rate'); ?></th>
                <th><?= $translator->translate('subtotal'); ?></th>
                <th><?= $translator->translate('tax'); ?></th>
                <th><?= $translator->translate('total'); ?></th>
                <th></th>
            </tr>
            </thead>

            <?php
            //**********************************************************************************************
            // New
            //**********************************************************************************************
?>

            <tbody id="new_row" style="display: none;">
            <tr>
                <td rowspan="2" class="td-icon text-center align-middle"><i class="bi bi-arrows-move"></i></td>
                <td class="td-text">
                    <input type="hidden" name="quote_id" maxlength="7" size="7" value="<?php echo $so->reqId(); ?>">
                    <input type="hidden" name="item_id" maxlength="7" size="7" value="">
                    <input type="hidden" name="item_product_id" maxlength="7" size="7" value="">

                    <div>
                        <span class="text-muted"><?= $translator->translate('item'); ?></span>
                        <input type="text" name="item_name" class="form-control form-control-sm" value="" disabled>
                    </div>
                </td>
                <td class="td-amount td-quantity">
                    <div>
                        <span class="text-muted"><?= $translator->translate('quantity'); ?></span>
                        <input type="text" name="item_quantity" class="form-control form-control-sm text-end" value="1.00">
                    </div>
                </td>
                <td class="td-amount">
                    <div>
                        <span class="text-muted"><?= $translator->translate('price'); ?></span>
                        <input type="text" name="item_price" class="form-control form-control-sm text-end" value="0.00">
                    </div>
                </td>
                <td class="td-amount td-vert-middle">
                    <div>
                        <span class="text-muted"><?= $translator->translate('item.discount'); ?></span>
                        <input type="text" name="item_discount_amount" class="form-control form-control-sm text-end"
                               data-bs-toggle = "tooltip" data-placement="bottom"
                               title="<?= $s->getSetting('currency_symbol') . ' ' . $translator->translate('per.item'); ?>" value="0.00">
                    </div>
                </td>
                <td td-vert-middle>
                    <div>
                        <span class="text-muted"><?= $translator->translate('tax.rate'); ?></span>
                        <select name="item_tax_rate_id" class="form-control form-control-lg">
                            <option value="0"><?= $translator->translate('none'); ?></option>
                            <?php
                    /**
                     * @var App\Infrastructure\Persistence\TaxRate\TaxRate $taxRate
                     */
                    foreach ($trR->findAllPreloaded() as $taxRate) { ?>
                                <option value="<?php echo $taxRate->reqId(); ?>">
                                    <?php
                            $taxRatePercent = $taxRate->getTaxRatePercent();
                        $taxRateName = $taxRate->getTaxRateName();
                        if (null !== $taxRatePercent && null !== $taxRateName) {
                            echo $numberHelper->formatAmount((string) $taxRatePercent . '% - ' . $taxRateName);
                        }; ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                </td>
                <td class="td-icon text-end td-vert-middle">
                    <form method="POST" class="form-inline">
                            <input type="hidden" name="_csrf" value="<?= $csrf ?>">
                            <button type="submit" class="btn_delete_item btn-xl btn-primary" data-confirm="<?= Html::encode($translator->translate('delete.record.warning')); ?>">
                                <i class="bi bi-trash"></i>
                            </button>
                    </form>
                </td>
            </tr>
            <tr>
                <td class="td-textarea">
                    <div>
                        <span class="text-muted"><?= $translator->translate('description'); ?></span>
                        <textarea name="item_description" class="form-control form-control-lg"></textarea>
                    </div>
                </td>
                <td class="td-amount">
                    <div>
                            <span class="text-muted"><?= $translator->translate('product.unit'); ?></span>
                            <select name="item_product_unit_id" class="form-control form-control-lg" disabled>
                                <option value="0"><?= $translator->translate('none'); ?></option>
                                <?php
                                    /**
                                     * @var App\Infrastructure\Persistence\Unit\Unit $unit
                                     */
                                    foreach ($uR->findAllPreloaded() as $unit) { ?>
                                    <option value="<?= $unit->reqId(); ?>">
                                        <?= Html::encode($unit->getUnitName()) . "/" . Html::encode($unit->getUnitNamePlrl()); ?>
                                    </option>
                                <?php } ?>
                            </select>
                    </div>
                </td>
                <td class="td-amount td-vert-middle">
                    <span><?= $translator->translate('subtotal'); ?></span><br/>
                    <span name="subtotal" class="text-end"></span>
                </td>
                <td class="td-amount td-vert-middle">
                    <span><?= $translator->translate('discount'); ?></span><br/>
                    <span name="item_discount_total" class="text-end"></span>
                </td>
                <td class="td-amount td-vert-middle">
                    <span><?= $translator->translate('tax'); ?></span><br/>
                    <span name="item_tax_total" class="text-end"></span>
                </td>
                <td class="td-amount td-vert-middle">
                    <span><?= $translator->translate('total'); ?></span><br/>
                    <span name="item_total" class="text-end"></span>
                </td>
            </tr>
            </tbody>

            <?php
                //*************************************************************************************
                // Current
                // ************************************************************************************
                $count = 1;
/**
 * @var App\Infrastructure\Persistence\SalesOrderItem\SalesOrderItem $item
 */

foreach ($soItems as $item) {
    $productId = $item->getProduct()?->reqId();
    ?>
                <tbody class="item">
                <tr>
                    <td rowspan="2" class="td-icon text-center align-middle">
                        <i class="bi bi-arrows-move"></i>
                        <h5><bold><?= " " . (string) $count; ?></bold></h5>
                    </td>
                    <td class="td-text">
                        <div>
                            <input type="text" disabled="true" maxlength="1" size="1" name="so_id" value="<?= $item->reqSalesOrderId(); ?>" data-bs-toggle = "tooltip" title="salesorder_item->quote_id">
                            <input type="text" disabled="true" maxlength="1" size="1" name="item_id" value="<?= (string) $item->reqId(); ?>" data-bs-toggle = "tooltip" title="salesorder_item->reqId()">
                            <input type="text" disabled="true" maxlength="1" size="1" name="item_product_id" value="<?= $productId ?>" data-bs-toggle = "tooltip" title="salesorder_item->product_id">
                            <input type="text" disabled="true" placeholder="Peppol" maxlength="8" size="8" name="item_peppol_po_itemid" value="<?= $item->getPeppolPoItemid(); ?>" data-bs-toggle = "tooltip" title="salesorder_item->peppol_po_itemid This value is editable if the client or customer is going to pay by Peppol. They have to supply their corresponding Purchase Order Item Id here. https://docs.peppol.eu/poacc/billing/3.0/syntax/ubl-invoice/cac-InvoiceLine/cac-Item/cac-BuyersItemIdentification/cbc-ID/">
                            <input type="text" disabled="true" placeholder="Peppol" maxlength="8" size="8" name="item_peppol_po_lineid" value="<?= $item->getPeppolPoLineid(); ?>" data-bs-toggle = "tooltip" title="salesorder_item->peppol_po_lineid This value is editable if the client or customer is going to pay by Peppol. They have to supply their corresponding Purchase Order Line Number here. https://docs.peppol.eu/poacc/billing/3.0/syntax/ubl-invoice/cac-InvoiceLine/cac-OrderLineReference/cbc-LineID/">
                        </div>
                        <div>
                            <span class="text-muted"><?= $translator->translate('item'); ?></span>
                            <select name="item_name" class="form-control form-control-lg" disabled>
                                <?php
                    /**
                     * @var App\Infrastructure\Persistence\Product\Product $product
                     */
                    foreach ($pR->findAllPreloaded() as $product) { ?>
                                    <option value="<?php echo $product->reqId(); ?>"
                                            <?php if ($productId !== null
    && $productId === $product->reqId()) { ?>selected="selected"<?php } ?>>
                                        <?php echo Html::encode($product
                                            ->getProductName()); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                    </td>
                    <td class="td-amount td-quantity">
                        <div>
                            <span class="text-muted"><?= $translator
                                ->translate('quantity'); ?></span>
                            <input disabled type="text" name="item_quantity"
                                class="form-control form-control-sm text-end"
                                    data-bs-toggle = "tooltip"
                                        title="salesorder_item->quantity"
                                   value="<?=
                                       $numberHelper->formatAmount(
                                           $item->getQuantity()
                                       ); ?>">
                        </div>
                    </td>
                    <td class="td-amount">
                        <div>
                            <span class="text-muted"><?= $translator
                                ->translate('price'); ?></span>
                            <input disabled type="text" name="item_price"
                                class="form-control form-control-sm text-end"
                                    data-bs-toggle = "tooltip"
                                        title="salesorder_item->price"
                                   value="<?=
                                       $numberHelper->formatAmount(
                                           $item->getPrice()
                                       ); ?>">
                        </div>
                    </td>
                    <td class="td-amount ">
                        <div>
                            <span class="text-muted"><?= $translator
                                ->translate('item.discount'); ?></span>
                            <input disabled type="text" name="item_discount_amount"
                                class="form-control form-control-sm text-end"
                                    data-bs-toggle = "tooltip"
                                        title="salesorder_item->discount_amount"
                                   value="<?=
                                       $numberHelper->formatAmount(
                                           $item->getDiscountAmount()
                                       ); ?>"
                                   data-bs-toggle = "tooltip" data-placement="bottom"
                                   title="<?= $s->getSetting('currency_symbol') .
                                       ' ' . $translator->translate('per.item'); ?>">
                        </div>
                    </td>
                    <td>
                        <div>
                            <span class="text-muted"><?= $vat === '0' ? $translator
                                ->translate('tax.rate') :
                                    $translator->translate('vat.rate') ?></span>
                            <select disabled name="item_tax_rate_id"
                                class="form-control form-control-lg" data-bs-toggle =
                                    "tooltip" title="salesorder_item->tax_rate_id">
                                <?php
                    /**
                     * @var App\Infrastructure\Persistence\TaxRate\TaxRate $taxRate
                     */
                    foreach ($trR->findAllPreloaded() as $taxRate) { ?>
                                    <option value="<?php echo $taxRate->reqId(); ?>"
                                        <?php
                            $taxRatePercent = $taxRate->getTaxRatePercent();
                        $taxRatePercentNumber =
                            $numberHelper->formatAmount($taxRatePercent);
                        $taxRateName = $taxRate->getTaxRateName();
                        if ($item->getTaxRateId()
                            === $taxRate->reqId()) { ?>selected="selected"<?php } ?>>
                                        <?php
                        if (null !== $taxRatePercentNumber
                            && null !== $taxRateName) {
                            echo  Html::encode($taxRatePercentNumber . '% - ' .
                                $taxRateName);
                        }
                        ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                    </td>
                    <td class="td-icon text-end td-vert-middle">
                    <?php if ($invEdit || $invView) { ?>
                        <a href="<?= $urlGenerator->generate('salesorderitem/edit',
                            ['id' => (string) $item->reqId()]) ?>"
                            class="btn btn-md btn-link">
                            <i class="bi bi-pencil"></i></a>
                    </td>
                    <?php } ?>
                </tr>
                <tr>
                    <td class="td-textarea">
                        <div>
                            <span class="text-muted" data-bs-toggle = "tooltip"
                                title="salesorder_item->description"><?= $translator
                                    ->translate('description'); ?></span>
                            <textarea disabled name="item_description"
                                class="form-control form-control-lg"
                                    ><?= Html::encode($item
                                        ->getDescription()); ?></textarea>
                        </div>
                    </td>
                    <td class="td-amount">
                        <div>
                            <span class="text-muted"><?= $translator
                                ->translate('product.unit');?></span>
                            <span class="text-muted"
                                name="item_product_unit"><?= $item
                                    ->getProductUnit();?></span>
                        </div>
                    </td>
                    <td class="td-amount td-vert-middle">
                        <span><?= $translator->translate('subtotal'); ?></span><br/>
                        <span name="subtotal" class="text-end"
                              data-bs-toggle = "tooltip"
                              title="salesorder_item_amount->subtotal">
                            <?= $numberHelper->formatCurrency(
                                $soiaR->repoSalesOrderItemAmountquery(
                                    $item->reqId()
                                )?->getSubtotal() ?? 0.00
                            ); ?>
                        </span>
                    </td>
                    <td class="td-amount td-vert-middle">
                        <span class="text-muted"><?= $vat === '0'
    ? $translator->translate('item.discount')
    : $translator->translate('cash.discount'); ?></span>
                        <span name="item_discount_total" class="text-end"
                              data-bs-toggle = "tooltip"
                              title="salesorder_item_amount->discount">
                            <?= $numberHelper->formatCurrency(
                                $soiaR->repoSalesOrderItemAmountquery(
                                    $item->reqId()
                                )?->getDiscount() ?? 0.00
                            ); ?>
                        </span>
                    </td>
                    <td class="td-amount td-vert-middle">
                        <span><?= $vat === '0' ? $translator->translate('tax')
                            : $translator->translate('vat.abbreviation')
                                ?></span><br/>
                        <span name="item_tax_total" class="text-end" data-bs-toggle =
                            "tooltip" title="salesorder_item_amount->tax_total">
                            <?= $numberHelper->formatCurrency($soiaR
                                ->repoSalesOrderItemAmountquery($item->reqId())
                                    ?->getTaxTotal() ?? 0.00); ?>
                        </span>
                    </td>
                    <td class="td-amount td-vert-middle">
                        <span><?= $translator->translate('total'); ?></span><br/>
                        <span name="item_total" class="text-end" data-bs-toggle =
                            "tooltip" title="salesorder_item_amount->total">
                            <?= $numberHelper->formatCurrency($soiaR
                                ->repoSalesOrderItemAmountquery($item->reqId())
                                    ?->getTotal() ?? 0.00); ?>
                        </span>
                    </td>
                </tr>
                </tbody>
            <?php $count = $count + 1;
} ?>
        </table>
    </div>
     <br>

    <div class='row'>
        <div class="col-12 col-md-4" quote_tax_rates="">

        </div>
        <div class="col-12 d-block d-sm-none"><br></div>

        <div class="col-12 col-md-6 offset-md-2 col-lg-4 offset-lg-4">
            <table class="table table-bordered text-end">
                <tr>
                    <td style="width: 40%;"><?= $translator
                        ->translate('subtotal'); ?></td>
                    <td style="width: 60%;" class="text-end" id="amount_subtotal"
                        data-bs-toggle = "tooltip"
                            title="<?= 'salesorder_amount->item_subtotal =  '
                                . 'salesorder_item(s)->subtotal - '
                                . 'salesorder_item(s)->discount'; ?>">
                            <?php echo $numberHelper->formatCurrency(
                                $so_amount->getItemSubtotal() ?? 0.00
                            ); ?></td>
                </tr>
                <tr>
                    <td>
                    <span><?= $vat === '1' ? $translator->translate('vat.break.down')
                        : $translator->translate('item.tax'); ?>
                    </span>
                    </td>
                    <td class="text-end" data-bs-toggle = "tooltip"
                        id="amount_item_tax_total"
                            title="quote_amount->item_tax_total"><?php echo
                                $numberHelper->formatCurrency(
                                    $so_amount->getItemTaxTotal() ?? 0.00
                                ); ?></td>
                </tr>
                <?php if ($vat === '0') { ?>
                <tr>
                    <td>
                        <?php if ($invEdit) { ?>
                            <a href="#add-quote-tax" data-bs-toggle="modal"
                                class="btn-xs"><i class="bi bi-plus-circle"></i></a>
                        <?php } ?>
                        <span>$translator->translate('quote.tax.rate'); ?></span>
                    </td>
                </tr>
                <?php } ?>
                <?php if (($so->getDiscountAmount() ?? 0.00) !== 0.00) { ?>
                <tr>
                    <td class="td-vert-middle"><?= $translator
                        ->translate('discount'); ?></td>
                    <td>
                        <div class="discount-field">
                            <div>
                                <input id="quote_discount_amount"
                                    name="quote_discount_amount"
                                       class="discount-option form-control text-end"
                                           data-bs-toggle = "tooltip"
                                               title="quote->discount_amount"
                                                   disabled
                                       value="<?= $numberHelper->formatAmount(
    $so->getDiscountAmount() !== 0.0 ? $so->getDiscountAmount() : 0.00
); ?>">
                                <span class="text-muted"><?= $s
                                    ->getSetting('currency_symbol'); ?>
                                </span>
                            </div>
                        </div>
                    </td>
                </tr>
                <?php } ?>
                <tr>
                    <td><b><?= $translator->translate('total'); ?></b></td>
                    <td class="text-end" id="amount_quote_total" data-bs-toggle =
                        "tooltip" title="quote_amount->total"><b><?php echo
                            $numberHelper->formatCurrency($so_amount->getTotal() ??
                                0.00); ?></b></td>
                </tr>
            </table>
        </div>
    </div>
    <hr>
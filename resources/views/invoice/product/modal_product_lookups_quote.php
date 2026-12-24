<?php

declare(strict_types=1);

use Yiisoft\Html\Html as H;
use Yiisoft\Html\Tag\Button;

/**
 * Related logic: see ...\src\Invoice\Quote\QuoteController function view $parameters['modal_choose_items']
 * Related logic: see ...\resources\views\invoice\product\_partial_product_table_modal.php
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var array $families
 * @var array $products
 * @var string $csrf
 * @var string $filter_product
 * @var string $default_item_tax_rate
 * @var string $partial_product_table_modal
 */
?>

<div id="modal-choose-items" class="modal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
               <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form>
                    <input type="hidden" name="_csrf" value="<?= $csrf ?>">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="filter_family_inv"><?= $translator->translate('any.family'); ?></label>
                            <div class="mb-3">
                                <select name="filter_family_quote" id="filter_family_quote" class="form-control form-control-lg">
                                    <option value="0"><?= $translator->translate('any.family'); ?></option>
                                    <?php
                                        /**
                                         * @var App\Infrastructure\Persistence\Family\Family $family
                                         */
                                        foreach ($families as $family) { ?>
                                        <option value="<?= $family->reqId(); ?>"
                                            <?php if (isset($filter_family)
    && $family->reqId() === $filter_family) {
                                                echo ' selected="selected"';
                                            } ?>>
                                            <?= H::encode($family->getFamilyName() ?? ''); ?>
                                        </option>
                                    <?php } ?>
                                </select>
                            </div>
                            <div class="mb-3 card border-primary">
                                <label for="filter_product_quote"><?= $translator->translate('product.name'); ?></label>
                                <input type="text" class="form-control form-control-lg" name="filter_product_quote" id="filter_product_quote"
                                       placeholder="<?= $translator->translate('product.name'); ?>"
                                       value="<?= $filter_product ?>">
                                <button type="button" id="filter-button-quote" class="btn btn-info"><?= $translator->translate('search.product'); ?></button>
                                <button type="button" id="product-reset-button-quote" class="btn btn-danger"><?= $translator->translate('reset'); ?></button>
                            </div>
                        </div>

                        <br/>

                        <div class="modal-header">
                                <!-- see src\Invoice\Asset\rebuild-1.13\js\modal-product-lookups.js line 64 -->
                                <!-- Note: The above js will pass selected products to invoice/product/selection_quote function -->
                                <button class="select-items-confirm-quote btn btn-success alignment:center" type="button" disabled>
                                    <i class="bi bi-check-lg"></i>
                                    <?= $translator->translate('submit'); ?>
                                </button>
                        </div>
                        <div id="product-lookup-table">
                            <?php
                               echo $partial_product_table_modal
?>
                        </div>
                    </div>
                    <div class="modal-footer">
                    <?php
                        echo  new Button()
                        ->addClass('btn btn-danger')
                        ->content($translator->translate('close'))
                        ->addAttributes(['data-bs-dismiss' => 'modal'])
                        ->render();
?>
                    </div>
                </form>
            </div>
            <div id="default_item_tax_rate" value="<?= $default_item_tax_rate; ?>"></div>
        </div>
    </div>
</div>
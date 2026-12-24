<?php

declare(strict_types=1);

namespace App\Invoice\QuoteItem;

use App\Infrastructure\Persistence\{
    QuoteItemAmount\QuoteItemAmount, Product\Product, Task\Task, QuoteItem\QuoteItem
};
use App\Invoice\
{
    Product\ProductRepository as PR,
    Quote\QuoteRepository as QR,
    QuoteItemAmount\QuoteItemAmountRepository as QIAR,
    QuoteItemAmount\QuoteItemAmountService as QIAS,
    Task\TaskRepository as TaskR,
    TaxRate\TaxRateRepository as TRR,
    Unit\UnitRepository as UR,
    QuoteItemAllowanceCharge\QuoteItemAllowanceChargeRepository as ACQIR,
};
use Yiisoft\Translator\TranslatorInterface as Translator;

final readonly class QuoteItemService
{
    public function __construct(
        private QuoteItemRepository $repository,
        // used to accumulate all the allowances and charges associated with the
        // individual quote item
        private ACQIR $acqiR,
        private QR $qR,
        private TRR $tRR,
        private PR $pR,
        private TaskR $taskR,
    ) {
    }

    /**
     * @param array $array
     * @param QuoteItem $model
     * @return void
     */
    private function persist(array $array, QuoteItem $model): void
    {
        if (isset($array['quote_id'])) {
            $quote = $this->qR->repoQuoteUnLoadedquery(
                (int) $array['quote_id']
            );
            if ($quote) {
                $model->setQuote($quote);
            }
        }
        if (isset($array['tax_rate_id'])) {
            $tax_rate = $this->tRR->repoTaxRatequery(
                (int) $array['tax_rate_id']
            );
            if ($tax_rate) {
                $model->setTaxRate($tax_rate);
            }
        }
        if (isset($array['product_id'])) {
            $product = $this->pR->repoProductquery(
                (int) $array['product_id']
            );
            if ($product) {
                $model->setProduct($product);
            }
        }
        if (isset($array['task_id'])) {
            $task = $this->taskR->repoTaskquery(
                (int) $array['task_id']
            );
            if ($task) {
                $model->setTask($task);
            }
        }
    }

    // Related logic: QuoteController function quoteToQuoteItems
    public function addQuoteItemProductTask(
        QuoteItem $model,
        array $array,
        string $quote_id,
        QiAddProductTaskDeps $deps
    ): void {
        $this->persist($array, $model);
        $tax_rate_id = isset($array['tax_rate_id']) ? (int) $array['tax_rate_id'] : '';
        $model->setTaxRateId((int) $tax_rate_id);
        $product_id = (int) ($array['product_id'] ?? null);
        $task_id = (int) ($array['task_id'] ?? null);
        $model->setQuoteId((int) $quote_id);
        $product = $deps->pr->repoProductquery($product_id);
        if ($product) {
            $model->setProductId($product_id);
            $this->applyProductNameDescription(
                $model,
                $array,
                $product_id,
                $product,
                $deps->pr,
                $deps->translator
            );
        }
        $task = $deps->taskR->repoTaskquery($task_id);
        if ($task) {
            $model->setTaskId($task_id);
            $this->applyTaskNameDescription(
                $model,
                $array,
                $task_id,
                $task,
                $deps->taskR,
                $deps->translator
            );
        }
        $this->applyQuantityPriceDiscountOrder($model, $array);
        $this->applyProductUnit($model, $array, $deps->uR);
        $tax_rate_percentage = $this->taxratePercentage((int) $tax_rate_id, $deps->trr);
        $this->repository->save($model);
        if (isset($array['quantity'], $array['price'], $array['discount_amount']) &&
            null !== $tax_rate_percentage) {
            $this->saveQuoteItemAmount(
                $model->reqId(),
                (float) $array['quantity'],
                (float) $array['price'],
                (float) $array['discount_amount'],
                $tax_rate_percentage,
                $deps->qiar,
                $deps->qias
            );
        }
    }

    /**
     * @param bool $mergeIfExists When true, a product already present as a
     *     line on this quote has the new quantity added onto its existing
     *     line instead of creating a second line for the same product —
     *     see InvItemService::addInvItemProduct()'s matching docblock for
     *     why every other caller (quote-to-invoice, etc.) must leave this
     *     false.
     */
    // Used in product/saveProductLookupItemQuote when adding a quote via the modal
    public function addQuoteItemProduct(
        QuoteItem $model,
        array $array,
        string $quote_id,
        QiAddProductDeps $deps,
        bool $mergeIfExists = false,
    ): void {
        $product_id = (int) ($array['product_id'] ?? '');
        if ($mergeIfExists && $product_id > 0) {
            $existing = $this->repository->repoQuoteProductquery((int) $quote_id, $product_id);
            if (null !== $existing) {
                $this->mergeQuantityIntoExistingQuoteItem($existing, $array, $deps);
                return;
            }
        }
        $this->persist($array, $model);
        $tax_rate_id = isset($array['tax_rate_id']) ? (int) $array['tax_rate_id'] : '';
        $model->setTaxRateId((int) $tax_rate_id);
        $model->setProductId($product_id);
        $model->setQuoteId((int) $quote_id);
        $product = $deps->pr->repoProductquery($product_id);
        if ($product) {
            $this->applyProductNameDescription(
                $model,
                $array,
                $product_id,
                $product,
                $deps->pr,
                $deps->translator
            );
        }
        $this->applyQuantityPriceDiscountOrder($model, $array);
        $this->applyProductUnit($model, $array, $deps->uR);
        $tax_rate_percentage = $this->taxratePercentage((int) $tax_rate_id, $deps->trr);
        if ($product_id) {
            $this->repository->save($model);
            if (isset($array['quantity'], $array['price'], $array['discount_amount']) &&
                null !== $tax_rate_percentage) {
                $this->saveQuoteItemAmount(
                    $model->reqId(),
                    (float) $array['quantity'],
                    (float) $array['price'],
                    (float) $array['discount_amount'],
                    $tax_rate_percentage,
                    $deps->qiar,
                    $deps->qias
                );
            }
        }
    }

    /**
     * Adds the newly-requested quantity onto an already-existing line for
     * the same product rather than creating a second line. Price,
     * discount, tax rate, description, etc. are left exactly as they were
     * on the existing line — only the quantity (and, via
     * saveQuoteItemAmount(), the derived QuoteItemAmount) changes.
     */
    private function mergeQuantityIntoExistingQuoteItem(
        QuoteItem $existing,
        array $array,
        QiAddProductDeps $deps,
    ): void {
        $newQuantity = ($existing->getQuantity() ?? 0.0) + (float) ($array['quantity'] ?? 0);
        $existing->setQuantity($newQuantity);
        $this->repository->save($existing);

        $tax_rate_percentage = $this->taxratePercentage($existing->reqTaxRateId(), $deps->trr);
        if (null !== $tax_rate_percentage) {
            $this->saveQuoteItemAmount(
                $existing->reqId(),
                $newQuantity,
                $existing->getPrice() ?? 0.0,
                $existing->getDiscountAmount() ?? 0.0,
                $tax_rate_percentage,
                $deps->qiar,
                $deps->qias,
            );
        }
    }

    /**
     * @param QuoteItem $model
     * @param array $array
     * @param int $quote_id
     * @param TaskR $taskR
     * @param QIAR $qiar
     * @param QIAS $qias
     * @param TRR $trr
     * @return void
     */
    public function addQuoteItemTask(
        QuoteItem $model,
        array $array,
        int $quote_id,
        TaskR $taskR,
        QIAR $qiar,
        QIAS $qias,
        TRR $trr
    ): void {
        $this->persist($array, $model);

        // This function is used in task/selection_quote when
        // adding a new task from the modal
        $tax_rate_id = ((isset($array['tax_rate_id'])) ?
            (int) $array['tax_rate_id'] : '');
        $model->setTaxRateId((int) $tax_rate_id);
        $task_id = ((isset($array['task_id'])) ?
            (int) $array['task_id'] : '');

        $model->setTaskId((int) $task_id);

        $model->setQuoteId($quote_id);

        /** @var Task $task */
        $task = $taskR->repoTaskquery((int) $array['task_id']);
        $model->setName($task->getName() ?? '');

        // If the user has changed the description on the
        // form => override default task description
        if (isset($array['description'])) {
            $description = (string) $array['description'];
        } else {
            $description = $task->getDescription();
        }
        $model->setDescription($description ?: '');

        $model->setQuantity((float) $array['quantity'] ?: 1.00);
        $model->setProductUnit('');
        $model->setPrice((float) $array['price'] ?: 0.00);
        $model->setDiscountAmount(
            (float) $array['discount_amount'] ?: 0.00
        );
        $model->setOrder((int) $array['order'] ?: 0);

        $datetime = new \DateTime('now');
        $model->setDateAdded($datetime);
        $tax_rate_percentage = $this->taxratePercentage(
            (int) $tax_rate_id,
            $trr
        );
        if ($task_id > 0) {
            $this->repository->save($model);
            if (isset($array['quantity'], $array['price'],
                $array['discount_amount']) &&
                null !== $tax_rate_percentage) {
                /**
                 * Note: Although, at first glance, the allowances and charges
                 * do not appear to be here, they are in fact worked out with a
                 * $this->acqiR in the function below which creates their
                 * accumulative totals and saves it using the $qiar.
                 */
                $this->saveQuoteItemAmount(
                    $model->reqId(),
                    (float) $array['quantity'],
                    (float) $array['price'],
                    (float) $array['discount_amount'],
                    $tax_rate_percentage,
                    $qiar,
                    $qias
                );
            }
        }
    }

    /**
     * @param QuoteItem $model
     * @param array $array
     * @param string $quote_id
     * @param PR $pr
     * @param UR $uR
     * @param Translator $translator
     * @return int
     */
    public function saveQuoteItemProduct(
        QuoteItem $model,
        array $array,
        string $quote_id,
        PR $pr,
        UR $uR,
        Translator $translator
    ): int {
        $this->persist($array, $model);
        // see https://github.com/cycle/orm/issues/348
        if (isset($array['tax_rate_id'])) {
            $currentTaxRate = $model->getTaxRate();
            $model->setTaxRate(
                // LooseEqualityComparison
                $currentTaxRate?->reqId() === (int) $array['tax_rate_id']
                    ? $currentTaxRate : null
            );
        }
        $tax_rate_id = isset($array['tax_rate_id']) ? (int) $array['tax_rate_id'] : '';
        $model->setTaxRateId((int) $tax_rate_id);
        if (isset($array['product_id'])) {
            $currentProduct = $model->getProduct();
            $model->setProduct(
                // LooseEqualityComparison
                $currentProduct?->reqId() === (int) $array['product_id']
                    ? $currentProduct : null
            );
        }
        $product_id = isset($array['product_id']) ? (int) $array['product_id'] : '';
        $model->setProductId((int) $product_id);
        $model->setQuote(
            // LooseEqualityComparison
            $model->getQuote()?->reqId() === (int) $quote_id ? $model->getQuote()
                : null
        );
        $model->setQuoteId((int) $quote_id);
        $product = $pr->repoProductquery((int) $product_id);
        if (null !== $product && isset($array['product_id'])) {
            $this->applyProductNameDescription(
                $model,
                $array,
                (int) $product_id,
                $product,
                $pr,
                $translator
            );
        }
        $this->applyQuantityPriceDiscountOrder($model, $array);
        $model->setDiscountAmount((float) ($array['discount_amount'] ?? 0.00));
        $this->applyProductUnit($model, $array, $uR);
        if (isset($array['product_id'])) {
            $this->repository->save($model);
        }
        return (int) $tax_rate_id;
    }

    /**
     * @param QuoteItem $model
     * @param array $array
     * @param string $quote_id
     * @param TaskR $taskR
     * @return int
     */
    public function saveQuoteItemTask(
        QuoteItem $model,
        array $array,
        string $quote_id,
        TaskR $taskR
    ): int {
        $this->persist($array, $model);

        // This function is used in quoteitem/edit_task when
        // editing a task item on the quote view
        // see https://github.com/cycle/orm/issues/348
        if (isset($array['tax_rate_id'])) {
            $currentTaxRate = $model->getTaxRate();
            $model->setTaxRate(
                // LooseEqualityComparison
                $currentTaxRate?->reqId() === (int) $array['tax_rate_id']
                    ? $currentTaxRate : null
            );
        }
        $tax_rate_id = isset($array['tax_rate_id']) ? (int) $array['tax_rate_id'] : '';
        $model->setTaxRateId((int) $tax_rate_id);

        if (isset($array['task_id'])) {
            $currentTask = $model->getTask();
            $model->setTask(
                // LooseEqualityComparison
                $currentTask?->reqId() === (int) $array['task_id'] ? $currentTask
                    : null
            );
        }
        $task_id = isset($array['task_id']) ? (int) $array['task_id'] : '';

        $model->setTaskId((int) $task_id);

        $model->setQuoteId((int) $quote_id);

        /** @var Task $task */
        $task = $taskR->repoTaskquery((int) $array['task_id']);
        $model->setName($task->getName() ?? '');

        // If the user has changed the description on the
        // form => override default task description
        $description = isset($array['description'])
            ? (string) $array['description']
            : $task->getDescription();
        $model->setDescription($description ?: '');

        isset($array['quantity']) ?
            $model->setQuantity((float) $array['quantity']) : '';
        isset($array['price']) ?
            $model->setPrice((float) $array['price']) : '';
        isset($array['discount_amount']) ?
            $model->setDiscountAmount(
                (float) $array['discount_amount']
            ) : $model->setDiscountAmount(0.00);
        isset($array['order']) ?
            $model->setOrder((int) $array['order']) : '';
        $model->setProductUnit('');
        $model->setProductUnitId(0);

        if (isset($array['task_id'])) {
            $this->repository->save($model);
        }
        // pass the tax_rate_id so that we can save the quote
        // item amount
        return (int) $tax_rate_id;
    }

    private function applyProductNameDescription(
        QuoteItem $model,
        array $array,
        int $product_id,
        Product $product,
        PR $pr,
        Translator $translator
    ): void {
        $name = $pr->repoCount($product_id) > 0 ? $product->getProductName() : null;
        $model->setName($name ?? '');
        $description = isset($array['description'])
            ? (string) $array['description']
            : ($product->getProductDescription() ?? '');
        $model->setDescription(
            $description !== '' ? $description : $translator->translate('not.available')
        );
    }

    private function applyTaskNameDescription(
        QuoteItem $model,
        array $array,
        int $task_id,
        Task $task,
        TaskR $taskR,
        Translator $translator
    ): void {
        $name = $taskR->repoCount($task_id) > 0 ? $task->getName() : null;
        $model->setName($name ?? '');
        $description = isset($array['description'])
            ? (string) $array['description']
            : $task->getDescription();
        $model->setDescription(
            $description !== '' ? $description : $translator->translate('not.available')
        );
    }

    private function applyQuantityPriceDiscountOrder(QuoteItem $model, array $array): void
    {
        if (isset($array['quantity'])) {
            $model->setQuantity((float) $array['quantity']);
        }
        if (isset($array['price'])) {
            $model->setPrice((float) $array['price']);
        }
        if (isset($array['discount_amount'])) {
            $model->setDiscountAmount((float) $array['discount_amount']);
        }
        if (isset($array['order'])) {
            $model->setOrder((int) $array['order']);
        }
    }

    private function applyProductUnit(QuoteItem $model, array $array, UR $uR): void
    {
        // product_unit_id is optional (not #[Required] on QuoteItemForm) --
        // normally auto-filled by quote.js when a product is picked, but a
        // submission that omits it (e.g. a product with no unit assigned)
        // must not crash the whole request. Found 2026-08-30 alongside the
        // isset()-guarded applyQuantityPriceDiscountOrder() just above,
        // which this now matches.
        if (!isset($array['product_unit_id'])) {
            return;
        }
        $unit = $uR->repoUnitquery((int) $array['product_unit_id']);
        if ($unit) {
            $model->setProductUnit($unit->getUnitName());
        }
        $model->setProductUnitId((int) $array['product_unit_id']);
    }

    /**
     * @param int $id
     * @param TRR $trr
     * @return float|null
     */
    public function taxratePercentage(int $id, TRR $trr): ?float
    {
        $taxrate = $trr->repoTaxRatequery($id);
        if ($taxrate) {
            return $taxrate->getTaxRatePercent();
        }
        return null;
    }

    /**
     * Enhanced: Recalculate QuoteItemAmount including all related allowance/charges.
     * @param int $quote_item_id
     * @param float $quantity
     * @param float $price
     * @param float $discount
     * @param float|null $tax_rate_percentage
     * @param QIAR $qiar
     * @param QIAS $qias
     */
    public function saveQuoteItemAmount(
        int $quote_item_id,
        float $quantity,
        float $price,
        float $discount,
        ?float $tax_rate_percentage,
        QIAR $qiar,
        QIAS $qias
    ): void {
        $qias_array = [];
        $qias_array['quote_item_id'] = $quote_item_id;
        $sub_total = $quantity * $price;
        $discount_total = $quantity * $discount;
        // Fetch all allowance/charges for this item
        $all_charges = 0.00;
        $all_charges_vat_or_tax = 0.00;
        $all_allowances = 0.00;
        $all_allowances_vat_or_tax = 0.00;
        $acqis = $this->acqiR->repoQuoteItemquery($quote_item_id);
        /** @var \App\Infrastructure\Persistence\QuoteItemAllowanceCharge\QuoteItemAllowanceCharge $acqi */
        foreach ($acqis as $acqi) {
            // LooseEqualityComparison
            if ($acqi->getAllowanceCharge()?->getIdentifier() === true) {
                $all_charges += (float) $acqi->getAmount();
                $all_charges_vat_or_tax += (float) $acqi->getVatOrTax();
            } else {
                $all_allowances += (float) $acqi->getAmount();
                $all_allowances_vat_or_tax += (float) $acqi->getVatOrTax();
            }
        }
        $qpIncAc = $sub_total + $all_charges - $all_allowances;
        if (null !== $tax_rate_percentage) {
            // Same rule as InvItemService::saveInvItemAmount(): the item's
            // rate applies to quantity x price less the cash settlement
            // discount only. Each allowance/charge contributes its own
            // vat_or_tax below, so taxing $qpIncAc here counted it twice.
            $current_tax_total = ($sub_total - $discount_total)
                * ($tax_rate_percentage / 100.00);
        } else {
            $current_tax_total = 0.00;
        }
        $all_vat_or_tax = $all_charges_vat_or_tax - $all_allowances_vat_or_tax;
        $new_tax_total = $current_tax_total + $all_vat_or_tax;
        $qias_array['discount'] = $discount_total;
        $qias_array['charge'] = $all_charges;
        $qias_array['allowance'] = $all_allowances;
        $qias_array['subtotal'] = $qpIncAc;
        $qias_array['taxtotal'] = $new_tax_total;
        $qias_array['total'] = $qpIncAc - $discount_total + $new_tax_total;
        if ($qiar->repoCount($quote_item_id) === 0) {
            $qias->saveQuoteItemAmountNoForm(new QuoteItemAmount(), $qias_array);
        } else {
            $quote_item_amount = $qiar->repoQuoteItemAmountquery($quote_item_id);
            if ($quote_item_amount) {
                $qias->saveQuoteItemAmountNoForm($quote_item_amount, $qias_array);
            }
        }
    }

    /**
     * @param array|QuoteItem $model
     */
    public function deleteQuoteItem(array|QuoteItem $model): void
    {
        $this->repository->delete($model);
    }
}

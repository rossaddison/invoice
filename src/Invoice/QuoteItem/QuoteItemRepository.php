<?php

declare(strict_types=1);

namespace App\Invoice\QuoteItem;

use App\Infrastructure\Persistence\QuoteItem\QuoteItem;
use Cycle\ORM\Select;
use Cycle\Database\Injection\Parameter;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<QuoteItem>
 */
final class QuoteItemRepository extends Select\Repository
{
    /**
     * @param Select<QuoteItem> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get quoteitems  without filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select()
                      ->load(['tax_rate','product','quote']);
        return $this->prepareDataReader($query);
    }

    /**
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function getReader(): EntityReader
    {
        return (new EntityReader($this->select()))
            ->withSort($this->getSort());
    }

    private function getSort(): Sort
    {
        return Sort::only(['id'])->withOrder(['id' => 'asc']);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|QuoteItem $quoteitem
     * @throws Throwable
     */
    public function save(array|QuoteItem $quoteitem): void
    {
        $this->entityWriter->write([$quoteitem]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|QuoteItem $quoteitem
     * @throws Throwable
     */
    public function delete(array|QuoteItem $quoteitem): void
    {
        $this->entityWriter->delete([$quoteitem]);
    }

    /**
     * @param Select<object> $query
     * @return EntityReader<array-key, array|object>
     */
    private function prepareDataReader(Select $query): EntityReader
    {
        return (new EntityReader($query))->withSort(
            Sort::only(['id'])
                ->withOrder(['id' => 'asc']),
        );
    }

    /**
     * @return QuoteItem|null
     *
     * @psalm-return QuoteItem|null
     */
    public function repoQuoteItemquery(int $id): ?QuoteItem
    {
        $query = $this->select()->load(['tax_rate','product','quote'])->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * Get all items id's that belong to a specific quote
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function repoQuoteItemIdquery(int $quote_id): EntityReader
    {
        $query = $this->select()
                      ->load(['tax_rate','product','quote'])
                      ->where(['quote_id' => $quote_id]);
        return $this->prepareDataReader($query);
    }

    /**
     * Get all items belonging to quote
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function repoQuotequery(int $quote_id): EntityReader
    {
        return $this->repoQuoteItemIdquery($quote_id);
    }

    /**
     * The existing line for this product on this quote, if one already
     * exists — used to merge a repeat "add product" action into the
     * existing line's quantity instead of creating a second one.
     *
     * @psalm-return QuoteItem|null
     */
    public function repoQuoteProductquery(int $quote_id, int $product_id): ?QuoteItem
    {
        $query = $this->select()
                      ->where(['quote_id' => $quote_id, 'product_id' => $product_id]);
        return $query->fetchOne() ?: null;
    }

    public function repoCount(int $quote_id): int
    {
        return $this->select()
                      ->where(['quote_id' => $quote_id])
                      ->count();
    }

    public function repoQuoteItemCount(int $id): int
    {
        return $this->select()
                      ->where(['id' => $id])
                      ->count();
    }

    /**
     * Get selection of quote items from all quote_items
     *
     * @param array $item_ids
     * @return EntityReader<array-key, array|object>
     */
    public function findinQuoteItems(array $item_ids): EntityReader
    {
        // Return empty result if no items are provided to avoid SQL syntax error
        if (empty($item_ids)) {
            return $this->prepareDataReader($this->select()->where('1=0'));
        }

        $query = $this->select()->where(['id' => ['in' => new Parameter($item_ids)]]);
        return $this->prepareDataReader($query);
    }
}

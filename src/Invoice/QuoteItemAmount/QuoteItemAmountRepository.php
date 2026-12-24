<?php

declare(strict_types=1);

namespace App\Invoice\QuoteItemAmount;

use App\Infrastructure\Persistence\QuoteItemAmount\QuoteItemAmount;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<QuoteItemAmount>
 */
final class QuoteItemAmountRepository extends Select\Repository
{
    /**
     * @param Select<QuoteItemAmount> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get quoteitemamounts  without filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select()->load('quote_item');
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
     * @param array|QuoteItemAmount $quoteitemamount
     * @throws Throwable
     */
    public function save(array|QuoteItemAmount $quoteitemamount): void
    {
        $this->entityWriter->write([$quoteitemamount]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|QuoteItemAmount $quoteitemamount
     * @throws Throwable
     */
    public function delete(array|QuoteItemAmount $quoteitemamount): void
    {
        $this->entityWriter->delete([$quoteitemamount]);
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
     * @return QuoteItemAmount|null
     *
     * @psalm-return QuoteItemAmount|null
     */
    public function repoQuoteItemAmountquery(int $quote_item_id): ?QuoteItemAmount
    {
        $query = $this->select()
                      ->load(['quote_item'])
                      ->where(['quote_item_id' => $quote_item_id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @param int $quote_item_id
     * @return int
     */
    public function repoCount(int $quote_item_id): int
    {
        $query = $this->select()
                      ->where(['quote_item_id' => $quote_item_id]);
        return $query->count();
    }
}

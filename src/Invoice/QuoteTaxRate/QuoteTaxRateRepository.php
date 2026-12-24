<?php

declare(strict_types=1);

namespace App\Invoice\QuoteTaxRate;

use App\Infrastructure\Persistence\QuoteTaxRate\QuoteTaxRate;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<QuoteTaxRate>
 */
final class QuoteTaxRateRepository extends Select\Repository
{
    /**
     * @param Select<QuoteTaxRate> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get quotetaxrates  without filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select()
                      ->load('quote')
                      ->load('tax_rate');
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
     * @param array|QuoteTaxRate $quotetaxrate
     * @throws Throwable
     */
    public function save(array|QuoteTaxRate $quotetaxrate): void
    {
        $this->entityWriter->write([$quotetaxrate]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|QuoteTaxRate $quotetaxrate
     * @throws Throwable
     */
    public function delete(array|QuoteTaxRate $quotetaxrate): void
    {
        $this->entityWriter->delete([$quotetaxrate]);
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

    //find all quote tax rates assigned to specific quote. Normally only one but just in case more than one assigned
    //used in quote/view to determine if a 'one-off'  quote tax rate acquired from tax rates is to be applied to the quote
    //quote tax rates are children of their parent tax rate and are normally used when all products use the same tax rate ie. no item tax
    /**
     * @param int $quote_id
     */
    public function repoCount(int $quote_id): int
    {
        return $this->select()
                      ->where(['quote_id' => $quote_id])
                      ->count();
    }

    //find a specific quotes tax rate, normally to delete
    /**
     * @return QuoteTaxRate|null
     *
     * @psalm-return QuoteTaxRate|null
     */
    public function repoQuoteTaxRatequery(int $id): ?QuoteTaxRate
    {
        $query = $this->select()
                      ->load('quote')
                      ->load('tax_rate')
                      ->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    // find all quote tax rates used for a specific quote normally to apply include_item_tax
    // (see function calculateQuoteTaxes in NumberHelper
    // load 'tax rate' so that we can use tax_rate_id through the BelongTo relation in the Entity
    // to access the parent tax rate table's percent name and percentage
    // which we will use in quote/view

    /**
     * @param int $quote_id
     * @return EntityReader<array-key, array|object>
     */
    public function repoQuotequery(int $quote_id): EntityReader
    {
        $query = $this->select()
                      ->load('tax_rate')
                      ->where(['quote_id' => $quote_id]);
        return $this->prepareDataReader($query);
    }

    /**
     * @return QuoteTaxRate|null
     *
     * @psalm-return QuoteTaxRate|null
     */
    public function repoTaxRatequery(int $tax_rate_id): ?QuoteTaxRate
    {
        $query = $this->select()
                      ->load('tax_rate')
                      ->where(['tax_rate_id' => $tax_rate_id]);
        return  $query->fetchOne() ?: null;
    }

    /** @return EntityReader<array-key, array|object> */
    public function repoGetQuoteTaxRateAmounts(int $quote_id): EntityReader
    {
        $query = $this->select()
                      ->where(['quote_id' => $quote_id]);
        return $this->prepareDataReader($query);
    }
}

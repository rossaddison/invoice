<?php

declare(strict_types=1);

namespace App\Invoice\SalesOrderTaxRate;

use App\Infrastructure\Persistence\SalesOrderTaxRate\SalesOrderTaxRate;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<SalesOrderTaxRate>
 */
final class SalesOrderTaxRateRepository extends Select\Repository
{
    /**
     * @param Select<SalesOrderTaxRate> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get salesordertaxrates  without filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select()
                      ->load('sales_order')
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
     * @param array|SalesOrderTaxRate $salesordertaxrate
     * @throws Throwable
     */
    public function save(array|SalesOrderTaxRate $salesordertaxrate): void
    {
        $this->entityWriter->write([$salesordertaxrate]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|SalesOrderTaxRate $salesordertaxrate
     * @throws Throwable
     */
    public function delete(array|SalesOrderTaxRate $salesordertaxrate): void
    {
        $this->entityWriter->delete([$salesordertaxrate]);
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

    //find all salesorder tax rates assigned to specific salesorder. Normally only one but just in case more than one assigned
    //used in salesorder/view to determine if a 'one-off'  salesorder tax rate acquired from tax rates is to be applied to the salesorder
    //salesorder tax rates are children of their parent tax rate and are normally used when all products use the same tax rate ie. no item tax
    /**
     * @param int $sales_order_id
     */
    public function repoCount(int $sales_order_id): int
    {
        return $this->select()
                      ->where(['sales_order_id' => $sales_order_id])
                      ->count();
    }

    //find a specific salesorders tax rate, normally to delete
    /**
     * @return SalesOrderTaxRate|null
     *
     * @psalm-return SalesOrderTaxRate|null
     */
    public function repoSalesOrderTaxRatequery(int $id): ?SalesOrderTaxRate
    {
        $query = $this->select()
                      ->load('sales_order')
                      ->load('tax_rate')
                      ->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    // find all salesorder tax rates used for a specific salesorder normally to apply include_item_tax
    // (see function calculateSalesorderTaxes in NumberHelper
    // load 'tax rate' so that we can use tax_rate_id through the BelongTo relation in the Entity
    // to access the parent tax rate table's percent name and percentage
    // which we will use in salesorder/view

    /**
     * @param int $sales_order_id
     * @return EntityReader<array-key, array|object>
     */
    public function repoSalesOrderquery(int $sales_order_id): EntityReader
    {
        $query = $this->select()
                      ->load('tax_rate')
                      ->where(['sales_order_id' => $sales_order_id]);
        return $this->prepareDataReader($query);
    }

    /**
     * @return SalesOrderTaxRate|null
     *
     * @psalm-return SalesOrderTaxRate|null
     */
    public function repoTaxRatequery(int $tax_rate_id): ?SalesOrderTaxRate
    {
        $query = $this->select()
                      ->load('tax_rate')
                      ->where(['tax_rate_id' => $tax_rate_id]);
        return  $query->fetchOne() ?: null;
    }

    /** @return EntityReader<array-key, array|object> */
    public function repoGetSalesOrderTaxRateAmounts(int $sales_order_id): EntityReader
    {
        $query = $this->select()
                      ->where(['sales_order_id' => $sales_order_id]);
        return $this->prepareDataReader($query);
    }
}

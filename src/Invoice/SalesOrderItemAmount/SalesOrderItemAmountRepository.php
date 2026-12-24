<?php

declare(strict_types=1);

namespace App\Invoice\SalesOrderItemAmount;

use App\Infrastructure\Persistence\SalesOrderItemAmount\SalesOrderItemAmount;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<SalesOrderItemAmount>
 */
final class SalesOrderItemAmountRepository extends Select\Repository
{
    /**
     * @param Select<SalesOrderItemAmount> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get salesorderitemamounts  without filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select()
                      ->load('sales_order_item');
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
     * @param array|SalesOrderItemAmount $salesorderitemamount
     * @throws Throwable
     */
    public function save(array|SalesOrderItemAmount $salesorderitemamount): void
    {
        $this->entityWriter->write([$salesorderitemamount]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|SalesOrderItemAmount $salesorderitemamount
     * @throws Throwable
     */
    public function delete(array|SalesOrderItemAmount $salesorderitemamount): void
    {
        $this->entityWriter->delete([$salesorderitemamount]);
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
     * @return SalesOrderItemAmount|null
     *
     * @psalm-return SalesOrderItemAmount|null
     */
    public function repoSalesOrderItemAmountquery(int $sales_order_item_id): ?SalesOrderItemAmount
    {
        $query = $this->select()
                      ->load(['sales_order_item'])
                      ->where(['sales_order_item_id' => $sales_order_item_id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @param int $sales_order_item_id
     * @return int
     */
    public function repoCount(int $sales_order_item_id): int
    {
        $query = $this->select()
                      ->where(['sales_order_item_id' => $sales_order_item_id]);
        return $query->count();
    }
    /**
     * The tax the sales order's items add up to.
     */
    public function repoItemTaxTotalForSalesOrder(int $sales_order_id): float
    {
        $tax = 0.00;
        $query = $this->select()
                      ->load(['sales_order_item'])
                      ->where([
                          'sales_order_item.sales_order_id' => $sales_order_id,
                      ]);
        $amounts = $query->fetchAll();
        foreach ($amounts as $amount) {
            $tax += $amount->getTaxTotal() ?? 0.00;
        }
        return $tax;
    }
}

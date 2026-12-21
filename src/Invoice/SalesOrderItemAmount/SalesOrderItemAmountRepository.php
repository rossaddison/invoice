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
 * @template TEntity of SalesOrderItemAmount
 * @extends Select\Repository<TEntity>
 */
final class SalesOrderItemAmountRepository extends Select\Repository
{
    /**
     * @param Select<TEntity> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get salesorderitemamounts  without filter
     *
     * @psalm-return EntityReader
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select()
                      ->load('sales_order_item');
        return $this->prepareDataReader($query);
    }

    /**
     * @psalm-return EntityReader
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
     * @psalm-return TEntity|null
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
        /** @var list<SalesOrderItemAmount> $amounts */
        $amounts = $query->fetchAll();
        foreach ($amounts as $amount) {
            $tax += $amount->getTaxTotal() ?? 0.00;
        }
        return $tax;
    }
}

<?php

declare(strict_types=1);

namespace App\Invoice\SalesOrderItem;

use App\Infrastructure\Persistence\SalesOrderItem\SalesOrderItem;
use Cycle\ORM\Select;
use Cycle\Database\Injection\Parameter;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<SalesOrderItem>
 */
final class SalesOrderItemRepository extends Select\Repository
{
    /**
     * @param Select<SalesOrderItem> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get salesorderitems  without filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select()
                      ->load(['tax_rate','product','sales_order']);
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
     * @param array|SalesOrderItem $salesorderitem
     * @throws Throwable
     */
    public function save(array|SalesOrderItem $salesorderitem): void
    {
        $this->entityWriter->write([$salesorderitem]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|SalesOrderItem $salesorderitem
     * @throws Throwable
     */
    public function delete(array|SalesOrderItem $salesorderitem): void
    {
        $this->entityWriter->delete([$salesorderitem]);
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
     * @return SalesOrderItem|null
     *
     * @psalm-return SalesOrderItem|null
     */
    public function repoSalesOrderItemquery(int $id): ?SalesOrderItem
    {
        $query = $this->select()->load(['tax_rate','product','sales_order'])
                                ->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * Get all items id's that belong to a specific salesorder
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function repoSalesOrderItemIdquery(int $salesorder_id): EntityReader
    {
        $query = $this->select()
                      ->load(['tax_rate','product','sales_order'])
                      ->where(['sales_order_id' => $salesorder_id]);
        return $this->prepareDataReader($query);
    }

    /**
     * Get all items belonging to salesorder
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function repoSalesOrderquery(int $salesorder_id): EntityReader
    {
        return $this->repoSalesOrderItemIdquery($salesorder_id);
    }

    public function repoCount(int $salesorder_id): int
    {
        return $this->select()
                      ->where(['sales_order_id' => $salesorder_id])
                      ->count();
    }

    public function repoSalesOrderItemCount(int $id): int
    {
        return $this->select()
                      ->where(['id' => $id])
                      ->count();
    }

    /**
     * Get selection of salesorder items from all salesorder_items
     *
     * @param array $item_ids
     * @return EntityReader<array-key, array|object>
     */
    public function findinSalesOrderItems(array $item_ids): EntityReader
    {
        $query = $this->select()->where(['id' => ['in' => new Parameter($item_ids)]]);
        return $this->prepareDataReader($query);
    }
}

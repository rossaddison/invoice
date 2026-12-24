<?php

declare(strict_types=1);

namespace App\Invoice\SalesOrderItemAllowanceCharge;

use App\Infrastructure\Persistence\SalesOrderItemAllowanceCharge\{
    SalesOrderItemAllowanceCharge,
};
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<SalesOrderItemAllowanceCharge>
 */
final class SalesOrderItemAllowanceChargeRepository extends Select\Repository
{
    /**
     * @param Select<SalesOrderItemAllowanceCharge> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(
        Select $select,
        private readonly EntityWriter $entityWriter
    ) {
        parent::__construct($select);
    }

    /**
     * Get acsois  without filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select();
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

    /**
     * @return Sort
     */
    private function getSort(): Sort
    {
        return Sort::only(['id'])->withOrder(['id' => 'asc']);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|SalesOrderItemAllowanceCharge $acsoi
     * @psalm-param SalesOrderItemAllowanceCharge $acsoi
     * @throws Throwable
     */
    public function save(array|SalesOrderItemAllowanceCharge $acsoi): void
    {
        $this->entityWriter->write([$acsoi]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|SalesOrderItemAllowanceCharge $acsoi

     * @throws Throwable
     */
    public function delete(array|SalesOrderItemAllowanceCharge $acsoi): void
    {
        $this->entityWriter->delete([$acsoi]);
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
     * All item allowances or charges for this invoice
     * @param int $sales_order_id
     * @return EntityReader<array-key, array|object>
     */
    public function repoACSOquery(int $sales_order_id): EntityReader
    {
        $query = $this->select()
                      ->where(['sales_order_id' => $sales_order_id]);
        return $this->prepareDataReader($query);
    }

    /**
     * @param int $id
     * @psalm-return SalesOrderItemAllowanceCharge|null
     * @return SalesOrderItemAllowanceCharge|null
     */
    public function repoSalesOrderItemAllowanceChargequery(int $id): ?SalesOrderItemAllowanceCharge
    {
        $query = $this->select()
                      ->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @param int $id
     * @return int
     */
    public function repoCount(int $id): int
    {
        $query = $this->select()
                      ->where(['id' => $id]);
        return $query->count();
    }

    /**
     * @param int $sales_order_id
     * @return int
     */
    public function repoSalesOrderCount(int $sales_order_id): int
    {
        $query = $this->select()
                      ->where(['sales_order_id' => $sales_order_id]);
        return $query->count();
    }

    /**
     * @param int $sales_order_item_id
     * @return int
     */
    public function repoSalesOrderItemCount(int $sales_order_item_id): int
    {
        $query = $this->select()
                      ->where(['sales_order_item_id' => $sales_order_item_id]);
        return $query->count();
    }

    /**
     * All allowances and charges for this sales order item
     * @param int $sales_order_item_id
     * @return EntityReader<array-key, array|object>
     */
    public function repoSalesOrderItemquery(int $sales_order_item_id): EntityReader
    {
        $query = $this->select()
                      ->load('allowance_charge')
                      ->where(['sales_order_item_id' => $sales_order_item_id]);
        return $this->prepareDataReader($query);
    }

    /**
     * Used in SalesOrderController function multiplecopy
     * @return SalesOrderItemAllowanceCharge|null
     *
     * @psalm-return SalesOrderItemAllowanceCharge|null
     */
    public function repoSalesOrderItemOriginalquery(int $sales_order_item_id): ?SalesOrderItemAllowanceCharge
    {
        $query = $this->select()
                      ->load('allowance_charge')
                      ->where(['sales_order_item_id' => $sales_order_item_id]);
        return  $query->fetchOne() ?: null;
    }
}

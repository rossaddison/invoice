<?php

declare(strict_types=1);

namespace App\Invoice\SalesOrderAllowanceCharge;

use App\Infrastructure\Persistence\SalesOrderAllowanceCharge\{
    SalesOrderAllowanceCharge,
};
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<SalesOrderAllowanceCharge>
 */
final class SalesOrderAllowanceChargeRepository extends Select\Repository
{
    /**
     * @param Select<SalesOrderAllowanceCharge> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(
        Select $select,
        private readonly EntityWriter $entityWriter
    ) {
        parent::__construct($select);
    }

    /**
     * Get salesorderallowancecharges  without filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select()
                      ->load('allowance_charge');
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
     * @param array|SalesOrderAllowanceCharge $salesorderallowancecharge
     * @psalm-param SalesOrderAllowanceCharge $salesorderallowancecharge
     * @throws Throwable
     */
    public function save(
        array|SalesOrderAllowanceCharge $salesorderallowancecharge
    ): void {
        $this->entityWriter->write([$salesorderallowancecharge]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|SalesOrderAllowanceCharge $salesorderallowancecharge

     * @throws Throwable
     */
    public function delete(
        array|SalesOrderAllowanceCharge $salesorderallowancecharge
    ): void {
        $this->entityWriter->delete([$salesorderallowancecharge]);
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
     * @param int $id
     * @psalm-return SalesOrderAllowanceCharge|null
     * @return SalesOrderAllowanceCharge|null
     */
    public function repoSalesOrderAllowanceChargeLoadedquery(int $id): ?SalesOrderAllowanceCharge
    {
        $query = $this->select()
                      ->load('allowance_charge')
                      ->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @param int $salesorderNumber
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function repoSalesOrderNumberQuery(int $salesorderNumber): EntityReader
    {
        $query = $this->select()
                      ->load('sales_order')
                      ->where(['salesorder.number' => $salesorderNumber]);
        return $this->prepareDataReader($query);
    }

    /** @return EntityReader<array-key, array|object> */
    public function repoReasonCodeQuery(int $reasonCode): EntityReader
    {
        $query = $this->select()
                      ->load('allowance_charge')
                      ->where(['allowance_charge.reason_code' => $reasonCode]);
        return $this->prepareDataReader($query);
    }

    /** @return EntityReader<array-key, array|object> */
    public function repoReasonQuery(int $reason): EntityReader
    {
        $query = $this->select()
                      ->load('allowance_charge')
                      ->where(['allowance_charge.reason' => $reason]);
        return $this->prepareDataReader($query);
    }

    /**
     * @param int $sales_order_id
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function repoACSOquery(int $sales_order_id): EntityReader
    {
        $query = $this->select()
                      ->load('allowance_charge')
                      ->where(['sales_order_id' => $sales_order_id]);
        return $this->prepareDataReader($query);
    }

    public function getPackHandleShipTotal(int $salesorder_id): array
    {
        $all = $this->repoACSOquery($salesorder_id);
        $totalAmount = 0.00;
        $totalTax = 0.00;
        /**
         * @var SalesOrderAllowanceCharge $each
         */
        foreach ($all as $each) {
            $amount  = $each->getAmount();
            $tax = $each->getVatOrTax();
            if ($each->getAllowanceCharge()?->getIdentifier()) {
                $totalAmount += (float) $amount;
                $totalTax += (float) $tax;

            } else {
                $totalAmount -= (float) $amount;
                $totalTax -= (float) $tax;
            }
        }
        return ['totalAmount' => $totalAmount, 'totalTax' => $totalTax];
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

    public function repoACQCount(int $sales_order_id): int
    {
        $query = $this->select()
                      ->where(['sales_order_id' => $sales_order_id]);
        return $query->count();
    }
}

<?php

declare(strict_types=1);

namespace App\Invoice\InvAllowanceCharge;

use Cycle\ORM\Select;
use App\Infrastructure\Persistence\InvAllowanceCharge\InvAllowanceCharge;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<InvAllowanceCharge>
 */
final class InvAllowanceChargeRepository extends Select\Repository
{
    /**
     * @param Select<InvAllowanceCharge> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get invallowancecharges  without filter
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
     * @param array|InvAllowanceCharge $invallowancecharge
     * @psalm-param InvAllowanceCharge $invallowancecharge
     * @throws Throwable
     */
    public function save(array|InvAllowanceCharge $invallowancecharge): void
    {
        $this->entityWriter->write([$invallowancecharge]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|InvAllowanceCharge $invallowancecharge

     * @throws Throwable
     */
    public function delete(array|InvAllowanceCharge $invallowancecharge): void
    {
        $this->entityWriter->delete([$invallowancecharge]);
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
     * @psalm-return InvAllowanceCharge|null
     * @return InvAllowanceCharge|null
     */
    public function repoInvAllowanceChargeLoadedquery(int $id): ?InvAllowanceCharge
    {
        $query = $this->select()
                      ->load('allowance_charge')
                      ->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @param string $invNumber
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function repoInvNumberQuery(string $invNumber): EntityReader
    {
        $query = $this->select()
                      ->load('inv')
                      ->where(['inv.number' => $invNumber]);
        return $this->prepareDataReader($query);
    }

    /** @return EntityReader<array-key, array|object> */
    public function repoReasonCodeQuery(string $reasonCode): EntityReader
    {
        $query = $this->select()
                      ->load('allowance_charge')
                      ->where(['allowance_charge.reason_code' => $reasonCode]);
        return $this->prepareDataReader($query);
    }

    /** @return EntityReader<array-key, array|object> */
    public function repoReasonQuery(string $reason): EntityReader
    {
        $query = $this->select()
                      ->load('allowance_charge')
                      ->where(['allowance_charge.reason' => $reason]);
        return $this->prepareDataReader($query);
    }

    /**
     * @param int $inv_id
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function repoACIquery(int $inv_id): EntityReader
    {
        $query = $this->select()
                      ->load('allowance_charge')
                      ->where(['inv_id' => $inv_id]);
        return $this->prepareDataReader($query);
    }

    public function getPackHandleShipTotal(int $inv_id): array
    {
        $all = $this->repoACIquery($inv_id);
        $totalAmount = 0.00;
        $totalTax = 0.00;
        /**
         * @var InvAllowanceCharge $each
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

    public function repoACICount(int $inv_id): int
    {
        $query = $this->select()
                      ->where(['inv_id' => $inv_id]);
        return $query->count();
    }
}

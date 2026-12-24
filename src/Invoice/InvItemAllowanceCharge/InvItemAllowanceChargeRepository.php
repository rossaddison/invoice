<?php

declare(strict_types=1);

namespace App\Invoice\InvItemAllowanceCharge;

use App\Infrastructure\Persistence\InvItemAllowanceCharge\InvItemAllowanceCharge;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<InvItemAllowanceCharge>
 */
final class InvItemAllowanceChargeRepository extends Select\Repository
{
    /**
     * @param Select<InvItemAllowanceCharge> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get aciis  without filter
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
     * @param array|InvItemAllowanceCharge $acii
     * @psalm-param InvItemAllowanceCharge $acii
     * @throws Throwable
     */
    public function save(array|InvItemAllowanceCharge $acii): void
    {
        $this->entityWriter->write([$acii]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|InvItemAllowanceCharge $acii

     * @throws Throwable
     */
    public function delete(array|InvItemAllowanceCharge $acii): void
    {
        $this->entityWriter->delete([$acii]);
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
     * @param int $inv_id
     * @return EntityReader<array-key, array|object>
     */
    public function repoACIquery(int $inv_id): EntityReader
    {
        $query = $this->select()
                      ->where(['inv_id' => $inv_id]);
        return $this->prepareDataReader($query);
    }

    /**
     * @param int $id
     * @psalm-return InvItemAllowanceCharge|null
     * @return InvItemAllowanceCharge|null
     */
    public function repoInvItemAllowanceChargequery(int $id): ?InvItemAllowanceCharge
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
     * @param int $inv_id
     * @return int
     */
    public function repoInvCount(int $inv_id): int
    {
        $query = $this->select()
                      ->where(['inv_id' => $inv_id]);
        return $query->count();
    }

    /**
     * @param int $inv_item_id
     * @return int
     */
    public function repoInvItemCount(int $inv_item_id): int
    {
        $query = $this->select()
                      ->where(['inv_item_id' => $inv_item_id]);
        return $query->count();
    }

    /**
     * All allowances and charges for this invoice item
     * @param int $inv_item_id
     * @return EntityReader<array-key, array|object>
     */
    public function repoInvItemquery(int $inv_item_id): EntityReader
    {
        $query = $this->select()
                      ->load('allowance_charge')
                      ->where(['inv_item_id' => $inv_item_id]);
        return $this->prepareDataReader($query);
    }

    /**
     * Used in InvController function multiplecopy
     * @return InvItemAllowanceCharge|null
     *
     * @psalm-return InvItemAllowanceCharge|null
     */
    public function repoInvItemOriginalquery(int $inv_item_id): ?InvItemAllowanceCharge
    {
        $query = $this->select()
                      ->load('allowance_charge')
                      ->where(['inv_item_id' => $inv_item_id]);
        return  $query->fetchOne() ?: null;
    }
}

<?php

declare(strict_types=1);

namespace App\Invoice\InvCustom;

use App\Infrastructure\Persistence\InvCustom\InvCustom;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<InvCustom>
 */
final class InvCustomRepository extends Select\Repository
{
    /**
    * @param Select<InvCustom> $select
    * @param EntityWriter $entityWriter
    */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get invcustoms  without filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select()->load('custom_field')->load('inv');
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
     * @param array|InvCustom $invcustom
     * @throws Throwable
     */
    public function save(array|InvCustom $invcustom): void
    {
        $this->entityWriter->write([$invcustom]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|InvCustom $invcustom
     * @throws Throwable
     */
    public function delete(array|InvCustom $invcustom): void
    {
        $this->entityWriter->delete([$invcustom]);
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
     * @return InvCustom|null
     *
     * @psalm-return InvCustom|null
     */
    public function repoInvCustomquery(int $id): ?InvCustom
    {
        $query = $this->select()->load('custom_field')
                                ->load('inv')
                                ->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @return InvCustom|null
     *
     * @psalm-return InvCustom|null
     */
    public function repoFormValuequery(int $inv_id, int $custom_field_id): ?InvCustom
    {
        $query = $this->select()->where(['inv_id' => $inv_id])
                                ->andWhere(['custom_field_id' => $custom_field_id]);
        return  $query->fetchOne();
    }

    public function repoInvCustomCount(int $inv_id, int $custom_field_id): int
    {
        $query = $this->select()->where(['inv_id' => $inv_id])
                                ->andWhere(['custom_field_id' => $custom_field_id]);
        return $query->count();
    }

    public function repoInvCount(int $inv_id): int
    {
        $query = $this->select()->where(['inv_id' => $inv_id]);
        return $query->count();
    }

    /**
     * Get all fields that have been setup for a particular inv
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function repoFields(int $inv_id): EntityReader
    {
        $query = $this->select()->where(['inv_id' => $inv_id]);
        return $this->prepareDataReader($query);
    }
}

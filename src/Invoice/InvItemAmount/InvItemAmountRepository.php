<?php

declare(strict_types=1);

namespace App\Invoice\InvItemAmount;

use App\Infrastructure\Persistence\InvItemAmount\InvItemAmount;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<InvItemAmount>
 */
final class InvItemAmountRepository extends Select\Repository
{
    /**
     * @param Select<InvItemAmount> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get invitemamounts  without filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select()
                      ->load('inv_item');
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
     * @param array|InvItemAmount $invitemamount
     * @throws Throwable
     */
    public function save(array|InvItemAmount $invitemamount): void
    {
        $this->entityWriter->write([$invitemamount]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|InvItemAmount $invitemamount
     * @throws Throwable
     */
    public function delete(array|InvItemAmount $invitemamount): void
    {
        $this->entityWriter->delete([$invitemamount]);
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
     * @return InvItemAmount|null
     *
     * @psalm-return InvItemAmount|null
     */
    public function repoInvItemAmountquery(int $inv_item_id): ?InvItemAmount
    {
        $query = $this->select()
                      ->load(['inv_item'])
                      ->where(['inv_item_id' => $inv_item_id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @param int $inv_item_id
     * @return int
     */
    public function repoCount(int $inv_item_id): int
    {
        $query = $this->select()
                      ->where(['inv_item_id' => $inv_item_id]);
        return $query->count();
    }
}

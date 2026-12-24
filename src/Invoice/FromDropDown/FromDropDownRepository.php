<?php

declare(strict_types=1);

namespace App\Invoice\FromDropDown;

use App\Infrastructure\Persistence\FromDropDown\FromDropDown;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<FromDropDown>
 */
final class FromDropDownRepository extends Select\Repository
{
    /**
     * @param Select<FromDropDown> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get froms  without filter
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
     * @param array|FromDropDown $from
     * @psalm-param FromDropDown $from
     * @throws Throwable
     */
    public function save(array|FromDropDown $from): void
    {
        $this->entityWriter->write([$from]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|FromDropDown $from

     * @throws Throwable
     */
    public function delete(array|FromDropDown $from): void
    {
        $this->entityWriter->delete([$from]);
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
     * @psalm-return FromDropDown|null
     * @return FromDropDown|null
     */
    public function repoFromDropDownLoadedquery(int $id): ?FromDropDown
    {
        $query = $this->select()
                      ->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * Return the first available default
     * @psalm-return FromDropDown|null
     * @return FromDropDown|null
     */
    public function getDefault(): ?FromDropDown
    {
        $query = $this->select()
                      ->where(['default_email' => 1])
                      ->andWhere(['include' => 1])
                      ->limit(1);
        return $query->fetchOne() ?: null;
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
}

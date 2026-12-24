<?php

declare(strict_types=1);

namespace App\Invoice\UnitPeppol;

use App\Infrastructure\Persistence\UnitPeppol\UnitPeppol;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<UnitPeppol>
 */
final class UnitPeppolRepository extends Select\Repository
{
    /**
     * @param Select<UnitPeppol> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get unitpeppols  without filter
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
     * @param array|UnitPeppol $unitpeppol
     * @psalm-param UnitPeppol $unitpeppol
     * @throws Throwable
     */
    public function save(array|UnitPeppol $unitpeppol): void
    {
        $this->entityWriter->write([$unitpeppol]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|UnitPeppol $unitpeppol

     * @throws Throwable
     */
    public function delete(array|UnitPeppol $unitpeppol): void
    {
        $this->entityWriter->delete([$unitpeppol]);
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
     * @psalm-return UnitPeppol|null
     * @return UnitPeppol|null
     */
    public function repoUnitPeppolLoadedquery(int $id): ?UnitPeppol
    {
        $query = $this->select()
                      ->load('unit')
                      ->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @param int $unit_id
     * @return int
     */
    public function repoUnitCount(int $unit_id): int
    {
        $query = $this->select()
                      ->where(['unit_id' => $unit_id]);
        return $query->count();
    }

    public function repoUnit(int $unit_id): ?UnitPeppol
    {
        $query = $this->select()
                      ->where(['unit_id' => $unit_id]);
        return $query->fetchOne() ?: null;
    }

    public function repoUnitPeppolByCodeQuery(string $code): ?UnitPeppol
    {
        $query = $this->select()
                      ->where(['code' => $code]);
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

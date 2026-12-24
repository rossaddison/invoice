<?php

declare(strict_types=1);

namespace App\Invoice\Qa;

use App\Infrastructure\Persistence\Qa\Qa;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<Qa>
 */
final class QaRepository extends Select\Repository
{
    /**
     * @param Select<Qa> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(
        Select $select,
        private readonly EntityWriter $entityWriter
    ) {
        parent::__construct($select);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|Qa $qa
     * @throws Throwable
     */
    public function save(array|Qa $qa): void
    {
        $this->entityWriter->write([$qa]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|Qa $qa
     * @throws Throwable
     */
    public function delete(array|Qa $qa): void
    {
        $this->entityWriter->delete([$qa]);
    }

    /**
     * @param Select<object> $query
     * @return EntityReader<array-key, array|object>
     */
    private function prepareDataReader(Select $query): EntityReader
    {
        return (new EntityReader($query))->withSort(
            Sort::only(['id', 'question'])
                ->withOrder(['question' => 'asc']),
        );
    }

    /**
     * Get frequently asked questions without filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select();
        return $this->prepareDataReader($query);
    }

    /**
     * @return Qa|null
     *
     * @psalm-return Qa|null
     */
    public function repoQaQuery(int $id): ?Qa
    {
        $query = $this
            ->select()
            ->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    /** @return EntityReader<array-key, array|object> */
    public function findAllActive(): EntityReader
    {
        $query = $this->select()
                      ->where(['active' => '1']);
        return $this->prepareDataReader($query);
    }
}

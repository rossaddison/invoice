<?php

declare(strict_types=1);

namespace App\Invoice\ItemLookup;

use App\Infrastructure\Persistence\ItemLookup\ItemLookup;
use Cycle\ORM\Select;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<ItemLookup>
 */
final class ItemLookupRepository extends Select\Repository
{
    /**
     * @param Select<ItemLookup> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get itemlookups  without filter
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

    private function getSort(): Sort
    {
        return Sort::only(['id'])->withOrder(['id' => 'asc']);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|ItemLookup $itemlookup
     */
    public function save(array|ItemLookup $itemlookup): void
    {
        $this->entityWriter->write([$itemlookup]);
    }

    /**
     * @param array|ItemLookup $itemlookup
     */
    public function delete(array|ItemLookup $itemlookup): void
    {
        $this->entityWriter->delete([$itemlookup]);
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
     * @return ItemLookup|null
     */
    public function repoItemLookupquery(int $id): ?ItemLookup
    {
        $query = $this->select()->where(['id' => $id]);
        return  $query->fetchOne();
    }
}

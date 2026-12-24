<?php

declare(strict_types=1);

namespace App\Invoice\ClientNote;

use App\Infrastructure\Persistence\ClientNote\ClientNote;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<ClientNote>
 */
final class ClientNoteRepository extends Select\Repository
{
    /**
     * @param Select<ClientNote> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get clientnotes  without filter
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
     * @param array|ClientNote $clientnote
     * @throws Throwable
     */
    public function save(array|ClientNote $clientnote): void
    {
        $this->entityWriter->write([$clientnote]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|ClientNote $clientnote
     * @throws Throwable
     */
    public function delete(array|ClientNote $clientnote): void
    {
        $this->entityWriter->delete([$clientnote]);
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
     * @return ClientNote|null
     *
     * @psalm-return ClientNote|null
     */
    public function repoClientNotequery(int $id): ?ClientNote
    {
        $query = $this->select()->load('client')->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function repoClientquery(int $client_id): EntityReader
    {
        $query = $this->select()->load('client')->where(['client_id' => $client_id]);
        return $this->prepareDataReader($query);
    }

    public function repoClientNoteCount(int $client_id): int
    {
        return $this->select()
                      ->where(['client_id' => $client_id])
                      ->count();
    }
}

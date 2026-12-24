<?php

declare(strict_types=1);

namespace App\Invoice\ClientCustom;

use App\Infrastructure\Persistence\ClientCustom\ClientCustom;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<ClientCustom>
 */
final class ClientCustomRepository extends Select\Repository
{
    /**
     * @param Select<ClientCustom> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get clientcustoms  without filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select()
                ->load('client')
                ->load('custom_field');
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
     * @param array|ClientCustom $clientcustom
     * @throws Throwable
     */
    public function save(array|ClientCustom $clientcustom): void
    {
        $this->entityWriter->write([$clientcustom]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|ClientCustom $clientcustom
     * @throws Throwable
     */
    public function delete(array|ClientCustom $clientcustom): void
    {
        $this->entityWriter->delete([$clientcustom]);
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
     * @return ClientCustom|null
     */
    public function repoClientCustomquery(int $id): ?ClientCustom
    {
        $query = $this->select()
                      ->load('client')
                      ->load('custom_field')
                      ->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @param int $client_id
     * @return int
     */
    public function repoClientCount(int $client_id): int
    {
        $query = $this->select()
                      ->where(['client_id' => $client_id]);
        return $query->count();
    }

    /**
     * @param int $client_id
     * @param int $custom_field_id
     * @return ClientCustom|null
     */
    public function repoFormValuequery(int $client_id, int $custom_field_id): ?ClientCustom
    {
        $query = $this->select()
                      ->where(['client_id' => $client_id])
                      ->andWhere(['custom_field_id' => $custom_field_id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @param int $client_id
     * @param int $custom_field_id
     * @return int
     */
    public function repoClientCustomCount(int $client_id, int $custom_field_id): int
    {
        $query = $this->select()
                      ->where(['client_id' => $client_id])
                      ->andWhere(['custom_field_id' => $custom_field_id]);
        return $query->count();
    }

    /**
     * Get all fields that have been setup for a particular client
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function repoFields(int $client_id): EntityReader
    {
        $query = $this->select()->where(['client_id' => $client_id]);
        return $this->prepareDataReader($query);
    }
}

<?php

declare(strict_types=1);

namespace App\Invoice\DeliveryLocation;

use App\Infrastructure\Persistence\Client\Client;
use App\Infrastructure\Persistence\DeliveryLocation\DeliveryLocation;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<DeliveryLocation>
 */
final class DeliveryLocationRepository extends Select\Repository
{
    /**
     * @param Select<DeliveryLocation> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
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
     * @throws Throwable
     */
    public function save(DeliveryLocation $del): void
    {
        $this->entityWriter->write([$del]);
    }

    /**
     * @throws Throwable
     */
    public function delete(DeliveryLocation $del): void
    {
        $this->entityWriter->delete([$del]);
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
     * @psalm-return DeliveryLocation|null
     * @return DeliveryLocation|null
     */
    public function repoDeliveryLocationquery(int $id): ?DeliveryLocation
    {
        if ($id > 0) {
            $query = $this->select()->where(['id' => $id]);
            return  $query->fetchOne() ?: null;
        }
        return null;
    }

    /**
     * Get all delivery locations associated with a Client
     * @param int $client_id
     * @return EntityReader<array-key, array|object>
     */
    public function repoClientquery(int $client_id): EntityReader
    {
        $query = $this->select()
                      ->where(['client_id' => $client_id]);
        return $this->prepareDataReader($query);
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
     * @param int $inv_id
     * @return int
     */
    public function repoInvoiceCount(int $inv_id): int
    {
        $query = $this->select()
                      ->where(['inv_id' => $inv_id]);
        return $query->count();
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

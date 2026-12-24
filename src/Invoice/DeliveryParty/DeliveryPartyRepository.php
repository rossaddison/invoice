<?php

declare(strict_types=1);

namespace App\Invoice\DeliveryParty;

use App\Infrastructure\Persistence\DeliveryParty\DeliveryParty;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<DeliveryParty>
 */
final class DeliveryPartyRepository extends Select\Repository
{
    /**
     * @param Select<DeliveryParty> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get deliverypartys  without filter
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
     * @param array|DeliveryParty $deliveryparty
     * @psalm-param DeliveryParty $deliveryparty
     * @throws Throwable
     */
    public function save(array|DeliveryParty $deliveryparty): void
    {
        $this->entityWriter->write([$deliveryparty]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|DeliveryParty $deliveryparty

     * @throws Throwable
     */
    public function delete(array|DeliveryParty $deliveryparty): void
    {
        $this->entityWriter->delete([$deliveryparty]);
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
     * @psalm-return DeliveryParty|null
     * @return DeliveryParty|null
     */
    public function repoDeliveryPartyquery(int $id): ?DeliveryParty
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
}

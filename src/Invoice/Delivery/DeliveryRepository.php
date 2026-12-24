<?php

declare(strict_types=1);

namespace App\Invoice\Delivery;

use App\Infrastructure\Persistence\Delivery\Delivery;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<Delivery>
 */
final class DeliveryRepository extends Select\Repository
{
    /**
     * @param Select<Delivery> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get deliverys  without filter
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
     * @param array|Delivery $delivery
     * @psalm-param Delivery $delivery
     * @throws Throwable
     */
    public function save(array|Delivery $delivery): void
    {
        $this->entityWriter->write([$delivery]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|Delivery $delivery

     * @throws Throwable
     */
    public function delete(array|Delivery $delivery): void
    {
        $this->entityWriter->delete([$delivery]);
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
     * @psalm-return Delivery|null
     * @return Delivery|null
     */
    public function repoDeliveryquery(int $id): ?Delivery
    {
        $query = $this->select()
                      ->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @param int $inv_id
     * @return Delivery|null
     */
    public function repoPartyquery(int $inv_id): ?Delivery
    {
        $query = $this->select()
                      ->where(['inv_id' => $inv_id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @param int $inv_id
     * @return Delivery|null
     */
    public function repoInvoicequery(int $inv_id): ?Delivery
    {
        return $this->repoPartyquery($inv_id);
    }

    /**
     * @param int $inv_id
     * @return int
     */
    public function repoCountInvoice(int $inv_id): int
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

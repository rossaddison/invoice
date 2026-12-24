<?php

declare(strict_types=1);

namespace App\Invoice\PaymentMethod;

use App\Infrastructure\Persistence\PaymentMethod\PaymentMethod;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<PaymentMethod>
 */
final class PaymentMethodRepository extends Select\Repository
{
    /**
    * @param Select<PaymentMethod> $select
    *
    * @param EntityWriter $entityWriter
    */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get paymentmethods  without filter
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
     * @param array|PaymentMethod $paymentmethod
     * @throws Throwable
     */
    public function save(array|PaymentMethod $paymentmethod): void
    {
        $this->entityWriter->write([$paymentmethod]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|PaymentMethod $paymentmethod
     * @throws Throwable
     */
    public function delete(array|PaymentMethod $paymentmethod): void
    {
        $this->entityWriter->delete([$paymentmethod]);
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
     *
     * @return PaymentMethod|null
     *
     * @psalm-return PaymentMethod|null
     */
    public function repoPaymentMethodquery(int $id): ?PaymentMethod
    {
        $query = $this->select()
                      ->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @return PaymentMethod|null
     *
     * @psalm-return PaymentMethod|null
     */
    public function repoPaymentMethodByNameQuery(string $name): ?PaymentMethod
    {
        $query = $this->select()
                      ->where(['name' => $name]);
        return $query->fetchOne() ?: null;
    }

    /**
     * @param int $id
     * @return int
     */
    public function repoPaymentMethodqueryCount(int $id): int
    {
        return $this->select()
                      ->where(['id' => $id])
                      ->count();
    }

    /**
     * @return int
     */
    public function count(): int
    {
        return $this->select()
                      ->count();
    }

    /**
     * Get Payment Method with filter active
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllWithActive(int $active): EntityReader
    {
        if ($active < 2) {
            $query = $this->select()
                   ->where(['active' => $active]);
            return $this->prepareDataReader($query);
        }
        return $this->findAllPreloaded();
    }
}

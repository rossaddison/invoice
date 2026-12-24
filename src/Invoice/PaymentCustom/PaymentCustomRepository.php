<?php

declare(strict_types=1);

namespace App\Invoice\PaymentCustom;

use App\Infrastructure\Persistence\PaymentCustom\PaymentCustom;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<PaymentCustom>
 */
final class PaymentCustomRepository extends Select\Repository
{
    /**
    * @param Select<PaymentCustom> $select
    *
    * @param EntityWriter $entityWriter
    */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get paymentcustoms  without filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select()->load('payment')->load('custom_field');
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
     * @param array|PaymentCustom $paymentcustom
     * @throws Throwable
     */
    public function save(array|PaymentCustom $paymentcustom): void
    {
        $this->entityWriter->write([$paymentcustom]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|PaymentCustom $paymentcustom
     * @throws Throwable
     */
    public function delete(array|PaymentCustom $paymentcustom): void
    {
        $this->entityWriter->delete([$paymentcustom]);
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
     * @return PaymentCustom|null
     *
     * @psalm-return PaymentCustom|null
     */
    public function repoPaymentCustomquery(int $id): ?PaymentCustom
    {
        $query = $this->select()->load('payment')
            ->load('custom_field')
            ->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @return PaymentCustom|null
     *
     * @psalm-return PaymentCustom|null
     */
    public function repoFormValuequery(int $payment_id, int $custom_field_id): ?PaymentCustom
    {
        $query = $this->select()->where(['payment_id' => $payment_id])
                                ->andWhere(['custom_field_id' => $custom_field_id]);
        return  $query->fetchOne() ?: null;
    }

    public function repoPaymentCustomCount(int $payment_id, int $custom_field_id): int
    {
        $query = $this->select()->where(['payment_id' => $payment_id])
                                ->andWhere(['custom_field_id' => $custom_field_id]);
        return $query->count();
    }

    public function repoPaymentCount(int $payment_id): int
    {
        $query = $this->select()->where(['payment_id' => $payment_id]);
        return $query->count();
    }

    /**
     * Get all fields that have been setup for a particular payment
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function repoFields(int $payment_id): EntityReader
    {
        $query = $this->select()->where(['payment_id' => $payment_id]);
        return $this->prepareDataReader($query);
    }
}

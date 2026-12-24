<?php

declare(strict_types=1);

namespace App\Invoice\PaymentPeppol;

use App\Infrastructure\Persistence\PaymentPeppol\PaymentPeppol;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<PaymentPeppol>
 */
final class PaymentPeppolRepository extends Select\Repository
{
    /**
     * @param Select<PaymentPeppol> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get paymentpeppols  without filter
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
     * @param array|PaymentPeppol $paymentpeppol
     * @psalm-param PaymentPeppol $paymentpeppol
     * @throws Throwable
     */
    public function save(array|PaymentPeppol $paymentpeppol): void
    {
        $this->entityWriter->write([$paymentpeppol]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|PaymentPeppol $paymentpeppol

     * @throws Throwable
     */
    public function delete(array|PaymentPeppol $paymentpeppol): void
    {
        $this->entityWriter->delete([$paymentpeppol]);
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
     * @psalm-return PaymentPeppol|null
     * @return PaymentPeppol|null
     */
    public function repoPaymentPeppolLoadedquery(int $id): ?PaymentPeppol
    {
        $query = $this->select()->where(['id' => $id]);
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

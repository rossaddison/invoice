<?php

declare(strict_types=1);

namespace App\Invoice\Payment;

use App\Infrastructure\Persistence\Payment\Payment;
// Cycle
use Cycle\Database\Injection\Parameter;
use Cycle\ORM\Select;
// Yiisoft
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;
use Throwable;

/**
 * @extends Select\Repository<Payment>
 */
final class PaymentRepository extends Select\Repository implements PaymentRepositoryInterface
{
    /**
    * @param Select<Payment> $select
    * @param EntityWriter $entityWriter
    */
    public function __construct(
        Select $select,
        private readonly EntityWriter $entityWriter
    ) {
        parent::__construct($select);
    }

    /**
     * Get payments  without filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select()->load('inv')
                                ->load('payment_method');
        return $this->prepareDataReader($query);
    }

    // Find all payments associated with a user's clients ie. their client list / client_id_array

    /**
     * Get payments  with filter
     *
     * @param array $client_id_array
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findOneUserManyClientsPayments(array $client_id_array): EntityReader
    {
        $query = $this->select()
                      ->load('inv')
                      ->where(['inv.client_id' => ['in' => new Parameter($client_id_array)]]);
        return   $this->prepareDataReader($query);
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
     * @param array|Payment $payment
     * @throws Throwable
     */
    public function save(array|Payment $payment): void
    {
        $this->entityWriter->write([$payment]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|Payment $payment
     * @throws Throwable
     */
    public function delete(array|Payment $payment): void
    {
        $this->entityWriter->delete([$payment]);
    }

    /**
     * @param Select<object> $query
     * @return EntityReader<array-key, array|object>
     */
    private function prepareDataReader(Select $query): EntityReader
    {
        return (new EntityReader($query))->withSort(
            Sort::only(['id'])
                ->withOrder(['id' => 'desc']),
        );
    }

    /**
     * @psalm-return EntityReader<array-key, array<array-key, mixed>|object>
     */
    public function repoPaymentInvLoadedAll(int $list_limit)
    {
        $query = $this->select()
                      ->load('inv')
                      ->limit($list_limit);
        return  $this->prepareDataReader($query);
    }

    /**
     * @psalm-return EntityReader<array-key, array<array-key, mixed>|object>
     */
    public function repoPaymentAmountFilter(string $paymentAmount)
    {
        $query = $this->select()
                      ->where(['amount' => $paymentAmount]);
        return  $this->prepareDataReader($query);
    }

    /**
     * @psalm-return EntityReader<array-key, array<array-key, mixed>|object>
     */
    public function repoPaymentDateFilter(string $paymentDate)
    {
        $query = $this->select()
                      ->where(['payment_date' => $paymentDate]);
        return  $this->prepareDataReader($query);
    }

    /**
     * @psalm-return EntityReader<array-key, array<array-key, mixed>|object>
     */
    public function repoPaymentAmountWithDateFilter(
        string $paymentAmount,
        string $paymentDate
    ) {
        $query = $this->select()
                      ->where(['payment_date' => $paymentDate])
                      ->andWhere(['amount' => $paymentAmount]);
        return  $this->prepareDataReader($query);
    }

    /**
     * @return Payment|null
     *
     * @psalm-return Payment|null
     */
    public function repoPaymentquery(int $id): ?Payment
    {
        $query = $this->select()
                      ->load('inv')
                      ->load('payment_method')
                      ->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    public function repoPaymentLoadedFromToCount(string $from, string $to): int
    {
        return $this->select()
                      ->load('inv')
                      ->load('payment_method')
                      ->where('payment_date', '>=', $from)
                      ->andWhere('payment_date', '<=', $to)
                      ->count();
    }

    /** @return EntityReader<array-key, array|object> */
    public function repoPaymentLoadedFromTo(string $from, string $to): EntityReader
    {
        $query = $this->select()
                      ->load('inv')
                      ->load('payment_method')
                      ->where('payment_date', '>=', $from)
                      ->andWhere('payment_date', '<=', $to);
        return $this->prepareDataReader($query);
    }

    /**
     * Get payments  without filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function repoInvquery(int $inv_id): EntityReader
    {
        $query = $this->select()
                      ->where(['inv_id' => $inv_id]);
        return $this->prepareDataReader($query);
    }

    /**
     * The most recently recorded payment for this invoice, if any.
     */
    public function repoLatestPaymentForInvquery(int $inv_id): ?Payment
    {
        $payment = $this->select()
                      ->where(['inv_id' => $inv_id])
                      ->orderBy('id', 'DESC')
                      ->fetchOne();
        return $payment instanceof Payment ? $payment : null;
    }

    /**
     * @param int $inv_id
     * @return int
     */
    public function repoCount(int $inv_id): int
    {
        return $this->select()
                    ->where(['inv_id' => $inv_id])
                    ->count();
    }

    /**
     * The latest payment_date recorded against an invoice, used by the
     * home-care auto-invoice facility as the client's "last paid
     * date" anchor. Returns null if the invoice has no payment on file.
     *
     * @param int $inv_id
     * @return string|null Y-m-d date string
     */
    #[\Override]
    public function repoLatestPaymentDateForInvquery(int $inv_id): ?string
    {
        $payment = $this->select()
                      ->where(['inv_id' => $inv_id])
                      ->orderBy('payment_date', 'DESC')
                      ->fetchOne();
        if (!$payment instanceof Payment) {
            return null;
        }
        $paymentDate = $payment->getPaymentDate();
        if ($paymentDate instanceof \DateTimeImmutable) {
            return $paymentDate->format('Y-m-d');
        }
        return $paymentDate !== '' ? $paymentDate : null;
    }
}

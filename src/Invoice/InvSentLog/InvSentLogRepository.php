<?php

declare(strict_types=1);

namespace App\Invoice\InvSentLog;

use App\Infrastructure\Persistence\InvSentLog\InvSentLog;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<InvSentLog>
 */
final class InvSentLogRepository extends Select\Repository
{
    /**
     * @param Select<InvSentLog> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get invsentlogs  without filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select()
                      ->load('inv');
        return $this->prepareDataReader($query);
    }

    /**
     * Select all email logs sent by email to this user
     * One user can have more than one client e.g. Accountant paying off several client's invoices
     * @param int $user_id
     * @return EntityReader<array-key, array|object>
     */
    public function withUser(int $user_id): EntityReader
    {
        $query = $this->select()
                      ->load('inv')
                      ->where(['inv.user_id' => $user_id]);
        return $this->prepareDataReader($query);
    }

    /**
     * @return InvSentLog
     *
     * @psalm-return InvSentLog
     */
    public function repoInvSentLogLoadedquery(int $id): InvSentLog
    {
        $query = $this->select()
                      ->load('inv')
                      ->where(['id' => $id]);
        $log = $query->fetchOne();
        if (null === $log) {
            throw new \LogicException('InvSentLog ' . $id . ' not found.');
        }
        return $log;
    }

    /**
     * @param int $inv_id
     * @return EntityReader<array-key, array|object>
     */
    public function repoInvSentLogForEachInvoice(int $inv_id): EntityReader
    {
        $query = $this->select()
                      ->load('inv')
                      ->where(['inv_id' => $inv_id]);
        return $this->prepareDataReader($query);
    }

    /**
     * Used in: inv/index.php to determine how many emails have been sent for each invoice
     * @param int $inv_id
     * @return int
     */
    public function repoInvSentLogEmailedCountForEachInvoice(int $inv_id): int
    {
        $query = $this->select()
                      ->load('inv')
                      ->where(['inv_id' => $inv_id]);
        return $query->count();
    }

    /**
     * Load all email logs associated with this selected dropdown invoice number
     * @param string $invNumber
     * @return EntityReader<array-key, array|object>
     */
    public function filterInvNumber(string $invNumber): EntityReader
    {
        $select = $this->select()->load('inv');
        $query = $select->where(['inv.number' => ltrim(rtrim($invNumber))]);
        return $this->prepareDataReader($query);
    }

    /**
     * Load all email logs associated with this selected dropdown client id
     * @param int $client_id
     * @return EntityReader<array-key, array|object>
     */
    public function filterClient(int $client_id): EntityReader
    {
        $select = $this->select();
        $query = $select->where(['client_id' => $client_id]);
        return $this->prepareDataReader($query);
    }

    /**
     * Load all email logs associated with the selected invoice number and client id
     * @param string $invNumber
     * @param int $client_id
     * @return EntityReader<array-key, array|object>
     */
    public function filterInvNumberWithClient(string $invNumber, int $client_id): EntityReader
    {
        $select = $this->select()->load('inv');
        $query = $select->where(['client_id' => $client_id])->andWhere(['inv.number' => $invNumber]);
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
        return Sort::only(['id'])->withOrder(['id' => 'desc']);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|InvSentLog $invsentlog
     * @psalm-param InvSentLog $invsentlog
     * @throws Throwable
     */
    public function save(array|InvSentLog $invsentlog): void
    {
        $this->entityWriter->write([$invsentlog]);
    }

    /**
     * @param array|InvSentLog $invsentlog
     */
    public function delete(array|InvSentLog $invsentlog): void
    {
        $this->entityWriter->delete([$invsentlog]);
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
}

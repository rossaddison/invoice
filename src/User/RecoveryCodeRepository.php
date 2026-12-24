<?php

declare(strict_types=1);

namespace App\User;

use App\Infrastructure\Persistence\User\User;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<RecoveryCode>
 */
final class RecoveryCodeRepository extends Select\Repository
{
    /**
         * @param Select<RecoveryCode> $select
         * @param EntityWriter $entityWriter
         */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get backups  without filter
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
     * @param User $user
     * @return EntityReader<array-key, array|object>
     */
    public function findByUser(User $user): EntityReader
    {
        $userId = $user->reqId();
        $query = $this->select()
                ->where(['user_id' => $userId]);
        return $this->prepareDataReader($query);
    }

    /**
     * @param User $user
     * @return int
     */
    public function findByUserCount(User $user): int
    {
        $userId = $user->reqId();
        return $this->select()
                    ->where(['user_id' => $userId])
                    ->count();
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|RecoveryCode $backup
     * @psalm-param RecoveryCode $backup
     * @throws Throwable
     */
    public function save(array|RecoveryCode $backup): void
    {
        $this->entityWriter->write([$backup]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|RecoveryCode $backup

     * @throws Throwable
     */
    public function delete(array|RecoveryCode $backup): void
    {
        $this->entityWriter->delete([$backup]);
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
     * @param string $id
     * @psalm-return RecoveryCode|null
     * @return RecoveryCode|null
     */
    public function repoRecoveryCodeLoadedquery(string $id): ?RecoveryCode
    {
        $query = $this->select()->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @param string $id
     * @return int
     */
    public function repoCount(string $id): int
    {
        $query = $this->select()
                      ->where(['id' => $id]);
        return $query->count();
    }
}

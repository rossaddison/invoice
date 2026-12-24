<?php

declare(strict_types=1);

namespace App\Invoice\Contract;

use App\Infrastructure\Persistence\Contract\Contract;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<Contract>
 */
final class ContractRepository extends Select\Repository
{
    /**
     * @param Select<Contract> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get contracts  without filter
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
     * @param array|Contract $contract
     * @psalm-param Contract $contract
     * @throws Throwable
     */
    public function save(array|Contract $contract): void
    {
        $this->entityWriter->write([$contract]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|Contract $contract
     * @throws Throwable
     */
    public function delete(array|Contract $contract): void
    {
        $this->entityWriter->delete([$contract]);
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
     * @param int $id
     * @psalm-return Contract|null
     * @return Contract|null
     */
    public function repoContractquery(int $id): ?Contract
    {
        $query = $this->select()
                      ->load('client')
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

    /**
     * @param int $client_id
     * @return EntityReader<array-key, array|object>
     */
    public function repoClient(int $client_id): EntityReader
    {
        $query = $this->select()
                      ->where(['client_id' => $client_id]);
        return $this->prepareDataReader($query);
    }
}

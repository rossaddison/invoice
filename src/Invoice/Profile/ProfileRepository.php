<?php

declare(strict_types=1);

namespace App\Invoice\Profile;

use App\Infrastructure\Persistence\Profile\Profile;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<Profile>
 */
final class ProfileRepository extends Select\Repository
{
    /**
    * @param Select<Profile> $select
    * @param EntityWriter $entityWriter
    */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get profiles  without filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select()->load('company');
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
     * @param array|Profile $profile
     * @throws Throwable
     */
    public function save(array|Profile $profile): void
    {
        $this->entityWriter->write([$profile]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|Profile $profile
     * @throws Throwable
     */
    public function delete(array|Profile $profile): void
    {
        $this->entityWriter->delete([$profile]);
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
     * @return Profile|null
     *
     * @psalm-return Profile|null
     */
    public function repoProfilequery(int $id): ?Profile
    {
        $query = $this->select()->load('company')->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }
}

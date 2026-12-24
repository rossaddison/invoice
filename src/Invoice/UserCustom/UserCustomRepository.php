<?php

declare(strict_types=1);

namespace App\Invoice\UserCustom;

use App\Infrastructure\Persistence\UserCustom\UserCustom;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<UserCustom>
 */
final class UserCustomRepository extends Select\Repository
{
    /**
     * @param Select<UserCustom> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get usercustoms  without filter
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
     * @param array|UserCustom $usercustom
     * @throws Throwable
     */
    public function save(array|UserCustom $usercustom): void
    {
        $this->entityWriter->write([$usercustom]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|UserCustom $usercustom
     * @throws Throwable
     */
    public function delete(array|UserCustom $usercustom): void
    {
        $this->entityWriter->delete([$usercustom]);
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
     * @return UserCustom|null
     *
     * @psalm-return UserCustom|null
     */
    public function repoUserCustomquery(int $id): ?UserCustom
    {
        $query = $this->select()->load('user')->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }
}

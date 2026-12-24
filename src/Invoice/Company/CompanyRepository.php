<?php

declare(strict_types=1);

namespace App\Invoice\Company;

use App\Infrastructure\Persistence\Company\Company;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Filter\All;
use Yiisoft\Data\Reader\FilterInterface;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<Company>
 */
final class CompanyRepository extends Select\Repository
{
    /**
     * @param Select<Company> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get companys  without filter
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
     * @param array|Company $company
     * @throws Throwable
     */
    public function save(array|Company $company): void
    {
        $this->entityWriter->write([$company]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|Company $company
     * @throws Throwable
     */
    public function delete(array|Company $company): void
    {
        $this->entityWriter->delete([$company]);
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
     * @return Company|null
     *
     * @psalm-return Company|null
     */
    public function repoCompanyquery(int $id): ?Company
    {
        $query = $this->select()->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @return Company|null
     *
     * @psalm-return Company|null
     */
    public function repoCompanyActivequery(): ?Company
    {
        $query = $this->select()->where(['current' => '1']);
        return  $query->fetchOne() ?: null;
    }
}

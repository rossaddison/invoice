<?php

declare(strict_types=1);

namespace App\Invoice\CompanyPrivate;

use App\Infrastructure\Persistence\CompanyPrivate\CompanyPrivate;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<CompanyPrivate>
 */
final class CompanyPrivateRepository extends Select\Repository
{
    /**
     * @param Select<CompanyPrivate> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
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
    * @param array|CompanyPrivate $companyprivate
    * @throws Throwable
    */
    public function save(array|CompanyPrivate $companyprivate): void
    {
        $this->entityWriter->write([$companyprivate]);
    }

    /**
    * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
    * @param array|CompanyPrivate $companyprivate
    * @throws Throwable
    */
    public function delete(array|CompanyPrivate $companyprivate): void
    {
        $this->entityWriter->delete([$companyprivate]);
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
     * @return CompanyPrivate|null
     *
     * @psalm-return CompanyPrivate|null
     */
    public function repoCompanyPrivatequery(int $id): ?CompanyPrivate
    {
        $query = $this->select()->load('company')->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * Returns the CompanyPrivate record whose start_date/end_date range covers today.
     * Used by BacsPaymentService to read the current bank details.
     *
     * @return CompanyPrivate|null
     *
     * @psalm-return CompanyPrivate|null
     */
    public function repoCompanyPrivateActive(): ?CompanyPrivate
    {
        $today = (new \DateTimeImmutable('today'))->format('Y-m-d');
        $dated = $this->select()
                      ->load('company')
                      ->where('start_date', '<=', $today)
                      ->andWhere('end_date', '>=', $today)
                      ->fetchOne();
        if ($dated !== null) {
            return $dated;
        }
        return $this->select()
                    ->load('company')
                    ->orderBy('id', 'DESC')
                    ->fetchOne() ?: null;
    }

    /**
     * @return CompanyPrivate|null
     *
     * @psalm-return CompanyPrivate|null
     */
    public function repoCompanyquery(int $id): ?CompanyPrivate
    {
        $query = $this->select()
                      ->load('company')
                      ->where(['company_id' => $id]);
        return  $query->fetchOne() ?: null;
    }
}

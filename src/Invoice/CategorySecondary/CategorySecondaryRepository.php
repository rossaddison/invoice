<?php

declare(strict_types=1);

namespace App\Invoice\CategorySecondary;

use App\Infrastructure\Persistence\CategorySecondary\CategorySecondary;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<CategorySecondary>
 */
final class CategorySecondaryRepository extends Select\Repository
{
    /**
     * @param Select<CategorySecondary> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get categorysecondarys  without filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select()->load('category_primary');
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
     * @param array|CategorySecondary $categorysecondary
     * @psalm-param CategorySecondary $categorysecondary
     * @throws Throwable
     */
    public function save(array|CategorySecondary $categorysecondary): void
    {
        $this->entityWriter->write([$categorysecondary]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|CategorySecondary $categorysecondary

     * @throws Throwable
     */
    public function delete(array|CategorySecondary $categorysecondary): void
    {
        $this->entityWriter->delete([$categorysecondary]);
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

    /** @return EntityReader<array-key, array|object> */
    public function repoCategoryPrimaryIdQuery(?int $category_primary_id): EntityReader
    {
        $select = $this->select();
        $query = $select
                 ->where(['category_primary_id' => $category_primary_id]);
        return $this->prepareDataReader($query);
    }

    /**
     * @param int|null $id
     * @psalm-return CategorySecondary|null
     * @return CategorySecondary|null
     */
    public function repoCategorySecondaryQuery(?int $id): ?CategorySecondary
    {
        $query = $this->select()
                      ->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @param int $id
     * @psalm-return CategorySecondary|null
     * @return CategorySecondary|null
     */
    public function repoCategorySecondaryLoadedQuery(int $id): ?CategorySecondary
    {
        $query = $this->select()
                      ->load('category_primary')
                      ->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @return array<array-key, string>
     */
    public function optionsDataCategorySecondaries(): array
    {
        $categorySecondaries = $this->findAllPreloaded();
        $optionsDataCategorySecondaries = [];
        /**
         * @var CategorySecondary $categorySecondary
         */
        foreach ($categorySecondaries as $categorySecondary) {
            $categorySecondaryId = $categorySecondary->reqId();
            $optionsDataCategorySecondaries[$categorySecondaryId] =
                ($categorySecondary->getName() ?? '');
        }
        return $optionsDataCategorySecondaries;
    }

    /**
     * @return array<array-key, string>
     */
    public function optionsDataCategorySecondariesWithCategoryPrimaryId(
        int $category_primary_id
    ): array {
        $categorySecondaries = $this->repoCategoryPrimaryIdQuery(
            $category_primary_id
        );
        $optionsDataCategorySecondaries = [];
        /**
         * @var CategorySecondary $categorySecondary
         */
        foreach ($categorySecondaries as $categorySecondary) {
            $categorySecondaryId = $categorySecondary->reqId();
            $optionsDataCategorySecondaries[$categorySecondaryId] =
                ($categorySecondary->getName() ?? '');
        }
        return $optionsDataCategorySecondaries;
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

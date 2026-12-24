<?php

declare(strict_types=1);

namespace App\Invoice\CategoryPrimary;

use App\Infrastructure\Persistence\CategoryPrimary\CategoryPrimary;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<CategoryPrimary>
 */
final class CategoryPrimaryRepository extends Select\Repository
{
    /**
     * @param Select<CategoryPrimary> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(
        Select $select,
        private readonly EntityWriter $entityWriter
    ) {
        parent::__construct($select);
    }

    /**
     * Get categoryprimarys without filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select();
        return $this->prepareDataReader($query);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|CategoryPrimary $categoryPrimary
     * @throws Throwable
     */
    public function save(array|CategoryPrimary $categoryPrimary): void
    {
        $this->entityWriter->write([$categoryPrimary]);
    }

    /**
     * @param array|CategoryPrimary $categoryPrimary
     */
    public function delete(array|CategoryPrimary $categoryPrimary): void
    {
        $this->entityWriter->delete([$categoryPrimary]);
    }

    /**
     * @param Select<object> $query
     * @return EntityReader<array-key, array|object>
     */
    private function prepareDataReader(Select $query): EntityReader
    {
        return (new EntityReader($query))->withSort(
            Sort::only(['id', 'name'])
                ->withOrder(['name' => 'asc']),
        );
    }

    /**
     * @return CategoryPrimary|null
     *
     * @psalm-return CategoryPrimary|null
     */
    public function repoCategoryPrimaryQuery(?int $id): ?CategoryPrimary
    {
        $query = $this->select()
                      ->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * The lowest-id CategoryPrimary record, used as a pragmatic fallback by
     * flows (e.g. HomeCare signup) that must auto-create a CategorySecondary
     * for a "new area" with no admin present to pick a primary category.
     *
     * @return CategoryPrimary|null
     *
     * @psalm-return CategoryPrimary|null
     */
    public function repoFirstByIdQuery(): ?CategoryPrimary
    {
        $query = $this->select()->orderBy(['id' => 'asc']);
        return $query->fetchOne() ?: null;
    }

    /**
     * Whether another category primary already uses this calendar code (the check that stands in for a unique
     * index, see CategoryPrimary::$abbreviated_name_code).
     *
     * @param int|null $exceptId the category primary being saved, which may keep its own code
     */
    public function repoCodeInUse(string $code, ?int $exceptId = null): bool
    {
        $query = $this->select()->where(['abbreviated_name_code' => $code]);
        if (null !== $exceptId) {
            $query = $query->where('id', '!=', $exceptId);
        }
        return null !== ($query->fetchOne() ?: null);
    }

    /**
     * @return array<array-key, string> category primary id => name
     */
    public function optionsDataCategoryPrimaries(): array
    {
        $categoryPrimaries = $this->findAllPreloaded();
        $optionsDataCategoryPrimaries = [];
        /**
         * @var CategoryPrimary $categoryPrimary
         */
        foreach ($categoryPrimaries as $categoryPrimary) {
            $categoryPrimaryId = $categoryPrimary->reqId();
            $optionsDataCategoryPrimaries[$categoryPrimaryId]
                = ($categoryPrimary->getName() ?? '');
        }
        return $optionsDataCategoryPrimaries;
    }
}

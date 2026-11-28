<?php

declare(strict_types=1);

namespace App\Invoice\Family;

use App\Infrastructure\Persistence\Family\Family;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @template TEntity of Family
 * @extends Select\Repository<TEntity>
 */
final class FamilyRepository extends Select\Repository
{
    /**
     * @param Select<TEntity> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get families without filter
     *
     * @psalm-return EntityReader
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select();
        return $this->prepareDataReader($query);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|Family|null $family
     * @throws Throwable
     */
    public function save(array|Family|null $family): void
    {
        $this->entityWriter->write([$family]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|Family|null $family
     * @throws Throwable
     */
    public function delete(array|Family|null $family): void
    {
        $this->entityWriter->delete([$family]);
    }

    /**
     * @param Select $query
     * @return EntityReader
     */
    private function prepareDataReader(Select $query): EntityReader
    {
        return (new EntityReader($query))->withSort(
            Sort::only(['id', 'family_name'])
                ->withOrder(['family_name' => 'asc']),
        );
    }

    /**
     * @return Family|null
     *
     * @psalm-return TEntity|null
     */
    public function repoFamilyquery(int $family_id): ?Family
    {
        $query = $this
            ->select()
            ->where(['id' => $family_id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @param int $category_primary_id
     * @param int $category_secondary_id
     * @return EntityReader
     */
    public function repoCategoryPrimaryAndSecondaryQuery(
        int $category_primary_id,
        int $category_secondary_id
    ): EntityReader {
        $select = $this->select();
        $query = $select
                 ->where(['category_primary_id' => $category_primary_id])
                 ->andWhere(['category_secondary_id' => $category_secondary_id]);
        return $this->prepareDataReader($query);
    }

    public function repoCategorySecondaryIdQuery(int $category_secondary_id): EntityReader
    {
        $select = $this->select();
        $query = $select
                 ->where(['category_secondary_id' => $category_secondary_id]);
        return $this->prepareDataReader($query);
    }

    /**
     * All families as a plain id => name options list, unfiltered by category — used by the Dwelling
     * form's street dropdown.
     *
     * @return array<int, string>
     */
    public function optionsDataAllFamilyNames(): array
    {
        $families = $this->findAllPreloaded();
        $optionsDataFamilyNames = [];
        /**
         * @var Family $family
         */
        foreach ($families as $family) {
            $optionsDataFamilyNames[$family->reqId()] = ($family->getFamilyName() ?? '');
        }
        return $optionsDataFamilyNames;
    }

    /**
     * @return array
     */
    public function optionsDataFamilyNamesWithCategorySecondaryId(int $category_secondary_id): array
    {
        $familyNames = $this->repoCategorySecondaryIdQuery($category_secondary_id);
        $optionsDataFamilyNames = [];
        /**
         * @var Family $family
         */
        foreach ($familyNames as $family) {
            $familyId = $family->reqId();
            $optionsDataFamilyNames[$familyId] = ($family->getFamilyName() ?? '');
        }
        return $optionsDataFamilyNames;
    }

    /**
     * @return Family|null
     *
     * @psalm-return TEntity|null
     */
    public function withName(string $family_name): ?Family
    {
        $query = $this
            ->select()
            ->where(['family_name' => $family_name]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * Exact match against family_name AND category_secondary_id, used by the
     * HomeCare signup flow to resolve a customer-entered street name against
     * the runs/streets staff have already pre-entered. Both columns are
     * required so that two different runs which happen to share the same
     * street name, but belong to different secondary categories, are never
     * confused with one another.
     *
     * @return Family|null
     *
     * @psalm-return TEntity|null
     */
    public function repoFamilyByNameAndSecondaryCategoryQuery(string $name, int $categorySecondaryId): ?Family
    {
        $query = $this
            ->select()
            ->where('family_name', $name)
            ->andWhere('category_secondary_id', $categorySecondaryId);
        return $query->fetchOne() ?: null;
    }

    /**
     * Every family (street) with this exact name, whatever area (secondary category) it is filed under.
     *
     * @return list<Family>
     */
    public function repoFamiliesByNameQuery(string $name): array
    {
        $families = [];
        /** @var Family $family */
        foreach ($this->select()->where('family_name', $name)->orderBy('id', 'ASC')->fetchAll() as $family) {
            $families[] = $family;
        }
        return $families;
    }

    /**
     * Returns all families ordered by street_sort_order ASC, then family_name ASC.
     * Used exclusively by the cleaning-run street order drag-and-drop view.
     */
    public function findAllByStreetOrder(): EntityReader
    {
        $query = $this->select()
            ->orderBy(['street_sort_order' => 'asc', 'family_name' => 'asc']);
        return new EntityReader($query);
    }

    /**
     * @return int
     */
    public function repoTestDataCount(): int
    {
        return $this->select()
                    ->count();
    }
}

<?php

declare(strict_types=1);

namespace App\Invoice\Family;

use App\Infrastructure\Persistence\Family\Family;
use Cycle\Database\Injection\Parameter;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<Family>
 */
final class FamilyRepository extends Select\Repository
{
    /**
     * @param Select<Family> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get families without filter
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
     * @param array|Family $family
     * @throws Throwable
     */
    public function save(array|Family $family): void
    {
        $this->entityWriter->write([$family]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|Family $family
     * @throws Throwable
     */
    public function delete(array|Family $family): void
    {
        $this->entityWriter->delete([$family]);
    }

    /**
     * @param Select<object> $query
     * @return EntityReader<array-key, array|object>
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
     * @psalm-return Family|null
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
     * @return EntityReader<array-key, array|object>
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

    /** @return EntityReader<array-key, array|object> */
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
     * @psalm-return Family|null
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
     * @psalm-return Family|null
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
        foreach ($this->select()->where('family_name', $name)->orderBy('id', 'ASC')->fetchAll() as $family) {
            $families[] = $family;
        }
        return $families;
    }

    /**
     * The condition for "the streets of this category (primary, a run)". A street is in it when its own category_primary_id
     * says so or when its secondary category (an area of the run) belongs to it: the streets the run import, the sign-up
     * and the placeholder runs make are given only a secondary category, so their own primary id is empty.
     *
     * @param list<int> $secondaryIds the ids of the secondary categories (areas) of the primary category
     *
     * @return array<array-key, mixed>
     */
    public static function inCategoryPrimary(int $categoryPrimaryId, array $secondaryIds): array
    {
        if ([] === $secondaryIds) {
            return ['category_primary_id' => $categoryPrimaryId];
        }
        return ['@or' => [
            ['category_primary_id' => $categoryPrimaryId],
            ['category_secondary_id' => ['in' => new Parameter($secondaryIds)]],
        ]];
    }

    /**
     * Every street of one category (primary, a run), across all its areas, with its street order: the streets numbered
     * together when the run import orders them.
     *
     * @param list<int> $secondaryIds the ids of the secondary categories (areas) of the primary category
     * @return EntityReader<array-key, array|object>
     */
    public function repoStreetsOfCategoryPrimaryQuery(int $categoryPrimaryId, array $secondaryIds): EntityReader
    {
        return new EntityReader($this->select()->where(self::inCategoryPrimary($categoryPrimaryId, $secondaryIds)));
    }

    /**
     * Every family, or only those of one category primary (a run, including streets known only by an area of the run) and/or
     * one category secondary (an area) when those ids are above zero. Used by the family list filters.
     *
     * @param list<int> $secondaryIdsOfCategoryPrimary the secondary categories of $categoryPrimaryId (see inCategoryPrimary)
     * @return EntityReader<array-key, array|object>
     */
    public function findAllFiltered(
        int $categoryPrimaryId = 0,
        int $categorySecondaryId = 0,
        array $secondaryIdsOfCategoryPrimary = [],
    ): EntityReader {
        $query = $this->select();
        if ($categoryPrimaryId > 0) {
            $query = $query->where(self::inCategoryPrimary($categoryPrimaryId, $secondaryIdsOfCategoryPrimary));
        }
        if ($categorySecondaryId > 0) {
            $query = $query->where(['category_secondary_id' => $categorySecondaryId]);
        }
        return $this->prepareDataReader($query);
    }

    /**
     * Returns the families ordered by street_sort_order ASC, then family_name ASC: every family, or only the streets of
     * one category (primary, a run) and/or one secondary category (an area of the run) when those ids are above zero.
     * Used exclusively by the cleaning-run street order drag-and-drop view.
     *
     * @param list<int> $secondaryIdsOfCategoryPrimary the secondary categories of $categoryPrimaryId (see inCategoryPrimary)
     * @return EntityReader<array-key, array|object>
     */
    public function findAllByStreetOrder(
        int $categorySecondaryId = 0,
        int $categoryPrimaryId = 0,
        array $secondaryIdsOfCategoryPrimary = [],
    ): EntityReader {
        $query = $this->select();
        if ($categoryPrimaryId > 0) {
            $query = $query->where(self::inCategoryPrimary($categoryPrimaryId, $secondaryIdsOfCategoryPrimary));
        }
        if ($categorySecondaryId > 0) {
            $query = $query->where(['category_secondary_id' => $categorySecondaryId]);
        }
        $query = $query->orderBy(['street_sort_order' => 'asc', 'family_name' => 'asc']);
        return new EntityReader($query);
    }

    /**
     * The streets that have a postcode, for filling in their coordinates.
     *
     * @return list<Family>
     */
    public function repoStreetsWithPostcode(): array
    {
        /** @var list<Family> */
        return $this
            ->select()
            ->where('postcode', '!=', null)
            ->orderBy('id')
            ->fetchAll();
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

<?php

declare(strict_types=1);

namespace App\Invoice\Dwelling;

use App\Infrastructure\Persistence\Dwelling\Dwelling;
use Cycle\Database\Injection\Parameter;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<Dwelling>
 */
final class DwellingRepository extends Select\Repository
{
    /**
     * @param Select<Dwelling> $select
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
        return $this->prepareDataReader($this->select());
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|Dwelling $dwelling
     * @throws Throwable
     */
    public function save(array|Dwelling $dwelling): void
    {
        $this->entityWriter->write([$dwelling]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|Dwelling $dwelling
     * @throws Throwable
     */
    public function delete(array|Dwelling $dwelling): void
    {
        $this->entityWriter->delete([$dwelling]);
    }

    /**
     * @param Select<object> $query
     * @return EntityReader<array-key, array|object>
     */
    private function prepareDataReader(Select $query): EntityReader
    {
        return (new EntityReader($query))->withSort(
            Sort::only(['id', 'house_number_numeric'])
                ->withOrder(['house_number_numeric' => 'asc']),
        );
    }

    /**
     * @return Dwelling|null
     *
     * @psalm-return Dwelling|null
     */
    public function repoDwellingQuery(int $id): ?Dwelling
    {
        $query = $this
            ->select()
            ->where(['id' => $id]);
        return $query->fetchOne() ?: null;
    }

    /**
     * The dwelling list: the active ones, the inactive ones or ($active null) both, optionally on one street (a
     * $family_id of 0 is every street) and optionally only the pull points (?pull_point=1 on the list), in
     * house-number order. The list page shows the active ones until it is told otherwise.
     * @return EntityReader<array-key, array|object>
     */
    public function repoListQuery(
        ?bool $active,
        int $family_id = 0,
        bool $pullPointsOnly = false,
    ): EntityReader {
        $query = $this->select();
        if ($pullPointsOnly) {
            $query = $query->where(['pull_point' => true]);
        }
        if (null !== $active) {
            $query = $query->andWhere(['active' => $active]);
        }
        if ($family_id > 0) {
            $query = $query->andWhere(['family_id' => $family_id]);
        }
        return new EntityReader(
            $query->orderBy(['family_id' => 'asc', 'house_number_numeric' => 'asc', 'house_number_suffix' => 'asc']),
        );
    }

    /**
     * The active dwellings of several streets at once, street by street and in house-number order (12, 12A, 13): what a
     * street order run sheet lists under each street, in one query instead of one per street.
     *
     * @param list<int> $familyIds
     *
     * @return list<Dwelling>
     */
    public function repoActiveByFamilyIdsQuery(array $familyIds): array
    {
        if ([] === $familyIds) {
            return [];
        }
        return $this->select()
            ->where(['active' => true, 'family_id' => ['in' => new Parameter($familyIds)]])
            ->orderBy(['family_id' => 'asc', 'house_number_numeric' => 'asc', 'house_number_suffix' => 'asc'])
            ->fetchAll();
    }

    /**
     * All Dwellings on a given street (Family), ordered for round-walking: street position established by
     * Family.street_sort_order elsewhere, house order here by house_number_numeric then house_number_suffix
     * so "12" sorts before "12A" before "13" — a single string column couldn't do that.
     * @return EntityReader<array-key, array|object>
     */
    public function repoByFamilyIdQuery(int $family_id): EntityReader
    {
        $query = $this->select()
            ->where(['family_id' => $family_id])
            ->orderBy(['house_number_numeric' => 'asc', 'house_number_suffix' => 'asc']);
        return new EntityReader($query);
    }

    /**
     * The actual Dwelling row for a given street + house number, if one already exists — used by
     * {@see \App\Invoice\Dwelling\DwellingService::findOrCreateDwelling()} to resolve (not just detect)
     * an existing match. See {@see self::repoDwellingWithFamilyIdAndHouseNumberQuery()} for the
     * count-only variant used by bulk-generation dedup checks.
     *
     * @return Dwelling|null
     *
     * @psalm-return Dwelling|null
     */
    public function repoDwellingByFamilyIdAndHouseNumberQuery(
        int $family_id,
        int $house_number_numeric,
        ?string $house_number_suffix,
    ): ?Dwelling {
        $query = $this->select()
            ->where(['family_id' => $family_id])
            ->andWhere(['house_number_numeric' => $house_number_numeric])
            ->andWhere(['house_number_suffix' => $house_number_suffix]);
        return $query->fetchOne() ?: null;
    }

    /**
     * The named dwelling ("Rose Cottage": house number 0, the name kept as the flat/unit) of a street, if there is one.
     */
    public function repoDwellingByFamilyIdAndNameQuery(int $family_id, string $name): ?Dwelling
    {
        $query = $this->select()
            ->where(['family_id' => $family_id])
            ->andWhere(['house_number_numeric' => 0])
            ->andWhere(['flat_unit' => $name]);
        return $query->fetchOne() ?: null;
    }

    /**
     * Dedup guard for bulk generation (commalist/spreadsheet import) — mirrors
     * ProductRepository::repoProductWithFamilyIdQuery()'s role for the old Product-per-house approach.
     */
    public function repoDwellingWithFamilyIdAndHouseNumberQuery(
        int $family_id,
        int $house_number_numeric,
        ?string $house_number_suffix,
    ): int {
        $query = $this->select()
            ->where(['family_id' => $family_id])
            ->andWhere(['house_number_numeric' => $house_number_numeric])
            ->andWhere(['house_number_suffix' => $house_number_suffix]);
        return $query->count();
    }

    /**
     * Dwellings on a street excluding the given (already-claimed) ids — the worker canvassing dropdown's
     * "which houses can I sign up new interest at" list. Callers get the claimed-id list from
     * ClientRepository and pass it in here, composed at the service layer
     * ({@see \App\Invoice\Dwelling\DwellingService::repoUnclaimedDwellings()}) — this repository stays
     * self-contained and doesn't reach across into the Client table itself, matching every other
     * repository in this codebase. Not a stored flag on Dwelling — see the class docblock on
     * {@see Dwelling} for why.
     *
     * @param list<int> $claimedDwellingIds
     * @return EntityReader<array-key, array|object>
     */
    public function repoUnclaimedByFamilyIdQuery(int $family_id, array $claimedDwellingIds): EntityReader
    {
        $query = $this->select()
            ->where(['family_id' => $family_id]);
        if ($claimedDwellingIds !== []) {
            $query = $query->andWhere(['id' => ['not in' => new Parameter($claimedDwellingIds)]]);
        }
        $query = $query->orderBy(['house_number_numeric' => 'asc', 'house_number_suffix' => 'asc']);
        return new EntityReader($query);
    }

    /**
     * @return int
     */
    public function repoCount(int $id): int
    {
        return $this->select()
            ->where(['id' => $id])
            ->count();
    }
}

<?php

declare(strict_types=1);

namespace App\Invoice\Unit;

use App\Infrastructure\Persistence\Unit\Unit;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<Unit>
 */
final class UnitRepository extends Select\Repository
{
    /**
     * @param Select<Unit> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get units without filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select();
        return $this->prepareDataReader($query);
    }

    /**
     * The lowest-id Unit record, used as a pragmatic fallback by flows
     * (e.g. HomeCare signup) that must auto-create a Product with no admin
     * present to pick a unit.
     *
     * @return Unit|null
     *
     * @psalm-return Unit|null
     */
    public function repoFirstByIdQuery(): ?Unit
    {
        $query = $this->select()->orderBy(['id' => 'asc']);
        return $query->fetchOne() ?: null;
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|Unit $unit
     * @throws Throwable
     */
    public function save(array|Unit $unit): void
    {
        $this->entityWriter->write([$unit]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|Unit $unit
     * @throws Throwable
     */
    public function delete(array|Unit $unit): void
    {
        $this->entityWriter->delete([$unit]);
    }

    /**
     * @param Select<object> $query
     * @return EntityReader<array-key, array|object>
     */
    private function prepareDataReader(Select $query): EntityReader
    {
        return (new EntityReader($query))->withSort(
            Sort::only(['id', 'unit_name', 'unit_name_plrl'])
                ->withOrder(['unit_name' => 'asc']),
        );
    }

    /**
     * @param int $unit_id
     * @return int
     */
    public function repoCount(int $unit_id): int
    {
        return $this->select()
                      ->where(['id' => $unit_id])
                      ->count();
    }

    /**
     * @return Unit|null
     *
     * @psalm-return Unit|null
     */
    public function repoUnitquery(int $unit_id): ?Unit
    {
        $query = $this
            ->select()
            ->where(['id' => $unit_id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @param string $unit_name
     * @return Unit|null
     */
    public function withName(string $unit_name): ?Unit
    {
        $query = $this
            ->select()
            ->where(['unit_name' => $unit_name]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * Return either the singular unit name or the plural unit name,
     * depending on the quantity
     *
     * @param int $unit_id
     * @param int $quantity
     * @return string|Unit|null
     */
    public function singularOrPluralName(int $unit_id, int $quantity): string|Unit|null
    {
        if ($unit_id === 0) {
            return '';
        }

        $unit = $this->repoUnitquery($unit_id);

        if (!$unit) {
            return null;
        }

        return ($quantity === -1 || $quantity === 1)
            ? $unit->getUnitName()
            : $unit->getUnitNamePlrl();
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

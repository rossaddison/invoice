<?php

declare(strict_types=1);

namespace App\Invoice\ChangeLog;

use App\Infrastructure\Persistence\ChangeLog\ChangeLog;
use Cycle\ORM\Select;
use DateTimeImmutable;
use Yiisoft\Data\Cycle\Reader\EntityReader;

/**
 * Read side only: rows are written by ChangeLogWriter.
 *
 * @extends Select\Repository<ChangeLog>
 */
final class ChangeLogRepository extends Select\Repository
{
    /**
     * @return EntityReader<array-key, array|object> newest first
     */
    public function repoListQuery(ChangeLogFilter $filter): EntityReader
    {
        $query = $this->select()
            ->orderBy('changed_at', 'DESC')
            ->orderBy('id', 'DESC');
        $query = $this->byWhen($query, trim($filter->filterWhen ?? ''));
        $query = $this->byValue($query, 'entity_role', $filter->filterTable);
        $query = $this->byValue($query, 'entity_id', $filter->filterRecord);
        $query = $this->byValue($query, 'action', $filter->filterAction);
        $query = $this->byText($query, 'route', $filter->filterRoute);
        $query = $this->byText($query, 'changes', $filter->filterChanges);
        $query = $filter->userId() > 0
            ? $query->where('user_id', $filter->userId())
            : $query;
        $query = match ($filter->filterReverted) {
            'yes' => $query->where('reverted_at', '!=', null),
            'no' => $query->where('reverted_at', null),
            default => $query,
        };
        return new EntityReader($query);
    }

    /**
     * @param Select<ChangeLog> $query
     * @return Select<ChangeLog>
     */
    private function byValue(Select $query, string $column, ?string $value): Select
    {
        $wanted = trim($value ?? '');
        return $wanted === '' ? $query : $query->where($column, $wanted);
    }

    /**
     * @param Select<ChangeLog> $query
     * @return Select<ChangeLog>
     */
    private function byText(Select $query, string $column, ?string $value): Select
    {
        $wanted = trim($value ?? '');
        $like = '%' . $wanted . '%';
        return $wanted === '' ? $query : $query->where($column, 'like', $like);
    }

    /**
     * A day (2027-01-31) or a month (2027-01); anything else is ignored.
     *
     * @param Select<ChangeLog> $query
     * @return Select<ChangeLog>
     */
    private function byWhen(Select $query, string $when): Select
    {
        $day = DateTimeImmutable::createFromFormat('!Y-m-d', $when);
        $month = DateTimeImmutable::createFromFormat('!Y-m', $when);
        $from = $day !== false ? $day : $month;
        $shape = $day !== false ? 'Y-m-d' : 'Y-m';
        if ($from === false || $from->format($shape) !== $when) {
            return $query;
        }
        $to = $from->modify($day !== false ? '+1 day' : '+1 month');
        $query = $query->where('changed_at', '>=', $from);
        return $query->where('changed_at', '<', $to);
    }
}

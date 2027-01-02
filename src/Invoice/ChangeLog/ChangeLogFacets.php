<?php

declare(strict_types=1);

namespace App\Invoice\ChangeLog;

use Cycle\Database\DatabaseInterface;

/**
 * What is in the log, for the filter menus of the index: the people who
 * have made a change and the tables that have been changed.
 */
final readonly class ChangeLogFacets
{
    public function __construct(private DatabaseInterface $database)
    {
    }

    /**
     * @return list<int>
     */
    public function userIds(): array
    {
        $ids = [];
        foreach ($this->distinct('user_id') as $value) {
            $id = is_numeric($value) ? (int) $value : 0;
            $ids = $id > 0 ? [...$ids, $id] : $ids;
        }
        sort($ids);
        return $ids;
    }

    /**
     * @return list<string>
     */
    public function roles(): array
    {
        $roles = [];
        foreach ($this->distinct('entity_role') as $value) {
            $role = is_string($value) ? $value : '';
            $roles = $role !== '' ? [...$roles, $role] : $roles;
        }
        sort($roles);
        return $roles;
    }

    /**
     * @return list<bool|int|float|string|null>
     */
    private function distinct(string $column): array
    {
        $query = $this->database->select($column)->distinct();
        /** @var list<array<string, bool|int|float|string|null>> $rows */
        $rows = $query->from(ChangeLogWriter::TABLE)->fetchAll();
        return array_map(static fn (array $row) => $row[$column] ?? null, $rows);
    }
}

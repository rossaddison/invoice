<?php

declare(strict_types=1);

namespace App\Invoice\ChangeLog;

use App\Infrastructure\Persistence\ChangeLog\ChangeLog;
use Cycle\ORM\Select;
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
    public function repoListQuery(
        string $role = '',
        int $userId = 0,
    ): EntityReader {
        $query = $this->select()
            ->orderBy('changed_at', 'DESC')
            ->orderBy('id', 'DESC');
        $query = $role !== '' ? $query->where('entity_role', $role) : $query;
        $query = $userId > 0 ? $query->where('user_id', $userId) : $query;
        return new EntityReader($query);
    }
}

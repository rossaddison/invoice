<?php

declare(strict_types=1);

namespace App\Invoice\ChangeLog;

use Cycle\Database\DatabaseInterface;
use Cycle\ORM\SchemaInterface;
use Throwable;

/**
 * Writes the request's buffered changes to the change_log table once the
 * response has gone, so logging never slows the page or, if it fails,
 * breaks it. A plain insert is used, not the ORM, so the log can never
 * trigger the listener that feeds it.
 */
final readonly class ChangeLogWriter
{
    public const string TABLE = 'change_log';

    public function __construct(
        private ChangeLogBuffer $buffer,
        private DatabaseInterface $database,
        private ChangeLogActorInterface $actor,
        private SchemaInterface $schema,
    ) {
    }

    /**
     * @return int how many rows were written
     */
    public function flush(): int
    {
        $stored = [];
        foreach ($this->buffer->drain() as $change) {
            if ($change->wasStored() && $this->stillThere($change)) {
                $stored[] = $change;
            }
        }
        if ($stored === []) {
            return 0;
        }
        try {
            return $this->write($stored);
        } catch (Throwable $e) {
            error_log('change log not written: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * A create made inside an outer database transaction that was rolled
     * back after the ORM had saved it leaves no row, so it is not logged.
     * Only creates are checked (one cheap query each); an update or delete
     * of an existing record cannot be told apart this way.
     */
    private function stillThere(PendingChange $change): bool
    {
        $id = $change->entityId();
        if ($change->action !== ChangeLogAction::Create || $id === null) {
            return true;
        }
        try {
            /** @var string $table */
            $table = $this->schema->define($change->role, SchemaInterface::TABLE);
            $query = $this->database->select()->from($table);

            return $query->where($change->primaryKey, $id)->count() > 0;
        } catch (Throwable) {
            return true;
        }
    }

    /**
     * @param array<array-key, PendingChange> $changes
     */
    private function write(array $changes): int
    {
        $userId = $this->actor->userId();
        $route = $this->actor->route();
        // one transaction, so a request's rows are all written or none are
        $this->database->transaction(function () use ($changes, $userId, $route) {
            foreach ($changes as $change) {
                $this->database->insert(self::TABLE)->values([
                    'changed_at' => $change->at,
                    'user_id' => $userId,
                    'action' => $change->action->value,
                    'entity_role' => $change->role,
                    'entity_id' => $change->entityId(),
                    'route' => $route,
                    'changes' => self::encode($change),
                ])->run();
            }
        });
        return count($changes);
    }

    private static function encode(PendingChange $change): string
    {
        $flags = JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE;
        return json_encode($change->changes(), $flags);
    }
}

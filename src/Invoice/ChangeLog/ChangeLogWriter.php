<?php

declare(strict_types=1);

namespace App\Invoice\ChangeLog;

use Cycle\Database\DatabaseInterface;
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
    ) {
    }

    /**
     * @return int how many rows were written
     */
    public function flush(): int
    {
        $stored = [];
        foreach ($this->buffer->drain() as $change) {
            if ($change->wasStored()) {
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

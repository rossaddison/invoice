<?php

declare(strict_types=1);

namespace App\Invoice\ChangeLog;

use Cycle\Database\DatabaseInterface;
use Cycle\ORM\SchemaInterface;
use DateTimeImmutable;
use Throwable;

/**
 * Puts a logged update back, for an administrator who has confirmed it.
 *
 * Only an update that is still the latest word on the record is reversed:
 * every changed field must still hold the value the change gave it, so a
 * later edit is never overwritten. The old values are written with plain
 * queries inside one transaction, the reversal is logged as an update of its
 * own (which can itself be reverted), and the original row is stamped with
 * reverted_at and reverted_by_user_id instead of being removed.
 */
final readonly class ChangeReverter
{
    public function __construct(
        private DatabaseInterface $database,
        private SchemaInterface $schema,
        private ChangeLogActorInterface $actor,
    ) {
    }

    public function plan(int $logId): ChangeRevertPlan
    {
        $log = $this->logRow($logId);
        if ($log === null) {
            return new ChangeRevertPlan(ChangeRevertRefusal::Unreadable);
        }
        $changes = self::decode($log['changes']);
        $refusal = self::refusalFor($log, $changes);
        $entityId = $log['entity_id'];
        if ($refusal !== null || $changes === null || $entityId === null) {
            return new ChangeRevertPlan($refusal ?? ChangeRevertRefusal::Unreadable);
        }
        return $this->compare($log['entity_role'], $entityId, $changes);
    }

    public function revert(int $logId): ChangeRevertPlan
    {
        $plan = $this->plan($logId);
        if (!$plan->isPossible()) {
            return $plan;
        }
        return $this->database->transaction(function () use ($logId): ChangeRevertPlan {
            $plan = $this->plan($logId);
            if ($plan->isPossible()) {
                $this->apply($logId, $plan);
            }
            return $plan;
        });
    }

    private function apply(int $logId, ChangeRevertPlan $plan): void
    {
        $role = $plan->role;
        $back = [];
        $reversal = [];
        foreach ($plan->fields as $field => $values) {
            $back[$this->column($role, $field)] = $values['old'];
            $reversal[$field] = ['old' => $values['new'], 'new' => $values['old']];
        }
        $where = [$this->column($role, $this->primaryKey($role)) => $plan->entityId];
        $this->database->update($this->table($role), $back, $where)->run();
        $now = new DateTimeImmutable('now');
        $userId = $this->actor->userId();
        $this->database->insert(ChangeLogWriter::TABLE)->values([
            'changed_at' => $now,
            'user_id' => $userId,
            'action' => ChangeLogAction::Update->value,
            'entity_role' => $role,
            'entity_id' => $plan->entityId,
            'route' => $this->actor->route(),
            'changes' => json_encode($reversal, JSON_THROW_ON_ERROR),
        ])->run();
        $stamp = ['reverted_at' => $now, 'reverted_by_user_id' => $userId];
        $this->database->update(ChangeLogWriter::TABLE, $stamp, ['id' => $logId])->run();
    }

    /**
     * @param array<string, array{
     *     old: bool|int|float|string|null,
     *     new: bool|int|float|string|null,
     * }> $changes
     */
    private function compare(
        string $role,
        string $entityId,
        array $changes,
    ): ChangeRevertPlan {
        try {
            $current = $this->currentRow($role, $entityId);
            $fields = [];
            foreach ($changes as $field => $values) {
                $now = $current[$this->column($role, $field)] ?? null;
                $fields[$field] = ['current' => $now] + $values;
                if ($current !== null && !self::same($now, $values['new'])) {
                    return new ChangeRevertPlan(
                        ChangeRevertRefusal::ChangedSince,
                        $role,
                        $entityId,
                        $fields,
                    );
                }
            }
        } catch (Throwable) {
            return new ChangeRevertPlan(ChangeRevertRefusal::Unreadable, $role, $entityId);
        }
        $refusal = $current === null ? ChangeRevertRefusal::RecordMissing : null;
        return new ChangeRevertPlan($refusal, $role, $entityId, $fields);
    }

    /**
     * @param array{action: string, entity_role: string, entity_id: ?string,
     *     reverted_at: ?string, changes: ?string} $log
     * @param array<string, array{
     *     old: bool|int|float|string|null,
     *     new: bool|int|float|string|null,
     * }>|null $changes
     */
    private static function refusalFor(array $log, ?array $changes): ?ChangeRevertRefusal
    {
        return match (true) {
            $log['reverted_at'] !== null => ChangeRevertRefusal::AlreadyReverted,
            $log['action'] !== ChangeLogAction::Update->value => ChangeRevertRefusal::NotAnUpdate,
            $changes === null || $log['entity_id'] === null => ChangeRevertRefusal::Unreadable,
            self::hasMask($changes) => ChangeRevertRefusal::Masked,
            self::hasPaidStatus($changes) => ChangeRevertRefusal::PaidStatus,
            default => null,
        };
    }

    /**
     * Moving an invoice into or out of paid status also records a payment and
     * settles the balance, which a raw field reversal does not undo.
     *
     * @param array<string, array{
     *     old: bool|int|float|string|null,
     *     new: bool|int|float|string|null,
     * }> $changes
     */
    private static function hasPaidStatus(array $changes): bool
    {
        if (!isset($changes['status_id'])) {
            return false;
        }
        $values = $changes['status_id'];
        return self::text($values['old'] ?? '') === '4' || self::text($values['new'] ?? '') === '4';
    }

    /**
     * @param array<string, array{
     *     old: bool|int|float|string|null,
     *     new: bool|int|float|string|null,
     * }> $changes
     */
    private static function hasMask(array $changes): bool
    {
        foreach ($changes as $values) {
            $masked = $values['old'] === ChangeLogMasker::MASK;
            if ($masked || $values['new'] === ChangeLogMasker::MASK) {
                return true;
            }
        }
        return false;
    }

    /**
     * @return array{action: string, entity_role: string, entity_id: ?string,
     *     reverted_at: ?string, changes: ?string}|null
     */
    private function logRow(int $logId): ?array
    {
        $query = $this->database->select()->from(ChangeLogWriter::TABLE);
        /** @var list<array{action: string, entity_role: string,
         *     entity_id: ?string, reverted_at: ?string, changes: ?string}> $rows */
        $rows = $query->where('id', $logId)->limit(1)->fetchAll();
        return $rows[0] ?? null;
    }

    /**
     * @return array<string, bool|int|float|string|null>|null
     */
    private function currentRow(string $role, string $entityId): ?array
    {
        $pk = $this->column($role, $this->primaryKey($role));
        $query = $this->database->select()->from($this->table($role));
        /** @var list<array<string, bool|int|float|string|null>> $rows */
        $rows = $query->where($pk, $entityId)->limit(1)->fetchAll();
        return $rows[0] ?? null;
    }

    private function table(string $role): string
    {
        /** @var string $table */
        $table = $this->schema->define($role, SchemaInterface::TABLE);
        return $table;
    }

    private function primaryKey(string $role): string
    {
        /** @var string|list<string> $key */
        $key = $this->schema->define($role, SchemaInterface::PRIMARY_KEY);
        return is_string($key) ? $key : ($key[0] ?? 'id');
    }

    private function column(string $role, string $field): string
    {
        /** @var array<string, string> $columns */
        $columns = $this->schema->define($role, SchemaInterface::COLUMNS);
        return $columns[$field] ?? throw new \OutOfBoundsException($field);
    }

    /**
     * @return array<string, array{
     *     old: bool|int|float|string|null,
     *     new: bool|int|float|string|null,
     * }>|null
     */
    private static function decode(?string $json): ?array
    {
        /** @var array<string, array{old: bool|int|float|string|null,
         *     new: bool|int|float|string|null}>|null $decoded */
        $decoded = json_decode($json ?? '', true);
        return is_array($decoded) && $decoded !== [] ? $decoded : null;
    }

    private static function same(
        bool|int|float|string|null $current,
        bool|int|float|string|null $logged,
    ): bool {
        if ($current === null || $logged === null) {
            return $current === $logged;
        }
        $a = self::text($current);
        $b = self::text($logged);
        $number = is_numeric($a) && is_numeric($b) && (float) $a === (float) $b;
        return $a === $b || $number || self::sameDay($a, $b) || self::sameDay($b, $a);
    }

    /** a DATE column reads '2027-01-01', the log holds '2027-01-01 00:00:00' */
    private static function sameDay(string $day, string $moment): bool
    {
        return strlen($day) === 10 && $moment === $day . ' 00:00:00';
    }

    private static function text(bool|int|float|string $value): string
    {
        return is_bool($value) ? ($value ? '1' : '0') : (string) $value;
    }
}

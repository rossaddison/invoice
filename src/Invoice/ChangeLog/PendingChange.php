<?php

declare(strict_types=1);

namespace App\Invoice\ChangeLog;

use Cycle\ORM\Heap\Node;
use Cycle\ORM\Heap\State;
use DateTimeImmutable;

/**
 * One change the ORM has queued but not yet necessarily stored. The record
 * id of a create is only known once the insert has run, so the State is
 * kept and read again when the request has finished.
 */
final readonly class PendingChange
{
    /**
     * @param array<string, bool|int|float|string|null> $old
     * @param array<string, bool|int|float|string|null> $new
     */
    public function __construct(
        public string $role,
        public ChangeLogAction $action,
        public Node $node,
        public State $state,
        public string $primaryKey,
        public array $old,
        public array $new,
        public DateTimeImmutable $at,
    ) {
    }

    public function entityId(): ?string
    {
        $data = $this->state->getData();
        $key = $this->primaryKey;
        return is_scalar($data[$key] ?? null) ? (string) $data[$key] : null;
    }

    /**
     * False while the change is still only queued, or was rolled back (the
     * node falls back to its status before the run), so one that never ran
     * is not reported as made. A later operation on the same record (an
     * update then a delete) moves the shared State on to DELETED, and a
     * soft delete leaves it MANAGED, so both count as stored.
     */
    public function wasStored(): bool
    {
        $status = $this->node->getStatus();
        return $status === Node::MANAGED || $status === Node::DELETED;
    }

    /**
     * @return array<string, array{old: bool|int|float|string|null,
     *     new: bool|int|float|string|null}>
     */
    public function changes(): array
    {
        $keys = [...array_keys($this->old), ...array_keys($this->new)];
        $changes = [];
        foreach (array_unique($keys) as $field) {
            $was = $this->old[$field] ?? null;
            $now = $this->new[$field] ?? null;
            $changes[$field] = ['old' => $was, 'new' => $now];
        }
        return $changes;
    }
}

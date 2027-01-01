<?php

declare(strict_types=1);

namespace App\Invoice\ChangeLog;

use Cycle\ORM\Heap\Node;
use Cycle\ORM\Heap\State;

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
        public State $state,
        public string $primaryKey,
        public array $old,
        public array $new,
    ) {
    }

    public function entityId(): ?string
    {
        $data = $this->state->getData();
        $key = $this->primaryKey;
        return is_scalar($data[$key] ?? null) ? (string) $data[$key] : null;
    }

    /**
     * False when the transaction did not go through, so a change that was
     * rolled back is never reported as made.
     */
    public function wasStored(): bool
    {
        $done = $this->action === ChangeLogAction::Delete
            ? Node::DELETED
            : Node::MANAGED;
        return $this->state->getStatus() === $done;
    }

    /**
     * @return array<string, array{old: bool|int|float|string|null,
     *     new: bool|int|float|string|null}>
     */
    public function changes(): array
    {
        $fields = array_unique([
            ...array_keys($this->old),
            ...array_keys($this->new),
        ]);
        $changes = [];
        foreach ($fields as $field) {
            $changes[$field] = [
                'old' => $this->old[$field] ?? null,
                'new' => $this->new[$field] ?? null,
            ];
        }
        return $changes;
    }
}

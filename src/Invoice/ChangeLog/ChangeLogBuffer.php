<?php

declare(strict_types=1);

namespace App\Invoice\ChangeLog;

/**
 * Collects the changes made during one request. It does nothing until a
 * web request switches it on, so console commands and imports never fill
 * memory with changes nobody will write.
 */
final class ChangeLogBuffer
{
    /** @var list<PendingChange> */
    private array $pending = [];

    private bool $enabled = false;

    public function enable(): void
    {
        $this->enabled = true;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function add(PendingChange $change): void
    {
        if ($this->enabled) {
            $this->pending[] = $change;
        }
    }

    /**
     * @return list<PendingChange>
     */
    public function drain(): array
    {
        $changes = $this->pending;
        $this->pending = [];
        return $changes;
    }
}

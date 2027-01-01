<?php

declare(strict_types=1);

namespace App\Invoice\ChangeLog;

/**
 * Whether the ORM transaction that carried one change committed. Set by
 * ChangeOutcomeCommand, which Cycle's runner calls after a commit and on a
 * rollback, so a change the database rejected is never reported as made.
 */
final class ChangeOutcome
{
    private bool $committed = false;

    public function confirm(): void
    {
        $this->committed = true;
    }

    public function revoke(): void
    {
        $this->committed = false;
    }

    public function watcher(): ChangeOutcomeCommand
    {
        return new ChangeOutcomeCommand($this);
    }

    public function isCommitted(): bool
    {
        return $this->committed;
    }
}

<?php

declare(strict_types=1);

namespace App\Invoice\ChangeLog;

use Cycle\Database\DatabaseInterface;
use Cycle\ORM\Command\CompleteMethodInterface;
use Cycle\ORM\Command\RollbackMethodInterface;

 * Tells whether the ORM transaction that carried one change committed. It does
 * nothing itself. It is queued straight after the change
 * that does nothing itself. It is queued straight after the change
 * it watches: if that change throws, it never runs; if a later command in the
 * same run fails, the runner rolls it back; only when the whole run commits
 * does the runner complete it.
 */
final class ChangeOutcomeCommand implements
    CompleteMethodInterface,
    RollbackMethodInterface
{
    private bool $executed = false;

    private bool $committed = false;

    #[\Override]
    public function isReady(): bool
    {
        return true;
    }

    #[\Override]
    public function isExecuted(): bool
    {
        return $this->executed;
    }

    #[\Override]
    public function execute(): void
    {
        $this->executed = true;
    }

    #[\Override]
    public function getDatabase(): ?DatabaseInterface
    {
        return null;
    }

    #[\Override]
    public function complete(): void
    {
        $this->committed = true;
    }

    #[\Override]
    public function rollBack(): void
    {
        $this->committed = false;
    }

    public function isCommitted(): bool
    {
        return $this->committed;
    }
}

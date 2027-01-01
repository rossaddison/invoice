<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\ChangeLog;

use App\Invoice\ChangeLog\ChangeOutcome;
use App\Invoice\ChangeLog\ChangeOutcomeCommand;
use Testo\Assert;
use Testo\Test;

#[Test]
final class ChangeOutcomeCommandTest
{
    public function itStartsUnconfirmedAndNeedsNoDatabase(): void
    {
        $outcome = new ChangeOutcome();
        $command = new ChangeOutcomeCommand($outcome);

        Assert::true($command->isReady());
        Assert::false($command->isExecuted());
        Assert::same($command->getDatabase(), null);
        Assert::false($outcome->isCommitted());
        $command->execute();
        Assert::true($command->isExecuted());
    }

    public function completingConfirmsAndRollingBackRevokes(): void
    {
        $outcome = new ChangeOutcome();
        $command = new ChangeOutcomeCommand($outcome);

        $command->complete();
        Assert::true($outcome->isCommitted());
        $command->rollBack();
        Assert::false($outcome->isCommitted());
    }
}

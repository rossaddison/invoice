<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\ChangeLog;

use App\Invoice\ChangeLog\ChangeOutcomeCommand;
use Testo\Assert;
use Testo\Test;

#[Test]
final class ChangeOutcomeCommandTest
{
    public function itStartsUnconfirmedAndNeedsNoDatabase(): void
    {
        $command = new ChangeOutcomeCommand();

        Assert::true($command->isReady());
        Assert::false($command->isExecuted());
        Assert::same($command->getDatabase(), null);
        Assert::false($command->isCommitted());
        $command->execute();
        Assert::true($command->isExecuted());
    }

    public function completingConfirmsAndRollingBackRevokes(): void
    {
        $command = new ChangeOutcomeCommand();

        $command->complete();
        Assert::true($command->isCommitted());
        $command->rollBack();
        Assert::false($command->isCommitted());
    }
}

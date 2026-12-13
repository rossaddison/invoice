<?php

declare(strict_types=1);

namespace Tests\Testo\Command\Invoice;

use App\Command\Invoice\HomeCareRunAreaBackfillCommand;
use App\Invoice\HomeCareSchedule\RunAreaBackfill;
use Symfony\Component\Console\Tester\CommandTester;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Yii\Console\ExitCode;

/**
 * `php yii homecare/backfill-run-areas`: reports how many scheduled days were given a run area, and warns about
 * days whose sub-area no longer exists.
 *
 * @see HomeCareRunAreaBackfillCommand
 */
#[Test]
final class HomeCareRunAreaBackfillCommandTest
{
    /**
     * @param array{filled: int, orphaned: int} $result
     */
    private function tester(array $result): CommandTester
    {
        // a fixed wide terminal, so the output is not wrapped differently on CI
        putenv('COLUMNS=200');
        $backfill = TypedMock::of(RunAreaBackfill::class);
        $backfill->shouldReceive('run')->andReturn($result);

        return new CommandTester(new HomeCareRunAreaBackfillCommand($backfill));
    }

    private function display(CommandTester $tester): string
    {
        return (string) preg_replace('/\s+/', ' ', $tester->getDisplay());
    }

    public function itReportsTheDaysGivenAnArea(): void
    {
        $tester = $this->tester(['filled' => 4, 'orphaned' => 0]);

        Assert::same(ExitCode::OK, $tester->execute([]));
        Assert::true(str_contains($this->display($tester), '4 day(s) given a run area.'));
        Assert::false(str_contains($this->display($tester), 'no longer exists'));
    }

    public function itWarnsAboutDaysWhoseSubAreaIsGone(): void
    {
        $tester = $this->tester(['filled' => 1, 'orphaned' => 2]);

        Assert::same(ExitCode::OK, $tester->execute([]));
        Assert::true(str_contains($this->display($tester), '1 day(s) given a run area.'));
        Assert::true(str_contains($this->display($tester), '2 day(s) have a sub-area that no longer exists'));
    }
}

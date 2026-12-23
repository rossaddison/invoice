<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Chain;

use App\Invoice\Peppol\Console\PreparePeppolInvoiceCommand;
use Symfony\Component\Console\Tester\CommandTester;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\ChainPeppol;
use Tests\Testo\Support\ChainRun;

/**
 * yii peppol/prepare-invoice: a dry run changes nothing, --apply makes the
 * invoice ready, and a refusal leaves it alone.
 */
#[Test]
final class Stage6PrepareCommandTest
{
    private function tester(ChainRun $run): CommandTester
    {
        $run->world()->save();
        $command = $run->world()->get(PreparePeppolInvoiceCommand::class);
        return new CommandTester($command);
    }

    private function run(): ChainRun
    {
        $run = new ChainRun(1, null, '1', false);
        $run->execute();
        return $run;
    }

    private function peppolRows(ChainRun $run): int
    {
        $row = $run->world()->row('SELECT COUNT(*) AS n FROM client_peppol');
        return (int) (is_scalar($row['n']) ? $row['n'] : 0);
    }

    public function anUnknownInvoiceIsRefused(): void
    {
        $tester = $this->tester($this->run());
        $code = $tester->execute(['inv-id' => '0']);
        Assert::same($code, 65);
        Assert::true(str_contains($tester->getDisplay(), 'No invoice'));
    }

    public function aDryRunChangesNothing(): void
    {
        $run = $this->run();
        $before = $this->peppolRows($run);
        $tester = $this->tester($run);
        $code = $tester->execute(['inv-id' => (string) $run->invId]);
        Assert::same($code, 0);
        Assert::true(str_contains($tester->getDisplay(), 'Nothing was changed'));
        Assert::same($this->peppolRows($run), $before);
    }

    public function aRefusedConfirmationChangesNothing(): void
    {
        $run = $this->run();
        $before = $this->peppolRows($run);
        $tester = $this->tester($run);
        $tester->setInputs(['no']);
        $tester->execute(
            ['inv-id' => (string) $run->invId, '--apply' => true],
            ['interactive' => true],
        );
        Assert::same($this->peppolRows($run), $before);
        Assert::true(str_contains($tester->getDisplay(), 'Nothing was changed'));
    }

    public function applyingToAReadyInvoiceReportsItReady(): void
    {
        $run = $this->run();
        ChainPeppol::prepare($run);
        $tester = $this->tester($run);
        $code = $tester->execute(
            ['inv-id' => (string) $run->invId, '--apply' => true],
            ['interactive' => false],
        );
        Assert::same($code, 0);
        Assert::true(str_contains($tester->getDisplay(), 'Ready for Peppol'));
    }

    public function whatItCannotInventIsReportedAsStillMissing(): void
    {
        $run = $this->run();
        $tester = $this->tester($run);
        $code = $tester->execute(
            ['inv-id' => (string) $run->invId, '--apply' => true],
            ['interactive' => false],
        );
        Assert::same($code, 1);
        Assert::true(str_contains($tester->getDisplay(), 'still missing'));
    }
}

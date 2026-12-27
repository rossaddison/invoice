<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\HomeCareRunImport\Console;

use App\Invoice\HomeCareRunImport\Console\RunToSqlCommand;
use Symfony\Component\Console\Tester\CommandTester;
use Testo\Assert;
use Testo\Test;

/**
 * The console command reads run text from standard input and prints SQL.
 * Virtual data and invented tags only.
 */
#[Test]
final class RunToSqlCommandTest
{
    /** @var list<string> */
    private const array RUN = [
        'TEST RUN 1 JANUARY 2027',
        'TEST AVENUE  ZZ1 1AA TAGA',
        '1   Gate is round the back',
        '2',
        'SAMPLE ROAD ZZ2 1BB TAGB',
        '3   CANCELLED',
    ];

    /**
     * @param array<string, string> $options
     * @param list<string> $lines
     */
    private function run(array $options, array $lines = self::RUN): CommandTester
    {
        $tester = new CommandTester(new RunToSqlCommand());
        $tester->setInputs($lines);
        $tester->execute($options, ['capture_stderr_separately' => true]);

        return $tester;
    }

    public function itPrintsSqlForTheStreetsOnStandardInput(): void
    {
        $tester = $this->run([
            '--tags' => 'TAGB',
            '--contracted-tags' => 'TAGA',
            '--sector-area' => 'Test Area',
        ]);
        $out = $tester->getDisplay();

        Assert::same($tester->getStatusCode(), 0);
        Assert::true(str_contains($out, "('Test Avenue','ZZ1 1',"));
        Assert::true(str_contains($out, 'INSERT INTO category_primary'));
        Assert::true(str_contains($out, "('Sample Road',3,'','CANCELLED',1)"));
    }

    public function theTagsAreNotPartOfTheStreetName(): void
    {
        $out = $this->run(['--tags' => 'TAGB', '--contracted-tags' => 'TAGA'])
            ->getDisplay();

        Assert::false(str_contains($out, 'Taga'));
        Assert::false(str_contains($out, 'Tagb'));
    }

    public function aRunForAndAnAliasAreUsed(): void
    {
        $out = $this->run([
            '--run-for' => 'zz1:Alpha',
            '--alias' => 'Test Avenue=Sample Way',
            '--tags' => 'TAGA,TAGB',
        ])->getDisplay();

        Assert::true(str_contains($out, "('Sample Way','Alpha',"));
    }

    public function aRedactedNameIsLeftOutOfTheNotes(): void
    {
        $lines = ['TEST RUN', 'TEST ROAD ZZ1 1AA', '4   Virtualname waits'];
        $out = $this->run(['--redact' => 'Virtualname'], $lines)->getDisplay();

        Assert::false(str_contains($out, 'Virtualname'));
    }

    public function aCountThatDoesNotMatchIsWarnedAboutOnStandardError(): void
    {
        $lines = ['TEST RUN', 'TEST ROAD ZZ1 1AA (5)', '1', '2'];
        $tester = $this->run([], $lines);

        Assert::true(str_contains($tester->getErrorOutput(), 'Warning: '));
        Assert::same($tester->getStatusCode(), 0);
    }

    public function aNameUnderTwoSectorsIsWarnedAboutOnStandardError(): void
    {
        $lines = ['TEST RUN', 'MAIN ROAD ZZ1 1AA', '1', 'MAIN ROAD ZZ2 1AA', '2'];
        $tester = $this->run([], $lines);

        Assert::true(str_contains($tester->getErrorOutput(), 'Main Road'));
        Assert::same($tester->getStatusCode(), 0);
    }

    public function noInputIsAnErrorOnStandardError(): void
    {
        $tester = $this->run([], ['']);

        Assert::same($tester->getStatusCode(), 1);
        Assert::true(str_contains($tester->getErrorOutput(), 'Nothing on'));
    }
}

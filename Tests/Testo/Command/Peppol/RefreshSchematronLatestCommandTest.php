<?php

declare(strict_types=1);

namespace Tests\Testo\Command\Peppol;

use App\Invoice\Peppol\Console\RefreshSchematronLatestCommand;
use Symfony\Component\Console\Tester\CommandTester;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\FakeSchematronLatestRelease;
use Yiisoft\Aliases\Aliases;
use Yiisoft\Yii\Console\ExitCode;

/**
 * `php yii peppol/schematron-refresh` is the only thing that asks GitHub
 * for the newest Peppol release; the status page just reads what it saved.
 *
 * @see RefreshSchematronLatestCommand
 */
#[Test]
final class RefreshSchematronLatestCommandTest
{
    private function source(string|false $answer): FakeSchematronLatestRelease
    {
        $dir = sys_get_temp_dir() . '/schematron-refresh-'
            . bin2hex(random_bytes(6));
        mkdir($dir);
        $aliases = new Aliases(['@root' => $dir, '@runtime' => $dir]);
        return new FakeSchematronLatestRelease($aliases, $answer);
    }

    private function release(): string
    {
        return (string) json_encode([
            'tag_name' => 'v3.2.0',
            'published_at' => '2027-05-01T08:00:00Z',
            'html_url' => 'https://example.test/release',
        ]);
    }

    public function itSavesTheNewestReleaseThenLeavesAFreshAnswerAlone(): void
    {
        $source = $this->source($this->release());
        $tester = new CommandTester(new RefreshSchematronLatestCommand($source));

        Assert::same(ExitCode::OK, $tester->execute([]));
        Assert::true(str_contains($tester->getDisplay(), '3.2.0'));
        Assert::same('3.2.0', $source->latest()['release'] ?? null);
        Assert::same(1, $source->downloads);

        Assert::same(ExitCode::OK, $tester->execute([]));
        Assert::true(str_contains($tester->getDisplay(), 'still fresh'));
        Assert::same(1, $source->downloads);
    }

    public function forceAsksAgainEvenWhenFresh(): void
    {
        $source = $this->source($this->release());
        $tester = new CommandTester(new RefreshSchematronLatestCommand($source));
        $tester->execute([]);
        $tester->execute(['--force' => true]);

        Assert::same(2, $source->downloads);
    }

    public function aRecentFailedCheckIsNotReportedAsSuccess(): void
    {
        $source = $this->source(false);
        $tester = new CommandTester(new RefreshSchematronLatestCommand($source));
        $tester->execute([]);

        Assert::same(ExitCode::UNAVAILABLE, $tester->execute([]));
        Assert::true(str_contains($tester->getDisplay(), '--force'));
        Assert::same(1, $source->downloads);
    }

    public function anAnswerThatCannotBeSavedIsReportedApartFromGitHub(): void
    {
        $dir = sys_get_temp_dir() . '/schematron-refresh-'
            . bin2hex(random_bytes(6));
        mkdir($dir);
        file_put_contents($dir . '/cache', 'a file where a folder belongs');
        $aliases = new Aliases(['@root' => $dir, '@runtime' => $dir]);
        $source = new FakeSchematronLatestRelease(
            $aliases,
            $this->release(),
        );
        $tester = new CommandTester(new RefreshSchematronLatestCommand($source));

        Assert::same(ExitCode::IOERR, $tester->execute([]));
        Assert::true(str_contains($tester->getDisplay(), 'could not be saved'));
    }

    public function anUnreachableGitHubIsReportedAndExitsNonZero(): void
    {
        $source = $this->source(false);
        $tester = new CommandTester(new RefreshSchematronLatestCommand($source));

        Assert::same(ExitCode::UNAVAILABLE, $tester->execute([]));
        Assert::true(str_contains($tester->getDisplay(), 'could not be asked'));
        Assert::null($source->latest());
    }
}

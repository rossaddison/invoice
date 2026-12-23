<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Php;

use App\Invoice\Php\Console\PhpCheckCommand;
use Symfony\Component\Console\Tester\CommandTester;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\PhpWorld;

/**
 * php yii php/check: the exit code says whether PHP needs attention.
 */
#[Test]
final class PhpCheckCommandTest
{
    private function tester(
        string $require,
        string $activeEnd = '2099-01-01',
        string $securityEnd = '2099-12-31',
        bool $reachable = true,
    ): CommandTester {
        [$active, $states] = PhpWorld::answer($activeEnd, $securityEnd);
        $world = $reachable
            ? new PhpWorld($require, $active, $states)
            : new PhpWorld($require, false, false);
        return new CommandTester(new PhpCheckCommand($world->advice));
    }

    public function aSupportedPhpExitsCleanly(): void
    {
        $tester = $this->tester('{"php":"8.4"}');
        Assert::same($tester->execute([]), 0);
        Assert::true(str_contains($tester->getDisplay(), 'up to date'));
    }

    public function anEndOfLifePhpExitsNonZeroWithNextSteps(): void
    {
        $tester = $this->tester('{"php":"8.4"}', '2000-01-01', '2000-12-31');
        Assert::same($tester->execute([]), 1);
        $out = $tester->getDisplay();
        Assert::true(str_contains($out, 'no fixes any more'));
        Assert::true(str_contains($out, 'PHP_UPDATE_GUIDE'));
    }

    public function aPhpPastBugFixesOnlyWarnsAndExitsCleanly(): void
    {
        $tester = $this->tester('{"php":"8.4"}', '2000-01-01', '2099-12-31');
        Assert::same($tester->execute([]), 0);
        Assert::true(str_contains($tester->getDisplay(), 'security fixes'));
    }

    public function aPhpBelowTheMinimumExitsNonZero(): void
    {
        $tester = $this->tester('{"php":"99.0"}');
        Assert::same($tester->execute([]), 1);
        Assert::true(str_contains($tester->getDisplay(), 'too old'));
    }

    public function aMissingExtensionExitsNonZeroAndIsNamed(): void
    {
        $tester = $this->tester('{"php":"8.4","ext-not-a-real-one":"*"}');
        Assert::same($tester->execute([]), 1);
        Assert::true(str_contains($tester->getDisplay(), 'not-a-real-one'));
    }

    public function whenPhpNetCannotBeAskedItSaysSoAndChecksTheMinimum(): void
    {
        $tester = $this->tester('{"php":"8.4"}', reachable: false);
        Assert::same($tester->execute([]), 0);
        Assert::true(str_contains($tester->getDisplay(), 'could not be asked'));
        $refresh = $this->tester('{"php":"8.4"}', reachable: false);
        Assert::same($refresh->execute(['--refresh' => true]), 0);
        Assert::true(str_contains($refresh->getDisplay(), 'could not be reached'));
    }

    public function refreshAsksPhpNetEvenWhenTheAnswerIsFresh(): void
    {
        [$active, $states] = PhpWorld::answer('2099-01-01', '2099-12-31');
        $world = new PhpWorld('{"php":"8.4"}', $active, $states);
        $tester = new CommandTester(new PhpCheckCommand($world->advice));
        $tester->execute([]);
        Assert::same($world->releases->downloads(), 2);
        $tester->execute([]);
        Assert::same($world->releases->downloads(), 2);
        $tester->execute(['--refresh' => true]);
        Assert::same($world->releases->downloads(), 4);
    }

    public function aFailedRefreshSaysTheAnswerIsFromTheLastCheck(): void
    {
        [$active, $states] = PhpWorld::answer('2099-01-01', '2099-12-31');
        $world = new PhpWorld('{"php":"8.4"}', $active, $states);
        $tester = new CommandTester(new PhpCheckCommand($world->advice));
        $tester->execute([]);
        $world->releases->failReplace = true;

        $tester->execute(['--refresh' => true]);
        // The warning block wraps its text and marks each line with !.
        $out = (string) preg_replace(
            '/\s+/',
            ' ',
            str_replace('!', ' ', $tester->getDisplay()),
        );
        Assert::true(str_contains($out, 'The refresh failed'));
        Assert::true(str_contains($out, 'from the last check'));
        Assert::true(str_contains($out, 'Last checked'));
    }

    public function theLastCheckIsShownAndNeverWhenThereIsNone(): void
    {
        $none = $this->tester('{"php":"8.4"}', reachable: false);
        $none->execute([]);
        Assert::true(str_contains($none->getDisplay(), 'never'));
        $checked = $this->tester('{"php":"8.4"}');
        $checked->execute([]);
        Assert::true(str_contains($checked->getDisplay(), date('Y-m-d')));
    }
}

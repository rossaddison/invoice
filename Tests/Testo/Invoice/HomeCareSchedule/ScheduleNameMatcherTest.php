<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\HomeCareSchedule;

use App\Infrastructure\Persistence\HomeCareAlias\HomeCareAlias;
use App\Invoice\HomeCareSchedule\HomeCareAliasRepositoryInterface;
use App\Invoice\HomeCareSchedule\ScheduleNameMatcher;
use Mockery as m;
use Testo\Assert;
use Testo\Test;

/**
 * Which real run or worker a name written in the schedule means.
 */
#[Test]
final class ScheduleNameMatcherTest
{
    /** @var array<int, string> */
    private const array RUNS = [
        1 => 'Virtualton 1', 2 => 'Virtualton 2', 3 => 'Virtualton F', 4 => 'Sampleton 1', 5 => 'Sampleton 2',
        6 => 'East Specimen', 7 => 'Harbour', 8 => 'Demo Bear', 9 => 'Demo Mill',
    ];

    /** @var array<int, string> */
    private const array WORKERS = [11 => 'David', 12 => 'William', 13 => 'Vera', 14 => 'Wendy'];

    /**
     * @param array<string, HomeCareAlias> $known "kind|alias" => the alias row already stored
     */
    private function matcher(array $known = []): ScheduleNameMatcher
    {
        /** @var HomeCareAliasRepositoryInterface&m\MockInterface $aliases */
        $aliases = m::mock(HomeCareAliasRepositoryInterface::class);
        $aliases->shouldReceive('repoLookupquery')->andReturnUsing(
            static fn (string $kind, string $alias): ?HomeCareAlias => $known[$kind . '|' . $alias] ?? null
        );
        return new ScheduleNameMatcher($aliases);
    }

    public function normalisingIgnoresCapitalsApostrophesFullStopsAndSpacing(): void
    {
        $matcher = $this->matcher();

        Assert::same($matcher->normalise("  Sam’s   Harbour "), 'sams harbour');
        Assert::same($matcher->normalise('E. Specimen'), 'e specimen');
        Assert::same($matcher->normalise('Virtualton-1'), 'virtualton 1');
    }

    public function aNameThatIsTheSameOnceTidiedMatchesExactly(): void
    {
        $matcher = $this->matcher();

        Assert::same($matcher->matchRun('virtualton 1', self::RUNS), 1);
        Assert::same($matcher->matchRun('  VIRTUALTON  F ', self::RUNS), 3);
        Assert::same($matcher->matchRun('Harbour', self::RUNS), 7);
    }

    public function anUnambiguousAbbreviationMatches(): void
    {
        $matcher = $this->matcher();

        Assert::same($matcher->matchRun('Samp 2', self::RUNS), 5);
        Assert::same($matcher->matchRun('Sampl 2', self::RUNS), 5);
        Assert::same($matcher->matchRun('E. Specimen', self::RUNS), 6);
    }

    public function anAmbiguousNameIsLeftForAPersonToDecide(): void
    {
        $matcher = $this->matcher();

        // "Virtualton" alone could be 1, 2 or F; "Samp" alone could be 1 or 2
        Assert::null($matcher->matchRun('Virtualton', self::RUNS));
        Assert::null($matcher->matchRun('Samp', self::RUNS));
        // a different number is a different run, not a typo
        Assert::null($matcher->matchRun('Virtualton 3', self::RUNS));
    }

    public function anUnknownNameIsNeverGuessed(): void
    {
        $matcher = $this->matcher();

        Assert::null($matcher->matchRun("Sam's Harbour", self::RUNS));
        Assert::null($matcher->matchRun('Virtual Bank', self::RUNS));
        Assert::null($matcher->matchRun('', self::RUNS));
        // Demo Mill and Demo Bear are separate runs: neither matches the other
        Assert::same($matcher->matchRun('Demo Mill', self::RUNS), 9);
        Assert::same($matcher->matchRun('Demo Bear', self::RUNS), 8);
    }

    public function aMatchAPersonConfirmedBeforeWinsOverEverythingElse(): void
    {
        $known = ['run|sams harbour' => new HomeCareAlias('run', 'sams harbour', 7)];

        Assert::same($this->matcher($known)->matchRun("Sam's Harbour", self::RUNS), 7);
    }

    public function anAliasToARunThatNoLongerExistsFallsBackToTheOrdinaryMatching(): void
    {
        $known = ['run|harbour' => new HomeCareAlias('run', 'harbour', 99)];

        Assert::same($this->matcher($known)->matchRun('Harbour', self::RUNS), 7);
    }

    public function workersMatchByFirstNameAndByCommonShortForm(): void
    {
        $matcher = $this->matcher();

        Assert::same($matcher->matchWorker('Vera', self::WORKERS), 13);
        Assert::same($matcher->matchWorker('Wendy', self::WORKERS), 14);
        Assert::same($matcher->matchWorker('Dave', self::WORKERS), 11);
        Assert::same($matcher->matchWorker('Bill', self::WORKERS), 12);
        Assert::same($matcher->matchWorker('David', self::WORKERS), 11);
    }

    public function aShortFormThatCouldBeTwoPeopleIsNotGuessed(): void
    {
        $workers = [1 => 'David', 2 => 'Davina'];

        Assert::null($this->matcher()->matchWorker('Dav', $workers));
        // "Sam" is a short form of Samuel only; Samantha is a different person
        Assert::null($this->matcher()->matchWorker('Sam', [1 => 'Samantha']));
    }

    public function aWorkerAliasAndARunAliasAreSeparateKinds(): void
    {
        $known = ['worker|dave' => new HomeCareAlias('worker', 'dave', 12)];

        Assert::same($this->matcher($known)->matchWorker('Dave', self::WORKERS), 12);
        Assert::null($this->matcher($known)->matchRun('Dave', self::RUNS));
    }

    public function rememberingAMatchStoresTheNormalisedNameOnce(): void
    {
        /** @var HomeCareAliasRepositoryInterface&m\MockInterface $aliases */
        $aliases = m::mock(HomeCareAliasRepositoryInterface::class);
        $aliases->shouldReceive('repoLookupquery')->with('run', 'sams harbour')->andReturn(null);
        $saved = [];
        $aliases->shouldReceive('save')->once()->andReturnUsing(static function (HomeCareAlias $a) use (&$saved): void {
            $saved[] = [$a->getKind(), $a->getAlias(), $a->getTargetId()];
        });

        (new ScheduleNameMatcher($aliases))->remember('run', "Sam’s  Harbour", 7);

        Assert::same($saved, [['run', 'sams harbour', 7]]);
    }

    public function rememberingTheSameMatchAgainChangesNothingAndANewTargetUpdatesIt(): void
    {
        $existing = new HomeCareAlias('run', 'samp 2', 5);
        /** @var HomeCareAliasRepositoryInterface&m\MockInterface $aliases */
        $aliases = m::mock(HomeCareAliasRepositoryInterface::class);
        $aliases->shouldReceive('repoLookupquery')->with('run', 'samp 2')->andReturn($existing);
        $aliases->shouldReceive('save')->once()->with($existing);
        $matcher = new ScheduleNameMatcher($aliases);

        $matcher->remember('run', 'Samp 2', 5);   // already that: no save
        $matcher->remember('run', 'Samp 2', 4);   // now means another run: updated and saved once

        Assert::same($existing->getTargetId(), 4);
    }

    public function rememberingABlankNameDoesNothing(): void
    {
        /** @var HomeCareAliasRepositoryInterface&m\MockInterface $aliases */
        $aliases = m::mock(HomeCareAliasRepositoryInterface::class);
        $aliases->shouldNotReceive('save');
        $aliases->shouldNotReceive('repoLookupquery');

        (new ScheduleNameMatcher($aliases))->remember('run', '  .. ', 3);
    }
}

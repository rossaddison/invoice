<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\HomeCareSchedule;

use App\Invoice\HomeCareSchedule\ParsedSchedule;
use App\Invoice\HomeCareSchedule\RunScheduleParser;
use App\Invoice\HomeCareSchedule\ScheduleEntry;
use Testo\Assert;
use Testo\Test;

/**
 * The schedules exactly as they were sent round (WhatsApp text), not a tidy format.
 */
#[Test]
final class RunScheduleParserTest
{
    /** October, as sent on WhatsApp: crews in brackets, ditto marks, a crew on its own line, divider lines. */
    private const string OCTOBER = <<<'TXT'
OCTOBER SCHEDULE

5 - Virtual Town 2 (Alex & Tom)
6 - Sample City 1  (“ & “)

8 - Virtual Town 1 (Vera.Tom.Wendy)
9 - Sam’s Harbour (Vera.Tom.Wendy)
……………………………………..
12 - Sample Glen (Vera.Alex.Tom)
13 - Demo Isle
(Vera.Alex.Tom)

15 - Virtual Peak (Vera.Tom.Wendy)
16 - Demo Rock (Vera.Tom.Wendy)
……………………………………..
19 - E. Specimen (Vera.Tom.Alex)
20 - Samp 2 (Vera.Tom.Alex)

22 - Virtual Town F (Vera.Tom)
23 - Test Heights (Vera.Tom)
……………………………………..
26 - Demo Mill (Vera.Tom.Alex)
27 - Example Burn (Vera.Tom.Alex)

29 - Virtual Bank (Vera.Tom)
30 - Mansions (Vera.Tom)
TXT;

    /** November, as typed: no dashes, no crews, a run glued to its day, bare days for the open Wednesdays, a standing rule. */
    private const string NOVEMBER = <<<'TXT'
Here is the schedule for the month of November:Arthur is every Monday and Tuesday

2 Virtual Town 1
3 Sample Glen
4
5 Virtual Town 2
6 Sample City 1

9 Harbour
10 Demo Isle
11
12Virtual Peak
13 Demo Rock

16 E. Specimen
17 Sampl 2
18
19 Test Heights
20 Virtual Town F

23 Demo Bear
24 Example Burn
25
26 Virtual Bank
27  Mansions
TXT;

    private function october(): ParsedSchedule
    {
        return (new RunScheduleParser())->parse(self::OCTOBER, 2026);
    }

    private function november(): ParsedSchedule
    {
        return (new RunScheduleParser())->parse(self::NOVEMBER, 2026);
    }

    private function entry(ParsedSchedule $schedule, string $date): ScheduleEntry
    {
        foreach ($schedule->entries as $entry) {
            if ($entry->date === $date) {
                return $entry;
            }
        }
        Assert::true(false, 'no entry for ' . $date);
        throw new \LogicException('unreachable');
    }

    public function theMonthComesFromTheHeadingInEitherWording(): void
    {
        Assert::same($this->october()->month, 10);
        Assert::same($this->november()->month, 11);
        Assert::same($this->october()->year, 2026);
    }

    public function octoberReadsAsSixteenRunsWithTheirCrews(): void
    {
        $schedule = $this->october();

        Assert::same(count($schedule->entries), 16);
        Assert::same(count($schedule->runDays()), 16);
        Assert::same($schedule->warnings, []);
        $first = $this->entry($schedule, '2026-10-05');
        Assert::same($first->runName, 'Virtual Town 2');
        Assert::same($first->crewNames, ['Alex', 'Tom']);
        Assert::same($first->weekday, 1);
        $last = $this->entry($schedule, '2026-10-30');
        Assert::same($last->runName, 'Mansions');
        Assert::same($last->crewNames, ['Vera', 'Tom']);
    }

    public function dittoMarksMeanTheSameCrewAsTheDayAbove(): void
    {
        $day = $this->entry($this->october(), '2026-10-06');

        Assert::same($day->runName, 'Sample City 1');
        Assert::same($day->crewNames, ['Alex', 'Tom']);
        Assert::true($day->crewFromDitto);
        Assert::false($this->entry($this->october(), '2026-10-05')->crewFromDitto);
    }

    public function aCrewOnTheLineBelowBelongsToTheDayAbove(): void
    {
        $day = $this->entry($this->october(), '2026-10-13');

        Assert::same($day->runName, 'Demo Isle');
        Assert::same($day->crewNames, ['Vera', 'Alex', 'Tom']);
    }

    public function aSmartApostropheAndAnAbbreviationAreKeptAsWritten(): void
    {
        $schedule = $this->october();

        Assert::same($this->entry($schedule, '2026-10-09')->runName, "Sam's Harbour");
        Assert::same($this->entry($schedule, '2026-10-19')->runName, 'E. Specimen');
        Assert::same($this->entry($schedule, '2026-10-20')->runName, 'Samp 2');
        Assert::same($this->entry($schedule, '2026-10-22')->runName, 'Virtual Town F');
    }

    public function novemberReadsWithoutDashesOrSpacesAndKeepsTheOpenWednesdays(): void
    {
        $schedule = $this->november();

        Assert::same(count($schedule->entries), 20);
        Assert::same(count($schedule->runDays()), 16);
        Assert::same($schedule->warnings, []);
        Assert::same($this->entry($schedule, '2026-11-12')->runName, 'Virtual Peak');
        Assert::same($this->entry($schedule, '2026-11-27')->runName, 'Mansions');
        foreach (['2026-11-04', '2026-11-11', '2026-11-18', '2026-11-25'] as $wednesday) {
            $day = $this->entry($schedule, $wednesday);
            Assert::true($day->isOpenDay());
            Assert::same($day->weekday, 3);
            Assert::same($day->allCrewNames(), []);
        }
    }

    public function aStandingRuleAddsThatWorkerToEveryRunOnThoseWeekdays(): void
    {
        $schedule = $this->november();

        Assert::same(count($schedule->rules), 1);
        Assert::same($schedule->rules[0]->name, 'Arthur');
        Assert::same($schedule->rules[0]->weekdays, [1, 2]);
        // every Monday and Tuesday run has Arthur; no other day does
        $mondayOrTuesday = ['2026-11-02', '2026-11-03', '2026-11-09', '2026-11-10', '2026-11-16', '2026-11-17', '2026-11-23', '2026-11-24'];
        foreach ($schedule->runDays() as $day) {
            Assert::same(in_array($day->date, $mondayOrTuesday, true), ['Arthur'] === $day->ruleCrewNames);
        }
        Assert::same($this->entry($schedule, '2026-11-05')->ruleCrewNames, []);
    }

    public function aRuleDoesNotDuplicateSomeoneAlreadyOnTheWrittenCrew(): void
    {
        $text = "November schedule\nAlex is every Monday\n2 - Virtual Town 1 (Alex & Tom)\n9 - Demo Isle (Vera & Tom)";

        $schedule = (new RunScheduleParser())->parse($text, 2026);

        Assert::same($this->entry($schedule, '2026-11-02')->ruleCrewNames, []);
        Assert::same($this->entry($schedule, '2026-11-09')->ruleCrewNames, ['Alex']);
        Assert::same($this->entry($schedule, '2026-11-09')->allCrewNames(), ['Vera', 'Tom', 'Alex']);
    }

    public function theRunAndCrewNamesAreListedOnceInOrderOfAppearance(): void
    {
        $schedule = $this->october();

        Assert::same(array_slice($schedule->runNames(), 0, 4), ['Virtual Town 2', 'Sample City 1', 'Virtual Town 1', "Sam's Harbour"]);
        Assert::same($schedule->crewNames(), ['Alex', 'Tom', 'Vera', 'Wendy']);
    }

    public function noMonthInTheTextFallsBackToTheMonthGivenOrAsksForOne(): void
    {
        $text = "5 - Virtual Town 2 (Alex & Tom)";

        $given = (new RunScheduleParser())->parse($text, 2026, 3);
        $none = (new RunScheduleParser())->parse($text, 2026);

        Assert::same($given->month, 3);
        Assert::same($given->entries[0]->date, '2026-03-05');
        Assert::same($none->month, 0);
        Assert::same($none->entries, []);
        Assert::same(count($none->warnings), 1);
    }

    public function aDayThatDoesNotExistIsSkippedWithAWarning(): void
    {
        $schedule = (new RunScheduleParser())->parse("November schedule\n31 - Demo Isle (Vera)\n30 - Mansions (Vera)", 2026);

        Assert::same(count($schedule->entries), 1);
        Assert::same($schedule->entries[0]->date, '2026-11-30');
        Assert::same(count($schedule->warnings), 1);
    }

    public function aLineItCannotReadIsReportedNotGuessed(): void
    {
        $schedule = (new RunScheduleParser())->parse("November schedule\n2 - Virtual Town 1 (Vera)\nweather permitting!", 2026);

        Assert::same(count($schedule->entries), 1);
        Assert::same(count($schedule->warnings), 1);
        Assert::true(str_contains($schedule->warnings[0], 'weather permitting'));
    }

    public function theSameDateTwiceIsFlagged(): void
    {
        $schedule = (new RunScheduleParser())->parse("November schedule\n2 - Virtual Town 1 (Vera)\n2 - Demo Isle (Tom)", 2026);

        Assert::same(count($schedule->entries), 2);
        Assert::same(count($schedule->warnings), 1);
    }

    public function crewSeparatorsOfAnyKindAreUnderstood(): void
    {
        $schedule = (new RunScheduleParser())->parse(
            "November schedule\n2 - A (vera.tom)\n3 - B (Vera, Tom and Wendy)\n4 - C (Vera & Tom)\n5 - D (VERA/TOM)",
            2026,
        );

        Assert::same($schedule->entries[0]->crewNames, ['Vera', 'Tom']);
        Assert::same($schedule->entries[1]->crewNames, ['Vera', 'Tom', 'Wendy']);
        Assert::same($schedule->entries[2]->crewNames, ['Vera', 'Tom']);
        Assert::same($schedule->entries[3]->crewNames, ['Vera', 'Tom']);
    }

    public function aDayWithNoCrewIsLeftWithNoCrewNotBorrowed(): void
    {
        $schedule = (new RunScheduleParser())->parse("November schedule\n2 - A (Vera & Tom)\n3 - B", 2026);

        Assert::same($schedule->entries[1]->crewNames, []);
        Assert::false($schedule->entries[1]->crewFromDitto);
    }

    public function aMonthOutsideOneToTwelveIsNotAMonth(): void
    {
        foreach ([0, 13] as $month) {
            $schedule = (new RunScheduleParser())->parse("2 - A (Vera)\n3 - B", 2026, $month);

            Assert::same($schedule->entries, []);
            Assert::same(count($schedule->warnings), 1);
        }
    }}

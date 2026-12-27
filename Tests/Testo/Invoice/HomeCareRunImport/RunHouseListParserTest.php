<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\HomeCareRunImport;

use App\Invoice\HomeCareRunImport\RunHouse;
use App\Invoice\HomeCareRunImport\RunHouseListParser;
use Testo\Assert;
use Testo\Test;

/**
 * A run as it is kept in the lead's document, read into streets, houses and flags.
 */
#[Test]
final class RunHouseListParserTest
{
    private const string SAMPLE = <<<'TEXT'
VIRTUAL AREA (Monthlies) 15th October 26
VIRTUAL 3 MAN RUN CDR
People are complaining on the Facebook page

VIRTUAL CRESCENT   ZZ2 1AA
3  Bi Monthly Leave in October
SPECIMEN VIEW ( on your right just behind you.)   TAGA CARD PUT THROUGH DOOR EACH TIME
3 MUST BE CLEANED !!!!!!!!!!!card through Door
14
18  fronts only
41 CANCELLED
......................................
SAMPLE LINE VIEW  ZZ3 1AA (4)
3
13
17
21 BLADE WINDOWS BACK AND FRONT PAYING EXTRA FOR THIS
VIRTUAL CONTINUES
DO NOT CLEAN 83
81
114 new
132 KNOCK DOOR TO OPEN GATE SHE WORKS FROM HOME!!!!
Wind in drive out of the estate - turn right.
EXAMPLE CRESCENT ZZ4 1AA    (1)
10 NEW START IN October FIRST CLEAN
TEST RD ZZ5 1AA
462
SAMPLE RECYCLING
DEMO GARDENS   ZZ6 1AA (8)
2
6
TEXT;

    private function parser(): RunHouseListParser
    {
        return new RunHouseListParser(['TAGA']);
    }

    public function tagsKeptAsCommaListsAreSplitAndTrimmed(): void
    {
        $text = "TEST RUN\nTEST ROAD TAGB\n1\n";
        $parser = RunHouseListParser::fromSettings(' TAGB , ,TAGC', '');

        Assert::same($parser->parse($text)->segments[0]->street, 'Test Road');
    }

    public function aTagWordInsideAStreetNameIsKept(): void
    {
        $text = "TEST RUN\nOLD HOME ROAD ZZ1 1AA\n3\n";
        $parser = RunHouseListParser::fromSettings('', 'HOME');
        $street = $parser->parse($text)->segments[0];

        Assert::same($street->street, 'Old Home Road');
        Assert::false($street->contracted);
    }

    public function aTagTypedInLowerCaseInTheSettingsStillMatches(): void
    {
        $text = "TEST RUN\nTEST ROAD TAGA\n1\n";
        $street = RunHouseListParser::fromSettings('', 'taga')
            ->parse($text)->segments[0];

        Assert::same($street->street, 'Test Road');
        Assert::true($street->contracted);
    }

    public function aTagBeforeContinuesStillCountsAsTheLastWord(): void
    {
        $text = "TEST RUN\nTEST ROAD ZZ1 1AA\n1\nTEST ROAD TAGA CONTINUES\n2\n";
        $segments = RunHouseListParser::fromSettings('', 'TAGA')
            ->parse($text)->segments;

        Assert::same($segments[1]->street, 'Test Road');
        Assert::true($segments[1]->contracted);
    }

    public function noTagsLeavesTheHeadingAsWritten(): void
    {
        $text = "TEST RUN\nTEST ROAD TAGB\n1\n";
        $parser = RunHouseListParser::fromSettings('', '');

        Assert::same($parser->parse($text)->segments[0]->street, 'Test Road Tagb');
    }

    public function theTitleAndHeaderNotesComeBeforeTheFirstStreet(): void
    {
        $run = $this->parser()->parse(self::SAMPLE);

        Assert::same($run->title, 'VIRTUAL AREA (Monthlies) 15th October 26');
        Assert::same($run->headerNotes, ['VIRTUAL 3 MAN RUN CDR', 'People are complaining on the Facebook page']);
    }

    public function streetsAreReadInDrivingOrderWithTheirPostcodes(): void
    {
        $run = $this->parser()->parse(self::SAMPLE);

        Assert::same($run->streets(), ['Virtual Crescent', 'Specimen View', 'Sample Line View', 'Example Crescent', 'Test Rd', 'Demo Gardens']);
        $segments = $run->segments;
        Assert::same($segments[0]->postcode, 'ZZ2 1AA');
        Assert::same($segments[2]->postcode, 'ZZ3 1AA');
        Assert::same($segments[2]->declaredCount, 4);
    }

    public function aStreetComingBackLaterIsAContinuationOfTheSameStreet(): void
    {
        $run = $this->parser()->parse(self::SAMPLE);

        $later = $run->segments[3];
        Assert::same($later->street, 'Virtual Crescent');
        Assert::true($later->continues);
        Assert::same($later->postcode, 'ZZ2 1AA');
        Assert::same(array_map(static fn (RunHouse $h): string => $h->number, $later->houses), ['83', '81', '114', '132']);
    }

    public function whatIsWrittenBesideAHouseBecomesFlagsAndKeepsTheNote(): void
    {
        $run = $this->parser()->parse(self::SAMPLE);
        $virtualHouses = $run->segments[0]->houses;
        $george = $run->segments[1]->houses;

        Assert::same($virtualHouses[0]->number, '3');
        Assert::true($virtualHouses[0]->has(RunHouse::FLAG_BI_MONTHLY));
        Assert::true($george[0]->has(RunHouse::FLAG_CARD));
        Assert::same($george[1]->note, '');
        Assert::same($george[2]->flags, [RunHouse::FLAG_FRONTS_ONLY]);
        Assert::true($george[3]->has(RunHouse::FLAG_CANCELLED));
        Assert::true($george[3]->isInactive());
        Assert::true($run->segments[3]->houses[0]->has(RunHouse::FLAG_DO_NOT_CLEAN));
        Assert::true($run->segments[3]->houses[2]->has(RunHouse::FLAG_NEW));
        Assert::true($run->segments[3]->houses[3]->has(RunHouse::FLAG_KNOCK));
    }

    public function instructionLinesAreDrivingNotesOnTheStreetNotHouses(): void
    {
        $run = $this->parser()->parse(self::SAMPLE);

        Assert::true(in_array('Wind in drive out of the estate - turn right.', $run->segments[3]->notes, true));
        Assert::true(in_array('SAMPLE RECYCLING', $run->segments[5]->notes, true));
    }

    public function aDeclaredCountThatDisagreesWithTheHousesFoundIsAWarning(): void
    {
        $run = $this->parser()->parse(self::SAMPLE);

        Assert::same(count($run->warnings), 1);
        Assert::true(str_contains($run->warnings[0], 'Demo Gardens says (8) but 2 houses were found'));
    }

    public function theCanonicalFormNumbersEveryHouseInDrivingOrder(): void
    {
        $canonical = $this->parser()->parse(self::SAMPLE)->toCanonical();

        Assert::same($canonical['title'], 'VIRTUAL AREA (Monthlies) 15th October 26');
        Assert::same($canonical['houses'][0]['sequence'], 1);
        Assert::same($canonical['houses'][0]['street'], 'Virtual Crescent');
        Assert::same($canonical['houses'][0]['postcode'], 'ZZ2 1AA');
        Assert::same(array_column($canonical['houses'], 'sequence'), range(1, count($canonical['houses'])));
    }
    public function aMixedCaseStreetWithAPostcodeIsAStreetAndAHouseBeforeAnyStreetIsAHeaderNote(): void
    {
        $run = $this->parser()->parse("\u{FEFF}SAMPLE RUN\n\n6 DEMO REQUEST BY CUSTOMER\n\nDemo ZZ7 1AA\n\n2\n\n4\n");

        Assert::same($run->title, 'SAMPLE RUN');
        Assert::same($run->headerNotes, ['6 DEMO REQUEST BY CUSTOMER']);
        Assert::same($run->segments[0]->street, 'Demo');
        Assert::same($run->segments[0]->postcode, 'ZZ7 1AA');
        Assert::same(count($run->segments[0]->houses), 2);
        Assert::same($run->warnings, []);
    }
}
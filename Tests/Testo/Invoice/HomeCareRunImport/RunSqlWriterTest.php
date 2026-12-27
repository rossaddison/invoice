<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\HomeCareRunImport;

use App\Invoice\HomeCareRunImport\ParsedRun;
use App\Invoice\HomeCareRunImport\RunHouse;
use App\Invoice\HomeCareRunImport\RunHouseListParser;
use App\Invoice\HomeCareRunImport\RunSegment;
use App\Invoice\HomeCareRunImport\RunSqlWriter;
use Testo\Assert;
use Testo\Test;

/**
 * A run kept in the lead's document, with TAGA or TAGB after each street, becomes
 * the SQL that loads its streets and dwellings. TAGA marks the street (and so
 * its houses) as contracted. Virtual data only.
 */
#[Test]
final class RunSqlWriterTest
{
    private const string SAMPLE = <<<'TEXT'
TEST RUN 1 JANUARY 2027

TEST AVENUE  ZZ1 1AA TAGA

1   Gate is round the back, ask Virtualname first
2
EXAMPLE TAGA
6
SAMPLE ROAD ZZ2 1BB TAGB
3   CANCELLED
5   it's near the corner
7
TEST AVENUE ZZ1 1AA
9
EMPTY CLOSE ZZ3 1CC TAGA
Nothing here yet
TEXT;

    private function parser(): RunHouseListParser
    {
        return new RunHouseListParser(['TAGB'], ['TAGA']);
    }

    /**
     * @param array<string, string> $byDistrict
     * @param list<string> $redact
     */
    private function sql(
        string $default = 'Alpha',
        array $byDistrict = [],
        array $redact = [],
    ): string {
        $parsed = $this->parser()->parse(self::SAMPLE);

        return new RunSqlWriter($default, $byDistrict, $redact)->write($parsed);
    }

    public function aContractedTagAfterAStreetMarksItContracted(): void
    {
        $segments = $this->parser()->parse(self::SAMPLE)->segments;

        Assert::true($segments[0]->contracted);
        Assert::same($segments[0]->street, 'Test Avenue');
    }

    public function anOrdinaryTagLeavesAStreetUnmarked(): void
    {
        $segments = $this->parser()->parse(self::SAMPLE)->segments;
        $streets = array_map(static fn ($s): string => $s->street, $segments);
        $at = array_search('Sample Road', $streets, true);

        Assert::true(is_int($at));
        Assert::false($segments[$at]->contracted);
    }

    public function aShortNameEndingInATagIsAStreet(): void
    {
        $segments = $this->parser()->parse(self::SAMPLE)->segments;
        $streets = array_map(static fn ($s): string => $s->street, $segments);

        Assert::true(in_array('Example', $streets, true));
    }

    public function aLongNoteEndingInATagIsNotAStreet(): void
    {
        $text = "TEST RUN\nTEST ROAD ZZ1 1AA\n3\nMUST BE CLEANED TAGA\n";
        $segments = $this->parser()->parse($text)->segments;

        Assert::same(count($segments), 1);
    }

    public function aStreetThatComesBackKeepsItsMark(): void
    {
        $segments = $this->parser()->parse(self::SAMPLE)->segments;
        $again = array_values(array_filter(
            $segments,
            static fn ($s): bool => $s->street === 'Test Avenue' && $s->continues,
        ));

        Assert::same(count($again), 1);
        Assert::true($again[0]->contracted);
    }

    public function theHouseNumbersOfAStreetMakeItsCommaList(): void
    {
        $sql = $this->sql();

        Assert::true(str_contains($sql, "('Test Avenue','1')"));
        Assert::true(str_contains($sql, "('Test Avenue','9')"));
        Assert::true(str_contains($sql, 'GROUP_CONCAT(h.num ORDER BY h.seq'));
    }

    public function aStreetThatCameBackIsOneStreet(): void
    {
        $sql = $this->sql();

        Assert::same(substr_count($sql, "('Test Avenue','Alpha'"), 1);
    }

    public function aNewStreetGoesIntoTheRunOfItsPostcodeDistrict(): void
    {
        $sql = $this->sql('Alpha', ['ZZ2' => 'Beta']);

        Assert::true(str_contains($sql, "('Test Avenue','Alpha','ZZ11AA',1)"));
        Assert::true(str_contains($sql, "('Sample Road','Beta','ZZ21BB',0)"));
    }

    public function withoutARunANewStreetHasNoRunToSetLater(): void
    {
        $parsed = $this->parser()->parse(self::SAMPLE);
        $sql = new RunSqlWriter()->write($parsed);

        Assert::true(str_contains($sql, "('Test Avenue',NULL,'ZZ11AA',1)"));
        Assert::true(str_contains($sql, 'LEFT JOIN category_secondary cs'));
    }

    public function streetsAreListedByPostcodeSector(): void
    {
        $sql = $this->sql();

        Assert::true(str_contains($sql, '--   ZZ1 1 (2): Test Avenue, Example'));
        Assert::true(str_contains($sql, '--   ZZ2 1 (1): Sample Road'));
        Assert::false(str_contains($sql, '(no postcode)'));
    }

    public function aStreetWithoutAPostcodeIsLoadedBetweenItsNeighbours(): void
    {
        $sql = $this->sql();
        $first = (int) strpos($sql, "('Test Avenue','Alpha'");
        $between = (int) strpos($sql, "('Example','Alpha'");
        $last = (int) strpos($sql, "('Sample Road','Alpha'");

        Assert::true($first > 0 && $first < $between && $between < $last);
    }

    public function aSectorsRunBeatsItsDistrictsRun(): void
    {
        $sql = $this->sql('Alpha', ['ZZ1' => 'District', 'ZZ1 1' => 'Sector']);

        Assert::true(str_contains($sql, "('Test Avenue','Sector','ZZ11AA',1)"));
    }

    public function aStreetWrittenShortTakesItsRealNameFromAnAlias(): void
    {
        $parsed = $this->parser()->parse(self::SAMPLE);
        $writer = new RunSqlWriter('Alpha', [], [], ['sample road' => 'Sample Way']);
        $sql = $writer->write($parsed);

        Assert::true(str_contains($sql, "('Sample Way','3')"));
        Assert::false(str_contains($sql, 'Sample Road'));
    }

    public function continueWithoutAnSAlsoContinuesAStreet(): void
    {
        $text = "TEST RUN\nTEST ROAD ZZ1 1AA TAGB\n1\n"
            . "CONTINUE - TEST ROAD ZZ1 1AA TAGB\n2\n";
        $segments = $this->parser()->parse($text)->segments;

        Assert::same(count($segments), 2);
        Assert::same($segments[1]->street, 'Test Road');
        Assert::true($segments[1]->continues);
    }

    public function aStreetWithoutAPostcodeGetsNull(): void
    {
        $sql = $this->sql();

        Assert::true(str_contains($sql, "('Example','Alpha',NULL,1)"));
    }

    public function aStreetWithNoHouseIsLeftOut(): void
    {
        Assert::false(str_contains($this->sql(), 'Empty Close'));
    }

    public function aCancelledHouseIsSwitchedOffAfterTheGenerator(): void
    {
        $sql = $this->sql();

        Assert::true(str_contains($sql, "('Sample Road',3,'','CANCELLED',1,1)"));
    }

    public function aNoteIsStoredAndAQuoteInItIsEscaped(): void
    {
        $sql = $this->sql();

        Assert::true(str_contains($sql, "'it''s near the corner'"));
    }

    public function aHouseWithNothingToSayHasNoRowInStepTwo(): void
    {
        $sql = $this->sql();

        Assert::false(str_contains($sql, "('Test Avenue',2,"));
    }

    public function aRedactedNameIsRemovedFromTheNote(): void
    {
        $sql = $this->sql('Alpha', [], ['Virtualname']);

        Assert::false(str_contains($sql, 'Virtualname'));
        Assert::true(str_contains($sql, 'Gate is round the back, ask first'));
    }

    public function everyHouseOfAContractedStreetIsMarkedInStepTwo(): void
    {
        $sql = $this->sql();

        $houses = 'SET d.contracted = 1 WHERE f.contracted = 1';
        $street = 'SET f.contracted = 1 WHERE t.contracted = 1';

        Assert::true(str_contains($sql, $houses));
        Assert::true(str_contains($sql, $street));
    }

    public function aSectorAreaMakesARunNamedAfterThePostcodeSector(): void
    {
        $parsed = $this->parser()->parse(self::SAMPLE);
        $sql = new RunSqlWriter(null, [], [], [], 'Test Area')->write($parsed);

        Assert::true(str_contains($sql, "('Test Avenue','ZZ1 1',"));
        Assert::true(str_contains($sql, "('Sample Road','ZZ2 1',"));
        Assert::true(str_contains($sql, 'INSERT INTO category_secondary'));
        Assert::true(str_contains($sql, "cp.name = 'Test Area'"));
    }

    #[Test]
    public function withoutASectorAreaNoRunIsMade(): void
    {
        $parsed = $this->parser()->parse(self::SAMPLE);
        $sql = new RunSqlWriter()->write($parsed);

        Assert::false(str_contains($sql, 'INSERT INTO category_secondary'));
    }

    #[Test]
    public function aStreetWithNoPostcodeTakesTheSectorOfTheStreetBeforeIt(): void
    {
        $parsed = $this->parser()->parse(self::SAMPLE);
        $sql = new RunSqlWriter(null, [], [], [], 'Test Area')->write($parsed);

        Assert::true(str_contains($sql, "('Example','ZZ1 1',NULL,1)"));
    }

    #[Test]
    public function theAreaIsMadeAndRunsAreLookedForUnderIt(): void
    {
        $parsed = $this->parser()->parse(self::SAMPLE);
        $writer = new RunSqlWriter(null, ['ZZ1' => 'Alpha'], [], [], 'Test Area');
        $sql = $writer->write($parsed);

        Assert::true(str_contains($sql, 'INSERT INTO category_primary'));
        Assert::true(str_contains($sql, "('Test Avenue','Alpha',"));
        Assert::true(str_contains($sql, 'AND cs.category_primary_id ='));
    }

    #[Test]
    public function aStreetIsLookedForOnlyInTheFilesOwnArea(): void
    {
        $parsed = $this->parser()->parse(self::SAMPLE);
        $sql = new RunSqlWriter(null, [], [], [], 'Test Area')->write($parsed);
        $scope = 'f.category_primary_id = (SELECT id FROM category_primary'
            . " WHERE name = 'Test Area' LIMIT 1)";

        Assert::same(substr_count($sql, $scope), 5);
        Assert::true(str_contains($sql, 'x.category_primary_id = (SELECT id'));
    }

    #[Test]
    public function aFirstStreetWithNoPostcodeTakesTheNextStreetsSector(): void
    {
        $text = "TEST RUN\nLEAD TAGA\n4\nTEST ROAD ZZ5 2AA\n3\n";
        $parsed = $this->parser()->parse($text);
        $sql = new RunSqlWriter(null, [], [], [], 'Test Area')->write($parsed);

        Assert::true(str_contains($sql, "('Lead','ZZ5 2',NULL,1)"));
    }

    #[Test]
    public function aCancelledHouseInAContinuingStretchStillSwitchesItOff(): void
    {
        $text = "TEST RUN\nTEST ROAD ZZ1 1AA\n1\nTEST ROAD CONTINUES\n"
            . "1 CANCELLED\n2\n";
        $parsed = $this->parser()->parse($text);
        $sql = new RunSqlWriter('Alpha')->write($parsed);

        Assert::true(str_contains($sql, "('Test Road',1,'','CANCELLED',1,1)"));
    }

    #[Test]
    public function aStreetThatComesBackKeepsItsPlaceForNeighbours(): void
    {
        $text = "TEST RUN\nFIRST ROAD ZZ1 1AA\n1\nSECOND ROAD ZZ2 1AA\n2\n"
            . "FIRST ROAD CONTINUES\n3\nTHIRD ROAD TAGA\n4\n";
        $parsed = $this->parser()->parse($text);
        $sql = new RunSqlWriter(null, [], [], [], 'Test Area')->write($parsed);

        Assert::true(str_contains($sql, "('Third Road','ZZ1 1',NULL,1)"));
    }

    #[Test]
    public function aLongListOfHouseNumbersIsNotCutShort(): void
    {
        $sql = $this->sql();

        Assert::true(str_contains($sql, 'SET SESSION group_concat_max_len'));
    }

    #[Test]
    public function aNullCommaListCountsAsEmpty(): void
    {
        $sql = $this->sql();

        $part = "REPLACE(COALESCE(f.family_commalist, ''),";
        Assert::true(str_contains($sql, $part));
    }

    #[Test]
    public function theAreaIsSetEvenWhenAStreetHasNoRun(): void
    {
        $text = "TEST RUN\nTEST ROAD\n1 CANCELLED\n";
        $parsed = $this->parser()->parse($text);
        $sql = new RunSqlWriter(null, [], [], [], 'Test Area')->write($parsed);

        Assert::true(str_contains($sql, 'COALESCE(cs.category_primary_id'));
        Assert::true(str_contains($sql, "('Test Road',NULL,NULL,0)"));
    }

    #[Test]
    public function anImportedNoteIsComparedAsLiteralText(): void
    {
        $sql = $this->sql();

        Assert::true(str_contains($sql, "LOCATE(CONCAT('. ', n.note, '. '),"));
        Assert::false(str_contains($sql, 'LIKE'));
    }

    #[Test]
    public function onlyTheImportedStreetsAreMarkedContractedInStepTwo(): void
    {
        $sql = $this->sql();

        Assert::true(str_contains($sql, 'CREATE TEMPORARY TABLE s (street'));
        Assert::true(str_contains($sql, 'JOIN s ON s.street = f.family_name'));
        Assert::true(str_contains($sql, "('Test Avenue')"));
    }

    #[Test]
    public function oneNameUnderTwoSectorsIsWarnedAbout(): void
    {
        $text = "TEST RUN\nMAIN ROAD ZZ1 1AA\n1\nOTHER ROAD ZZ1 1AB\n2\n"
            . "MAIN ROAD ZZ2 1AA\n3\n";
        $parsed = $this->parser()->parse($text);
        $warnings = new RunSqlWriter()->warnings($parsed);

        Assert::same(count($warnings), 1);
        Assert::true(str_contains($warnings[0], 'Main Road'));
        Assert::true(str_contains($warnings[0], 'ZZ1 1, ZZ2 1'));
    }

    #[Test]
    public function aStreetThatContinuesInOneSectorIsNotWarnedAbout(): void
    {
        $text = "TEST RUN\nMAIN ROAD ZZ1 1AA\n1\nMAIN ROAD CONTINUES\n2\n";
        $parsed = $this->parser()->parse($text);

        Assert::same(new RunSqlWriter()->warnings($parsed), []);
    }

    #[Test]
    public function anEmptyStretchStillMarksItsStreetContracted(): void
    {
        $text = "TEST RUN\nTEST ROAD ZZ1 1AA\n1\nTEST ROAD ZZ1 1AA TAGA\n";
        $sql = new RunSqlWriter('Alpha')->write($this->parser()->parse($text));

        Assert::true(str_contains($sql, "('Test Road','Alpha','ZZ11AA',1)"));
    }

    #[Test]
    public function aHouseWithALeadingZeroIsTheSameHouse(): void
    {
        $text = "TEST RUN\nTEST ROAD ZZ1 1AA\n01\n1 CANCELLED\n12a\n12A\n";
        $sql = new RunSqlWriter('Alpha')->write($this->parser()->parse($text));

        Assert::same(substr_count($sql, "('Test Road','01')"), 1);
        Assert::false(str_contains($sql, "('Test Road','1')"));
        Assert::same(substr_count($sql, "('Test Road',1,'','CANCELLED',1,1)"), 1);
        Assert::same(substr_count($sql, "('Test Road','12A')"), 1);
    }

    #[Test]
    public function aShortNoteIsNotHiddenInsideALongerOne(): void
    {
        $text = "TEST RUN\nTEST ROAD ZZ1 1AA\n4   fronts only\n"
            . "TEST ROAD CONTINUES\n4   front\n";
        $sql = new RunSqlWriter('Alpha')->write($this->parser()->parse($text));

        Assert::true(str_contains($sql, "('Test Road',4,'','fronts only',0,1)"));
        Assert::true(str_contains($sql, "('Test Road',4,'','front',0,2)"));
    }

    #[Test]
    public function theSameNoteWrittenTwiceIsKeptOnce(): void
    {
        $text = "TEST RUN\nTEST ROAD ZZ1 1AA\n4   front\n"
            . "TEST ROAD CONTINUES\n4   front\n";
        $sql = new RunSqlWriter('Alpha')->write($this->parser()->parse($text));

        Assert::true(str_contains($sql, "'front'"));
        Assert::false(str_contains($sql, 'front. front'));
    }

    #[Test]
    public function aNoteOfOnlyUnusualBlanksIsNoNote(): void
    {
        $blanks = ["\u{200B}", "\u{2003}\u{2003}", "\u{202F}", "\u{3000}"];
        $text = "TEST RUN\nTEST ROAD ZZ1 1AA\n";
        foreach ($blanks as $at => $blank) {
            $text .= ($at + 1) . $blank . "\n";
        }
        $text .= "7   real\n";
        $sql = new RunSqlWriter('Alpha')->write($this->parser()->parse($text));

        foreach ([1, 2, 3, 4] as $number) {
            Assert::false(str_contains($sql, "('Test Road',$number,"));
        }
        Assert::true(str_contains($sql, "('Test Road',7,'','real',0,1)"));
    }

    #[Test]
    public function anUnusualBlankInsideANoteBecomesAnOrdinaryOne(): void
    {
        $text = "TEST RUN\nTEST ROAD ZZ1 1AA\n5   front\u{2003}door\n";
        $sql = new RunSqlWriter('Alpha')->write($this->parser()->parse($text));

        Assert::true(str_contains($sql, "('Test Road',5,'','front door',0,1)"));
    }

    #[Test]
    public function aNoteThatIsNotValidUtf8IsNotLost(): void
    {
        $house = new RunHouse('5', "cafe\xE9  door", [], 3);
        $houses = [$house];
        $seg = new RunSegment('Test Road', 'ZZ1 1AA', null, false, $houses, [], 2);
        $run = new ParsedRun('TEST RUN', [], [$seg], []);
        $sql = new RunSqlWriter('Alpha')->write($run);

        Assert::true(str_contains($sql, "('Test Road',5,"));
        Assert::true(str_contains($sql, 'door'));
    }
    #[Test]
    public function aRunWithNoStreetGivesACommentAndNoSql(): void
    {
        $parsed = $this->parser()->parse("JUST A TITLE\n");
        $sql = new RunSqlWriter('Alpha')->write($parsed);

        Assert::same($sql, "-- no street with a house was found\n");
    }
}

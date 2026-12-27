<?php

declare(strict_types=1);

namespace App\Invoice\HomeCareRunImport;

/**
 * Turns a parsed run into raw SQL for the streets (family) and dwellings of an
 * install, to be read and then run by hand with mysql. It only builds text:
 * nothing is written to a file or a database here.
 *
 * Step 1 puts each street in with its house numbers as the comma list the
 * Dwelling Generator reads, or adds the missing numbers to a street that is
 * already there. The generator is then run in the application. Step 2 puts
 * the notes on the dwellings it made, switches off the cancelled ones and
 * marks the houses of every contracted street (a contracted tag in the heading).
 *
 * @psalm-type Street = array{
 *     postcode: string|null,
 *     near: string|null,
 *     contracted: bool,
 *     houses: array<string, RunHouse>,
 * }
 */
final readonly class RunSqlWriter
{
    private const int NOTE_MAX = 255;

    /**
     * @param string|null $defaultRun the run (category secondary) a new street
     *        goes into; null leaves a new street with no run, to be set later
     * @param array<string, string> $runByDistrict a run for a postcode sector
     *        or district, for example ['ZZ1 2' => 'A', 'ZZ1' => 'B']; a
     *        sector beats its district
     * @param list<string> $redact words (a person's name) removed from notes
     * @param array<string, string> $aliases a street name as written (any case)
     *        and the name it really has, for example ['Sample' => 'Sample Way']
     * @param string|null $sectorArea the name of an existing area (category
     *        primary): a street with no other run goes into a run named after
     *        its postcode sector, such as "ZZ1 2", made under that area
     */
    public function __construct(
        private ?string $defaultRun = null,
        private array $runByDistrict = [],
        private array $redact = [],
        private array $aliases = [],
        private ?string $sectorArea = null,
    ) {
    }

    /**
     * A street is told apart by its name alone, so one name written under two
     * postcode sectors is read as one street. Say so, so that it can be split.
     *
     * @return list<string>
     */
    public function warnings(ParsedRun $run): array
    {
        $sectors = [];
        foreach ($run->segments as $segment) {
            $sector = self::sector($segment->postcode);
            if ([] !== $segment->houses && '' !== $sector) {
                $sectors[$this->streetName($segment->street)][$sector] = true;
            }
        }
        $warnings = [];
        foreach ($sectors as $name => $found) {
            if (count($found) > 1) {
                $list = implode(', ', array_keys($found));
                $warnings[] = sprintf(
                    '%s is under more than one postcode sector (%s) and is read'
                    . ' as one street; give them different names to keep them'
                    . ' apart.',
                    $name,
                    $list,
                );
            }
        }
        return $warnings;
    }

    public function write(ParsedRun $run): string
    {
        $streets = $this->streets($run);
        if ([] === $streets) {
            return "-- no street with a house was found\n";
        }
        return implode("\n", [
            ...$this->stepOne($streets),
            '',
            ...$this->stepTwo($streets),
            '',
        ]);
    }

    /**
     * The streets in the order met, a street that comes back merged into its
     * first stretch, a street with no house left out.
     *
     * @return array<string, Street>
     */
    private function streets(ParsedRun $run): array
    {
        $withHouses = array_filter(
            $run->segments,
            static fn (RunSegment $one): bool => [] !== $one->houses,
        );
        $near = self::neighbours($withHouses);
        $streets = [];
        foreach ($run->segments as $at => $segment) {
            $name = $this->streetName($segment->street);
            $streets[$name] ??= [
                'postcode' => $segment->postcode,
                'near' => null,
                'contracted' => false,
                'houses' => [],
            ];
            $streets[$name]['near'] ??= $near[$at] ?? null;
            $streets[$name]['postcode'] ??= $segment->postcode;
            $streets[$name]['contracted'] = $streets[$name]['contracted']
                || $segment->contracted;
            foreach ($segment->houses as $house) {
                $key = self::houseKey($house->number);
                $seen = $streets[$name]['houses'][$key] ?? null;
                $streets[$name]['houses'][$key] = null === $seen
                    ? $house
                    : self::joined($seen, $house);
            }
        }
        $streets = array_filter(
            $streets,
            static fn (array $street): bool => [] !== $street['houses'],
        );
        uasort(
            $streets,
            static fn (array $a, array $b): int => strcmp(
                self::sectorOf($a) ?: '~',
                self::sectorOf($b) ?: '~',
            ),
        );
        return $streets;
    }

    /**
     * A street with no postcode is cleaned between the streets around it in
     * the file, so it borrows the postcode of the stretch before it, or of the
     * one after it when it comes first. Every stretch is looked at in the order
     * written, before a street that comes back is merged. The borrowed one is
     * kept apart: it is used for the sector (the run) only, never stored.
     *
     * @param array<int, RunSegment> $segments
     * @return array<int, string|null>
     */
    private static function neighbours(array $segments): array
    {
        $near = [];
        $known = null;
        foreach ($segments as $at => $segment) {
            $known = $segment->postcode ?? $known;
            $near[$at] = $segment->postcode ?? $known;
        }
        $next = null;
        foreach (array_reverse($segments, true) as $at => $segment) {
            $next = $segment->postcode ?? $next;
            $near[$at] ??= $next;
        }
        return $near;
    }

    /** "01" and "1" are one house; "12a" and "12A" too. */
    private static function houseKey(string $number): string
    {
        $found = 1 === preg_match('/^0*(\d+)([A-Za-z]*)$/', $number, $m);

        return $found ? $m[1] . strtoupper($m[2]) : $number;
    }

    /** One house written twice keeps every flag and each distinct note. */
    private static function joined(RunHouse $first, RunHouse $again): RunHouse
    {
        $flags = array_values(array_unique([...$first->flags, ...$again->flags]));
        $entries = explode('. ', $first->note);
        $add = '' !== $again->note && !in_array($again->note, $entries, true);
        $note = $add
            ? ('' === $first->note ? '' : $first->note . '. ') . $again->note
            : $first->note;
        return new RunHouse($first->number, $note, $flags, $first->line);
    }

    /**
     * The sector of the street's own postcode, else of its neighbour's.
     *
     * @param Street $street
     */
    private static function sectorOf(array $street): string
    {
        return self::sector($street['postcode'] ?? $street['near']);
    }

    /**
     * @param array<string, Street> $streets
     * @return list<string>
     */
    private function stepOne(array $streets): array
    {
        $houses = [];
        $table = [];
        foreach ($streets as $name => $street) {
            $quoted = self::q($name);
            foreach ($street['houses'] as $house) {
                $houses[] = '(' . $quoted . ',' . self::q($house->number) . ')';
            }
            $postcode = self::compact($street['postcode']);
            $table[] = sprintf(
                '(%s,%s,%s,%d)',
                $quoted,
                self::orNull($this->runFor($street['postcode'] ?? $street['near'])),
                self::orNull($postcode),
                $street['contracted'] ? 1 : 0,
            );
        }
        return [
            '-- STEP 1: the streets. Read it, then run it in mysql.',
            ...$this->groups($streets),
            'START TRANSACTION;',
            '-- a long list of house numbers must not be cut short',
            'SET SESSION group_concat_max_len = 1000000;',
            'CREATE TEMPORARY TABLE h (seq INT AUTO_INCREMENT PRIMARY KEY,'
                . ' street VARCHAR(100), num VARCHAR(10));',
            'INSERT INTO h (street, num) VALUES',
            ' ' . implode(",\n ", $houses) . ';',
            'CREATE TEMPORARY TABLE t (street VARCHAR(100), runname'
                . ' VARCHAR(100) NULL, pc VARCHAR(10) NULL, contracted TINYINT);',
            'INSERT INTO t VALUES',
            ' ' . implode(",\n ", $table) . ';',
            '',
            ...$this->newRuns(),
            '-- a street already there gets the house numbers it lacks',
            'UPDATE family f',
            "   SET f.family_commalist = CONCAT_WS(', ',",
            "       NULLIF(f.family_commalist, ''),",
            "       (SELECT GROUP_CONCAT(h.num ORDER BY h.seq SEPARATOR ', ')",
            '          FROM h WHERE h.street = f.family_name',
            '           AND FIND_IN_SET(h.num,',
            "               REPLACE(COALESCE(f.family_commalist, ''),",
            "                       ' ', '')) = 0))",
            ' WHERE f.family_name IN (SELECT street FROM t)'
                . $this->scope('f') . ';',
            '',
            '-- a contracted street is marked (a mark is never taken off here)',
            'UPDATE family f JOIN t ON t.street = f.family_name',
            '   SET f.contracted = 1 WHERE t.contracted = 1'
                . $this->scope('f') . ';',
            '',
            '-- a street not there yet is added with all its house numbers',
            'INSERT INTO family (family_name, category_primary_id,',
            '       category_secondary_id, family_commalist,',
            '       family_productprefix, postcode, contracted)',
            'SELECT t.street, ' . $this->primaryId() . ', cs.id,',
            "       (SELECT GROUP_CONCAT(h.num ORDER BY h.seq SEPARATOR ', ')",
            "          FROM h WHERE h.street = t.street), 'No:', t.pc,",
            '       t.contracted',
            $this->runJoin(),
            ' WHERE NOT EXISTS (SELECT 1 FROM family x',
            '                    WHERE x.family_name = t.street'
                . $this->scope('x') . ');',
            '',
            '-- streets with no run yet: set the run in the street list',
            'SELECT f.family_name FROM family f JOIN t',
            '       ON t.street = f.family_name',
            ' WHERE f.category_secondary_id IS NULL' . $this->scope('f') . ';',
            'DROP TEMPORARY TABLE h;',
            'DROP TEMPORARY TABLE t;',
            'COMMIT;',
            '',
            '-- Now, in the application: tick these streets in the street list',
            '-- and choose Generate, then Generate dwellings.',
        ];
    }

    /** @return list<string> the runs not yet there, made under the area */
    private function newRuns(): array
    {
        if (null === $this->sectorArea) {
            return [];
        }
        $area = self::q($this->sectorArea);
        return [
            '-- the area and any run not there yet are made',
            'INSERT INTO category_primary (name)',
            'SELECT ' . $area . ' FROM DUAL WHERE NOT EXISTS (SELECT 1',
            '         FROM category_primary WHERE name = ' . $area . ');',
            'INSERT INTO category_secondary (category_primary_id, name)',
            'SELECT DISTINCT cp.id, t.runname FROM t',
            '  JOIN category_primary cp ON cp.name = ' . $area,
            ' WHERE t.runname IS NOT NULL AND NOT EXISTS (SELECT 1',
            '         FROM category_secondary x WHERE x.name = t.runname',
            '           AND x.category_primary_id = cp.id);',
            '',
        ];
    }

    /** Only the streets of the area, when there is one, as " AND ...". */
    private function scope(string $alias): string
    {
        if (null === $this->sectorArea) {
            return '';
        }
        return ' AND ' . $alias . '.category_primary_id = (SELECT id'
            . ' FROM category_primary WHERE name = '
            . self::q($this->sectorArea) . ' LIMIT 1)';
    }

    /** The street's area: its run's, else the requested one. */
    private function primaryId(): string
    {
        if (null === $this->sectorArea) {
            return 'cs.category_primary_id';
        }
        return 'COALESCE(cs.category_primary_id, (SELECT id FROM'
            . ' category_primary WHERE name = ' . self::q($this->sectorArea)
            . ' LIMIT 1))';
    }

    /** The run is looked for under the area, when there is one. */
    private function runJoin(): string
    {
        if (null === $this->sectorArea) {
            return '  FROM t LEFT JOIN category_secondary cs'
                . ' ON cs.name = t.runname';
        }
        return '  FROM t LEFT JOIN category_secondary cs ON cs.name = t.runname'
            . ' AND cs.category_primary_id = (SELECT id FROM category_primary'
            . ' WHERE name = ' . self::q($this->sectorArea) . ' LIMIT 1)';
    }

    /**
     * One row per note entry of each house with something to say, so each
     * entry is added, or found already there, on its own.
     *
     * @param array<string, Street> $streets
     * @return array{rows: list<string>, parts: int}
     */
    private function noteRows(array $streets): array
    {
        $rows = [];
        $parts = 0;
        foreach ($streets as $name => $street) {
            foreach ($street['houses'] as $number => $house) {
                $note = $this->note($house->note);
                $off = $house->isInactive();
                if ('' === $note && !$off) {
                    continue;
                }
                preg_match('/^(\d+)([A-Z]*)$/', (string) $number, $parts2);
                $found = array_filter(explode('. ', $note), 'strlen');
                $entries = [] === $found ? [null] : array_values($found);
                foreach ($entries as $at => $entry) {
                    $rows[] = sprintf(
                        '(%s,%d,%s,%s,%d,%d)',
                        self::q($name),
                        (int) ($parts2[1] ?? 0),
                        self::q($parts2[2] ?? ''),
                        null === $entry ? 'NULL' : self::q($entry),
                        $off ? 1 : 0,
                        $at + 1,
                    );
                    $parts = max($parts, $at + 1);
                }
            }
        }
        return ['rows' => $rows, 'parts' => $parts];
    }

    /** @return list<string> the UPDATE that adds one part of each note */
    private function noteUpdate(int $part): array
    {
        return [
            '-- notes, part ' . $part . ': added to what is there, never repeated',
            'UPDATE dwelling d',
            '  JOIN family f ON f.id = d.family_id',
            '  JOIN n ON n.street = f.family_name' . $this->scope('f'),
            '        AND n.num = d.house_number_numeric',
            "        AND n.sfx = COALESCE(d.house_number_suffix, '')",
            '        AND n.part = ' . $part,
            ' SET d.note = CASE',
            '       WHEN n.note IS NULL THEN d.note',
            "       WHEN d.note IS NULL OR d.note = '' THEN n.note",
            "       WHEN LOCATE(CONCAT('. ', n.note, '. '),",
            "                   CONCAT('. ', d.note, '. ')) > 0 THEN d.note",
            "       ELSE LEFT(CONCAT(d.note, '. ', n.note), 255) END,",
            '     d.active = IF(n.off = 1, 0, d.active)',
            ' WHERE d.flat_unit IS NULL;',
        ];
    }

    /**
     * @param array<string, Street> $streets
     * @return list<string>
     */
    private function stepTwo(array $streets): array
    {
        $notes = $this->noteRows($streets);
        $rows = $notes['rows'];
        $names = array_map(
            static fn (string $name): string => '(' . self::q($name) . ')',
            array_keys($streets),
        );
        $lines = [
            '-- STEP 2: after the generator has made the dwellings.',
            'START TRANSACTION;',
            'CREATE TEMPORARY TABLE s (street VARCHAR(100));',
            'INSERT INTO s VALUES',
            ' ' . implode(",\n ", $names) . ';',
            '',
        ];
        if ([] !== $rows) {
            array_push(
                $lines,
                'CREATE TEMPORARY TABLE n (street VARCHAR(100), num INT,'
                    . ' sfx VARCHAR(5), note VARCHAR(255), off TINYINT,'
                    . ' part TINYINT);',
                'INSERT INTO n VALUES',
                ' ' . implode(",\n ", $rows) . ';',
                '',
            );
            for ($part = 1; $part <= $notes['parts']; $part++) {
                array_push($lines, ...$this->noteUpdate($part));
            }
            array_push($lines, 'DROP TEMPORARY TABLE n;', '');
        }
        array_push(
            $lines,
            '-- every house of a contracted street in this file is contracted',
            'UPDATE dwelling d JOIN family f ON f.id = d.family_id',
            '  JOIN s ON s.street = f.family_name',
            '   SET d.contracted = 1 WHERE f.contracted = 1'
                . $this->scope('f') . ';',
            'DROP TEMPORARY TABLE s;',
            'SELECT COUNT(*) dwellings, SUM(contracted) contracted_dwellings,',
            '       SUM(active = 0) inactive FROM dwelling;',
            'COMMIT;',
        );
        return $lines;
    }

    /**
     * The streets grouped by postcode sector, as comments, to help choose a
     * run for a whole group.
     *
     * @param array<string, Street> $streets
     * @return list<string>
     */
    private function groups(array $streets): array
    {
        $groups = [];
        foreach ($streets as $name => $street) {
            $sector = self::sectorOf($street);
            $groups['' === $sector ? '(no postcode)' : $sector][] = $name;
        }
        $lines = ['-- Streets by postcode sector:'];
        foreach ($groups as $sector => $names) {
            $lines[] = sprintf(
                '--   %s (%d): %s',
                $sector,
                count($names),
                implode(', ', $names),
            );
        }
        return $lines;
    }

    /** The street's real name when it was written short or wrongly. */
    private function streetName(string $written): string
    {
        foreach ($this->aliases as $from => $to) {
            if (0 === strcasecmp($from, $written)) {
                return $to;
            }
        }
        return $written;
    }

    /** "ZZ1 3NL" is in the sector "ZZ1 3", or '' with no postcode. */
    private static function sector(?string $postcode): string
    {
        $found = null !== $postcode
            && 1 === preg_match('/^(\S+)\s+(\d)/', $postcode, $m);
        return $found ? strtoupper($m[1] . ' ' . $m[2]) : '';
    }

    private function runFor(?string $postcode): ?string
    {
        $sector = self::sector($postcode);
        $district = strtoupper((string) strstr($sector . ' ', ' ', true));
        return $this->runByDistrict[$sector]
            ?? $this->runByDistrict[$district]
            ?? $this->defaultRun
            ?? (null === $this->sectorArea || '' === $sector ? null : $sector);
    }

    /** The note as it is stored: names removed, tidy, at most 255 characters. */
    private function note(string $note): string
    {
        foreach ($this->redact as $word) {
            $pattern = '/\b' . preg_quote($word, '/') . '\b/i';
            $note = (string) preg_replace($pattern, '', $note);
        }
        // non-breaking and zero-width spaces count as blanks; text that is not
        // valid UTF-8 falls back to plain whitespace so the note is not lost
        $tidy = preg_replace('/[\s\p{Z}\p{Cf}]+/u', ' ', $note)
            ?? preg_replace('/\s+/', ' ', $note);
        $note = trim((string) $tidy, " \t.,-");
        return mb_substr($note, 0, self::NOTE_MAX);
    }

    /** "ZZ1 3NL" is stored as "ZZ13NL". */
    private static function compact(?string $postcode): ?string
    {
        return null === $postcode
            ? null
            : strtoupper(str_replace(' ', '', $postcode));
    }

    /** A SQL string literal, or NULL when there is no value. */
    private static function orNull(?string $value): string
    {
        return null === $value ? 'NULL' : self::q($value);
    }

    /** A SQL string literal. */
    private static function q(string $value): string
    {
        return "'" . str_replace(['\\', "'"], ['\\\\', "''"], $value) . "'";
    }
}

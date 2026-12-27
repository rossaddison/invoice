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
        $streets = [];
        foreach ($run->segments as $segment) {
            $name = $this->streetName($segment->street);
            $streets[$name] ??= [
                'postcode' => $segment->postcode,
                'near' => null,
                'contracted' => false,
                'houses' => [],
            ];
            $streets[$name]['postcode'] ??= $segment->postcode;
            $streets[$name]['contracted'] = $streets[$name]['contracted']
                || $segment->contracted;
            foreach ($segment->houses as $house) {
                $streets[$name]['houses'][$house->number] ??= $house;
            }
        }
        $streets = array_filter(
            $streets,
            static fn (array $street): bool => [] !== $street['houses'],
        );
        $streets = self::nearby($streets);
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
     * the file, so it borrows the postcode of the street before it, or of the
     * one after it when it comes first. The borrowed one is kept apart: it is
     * used for the sector (the run) only, never stored as the street's own.
     *
     * @param array<string, Street> $streets
     * @return array<string, Street>
     */
    private static function nearby(array $streets): array
    {
        $known = null;
        foreach ($streets as $name => $street) {
            $known = $street['postcode'] ?? $known;
            $streets[$name]['near'] = $street['postcode'] ?? $known;
        }
        $next = null;
        foreach (array_reverse($streets, true) as $name => $street) {
            $next = $street['postcode'] ?? $next;
            $streets[$name]['near'] ??= $next;
        }
        return $streets;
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
            foreach (array_keys($street['houses']) as $number) {
                $houses[] = '(' . $quoted . ',' . self::q((string) $number) . ')';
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
            "               REPLACE(f.family_commalist, ' ', '')) = 0))",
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
            'SELECT t.street, cs.category_primary_id, cs.id,',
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
     * @param array<string, Street> $streets
     * @return list<string>
     */
    private function stepTwo(array $streets): array
    {
        $rows = [];
        foreach ($streets as $name => $street) {
            foreach ($street['houses'] as $number => $house) {
                $note = $this->note($house->note);
                $off = $house->isInactive();
                if ('' === $note && !$off) {
                    continue;
                }
                preg_match('/^(\d+)([A-Z]*)$/', (string) $number, $parts);
                $rows[] = sprintf(
                    '(%s,%d,%s,%s,%d)',
                    self::q($name),
                    (int) ($parts[1] ?? 0),
                    self::q($parts[2] ?? ''),
                    '' === $note ? 'NULL' : self::q($note),
                    $off ? 1 : 0,
                );
            }
        }
        $lines = [
            '-- STEP 2: after the generator has made the dwellings.',
            'START TRANSACTION;',
        ];
        if ([] !== $rows) {
            array_push(
                $lines,
                'CREATE TEMPORARY TABLE n (street VARCHAR(100), num INT,'
                    . ' sfx VARCHAR(5), note VARCHAR(255), off TINYINT);',
                'INSERT INTO n VALUES',
                ' ' . implode(",\n ", $rows) . ';',
                '',
                '-- a note is added to one already there, never repeated',
                'UPDATE dwelling d',
                '  JOIN family f ON f.id = d.family_id',
                '  JOIN n ON n.street = f.family_name' . $this->scope('f'),
                '        AND n.num = d.house_number_numeric',
                "        AND n.sfx = COALESCE(d.house_number_suffix, '')",
                ' SET d.note = CASE',
                "       WHEN n.note IS NULL THEN d.note",
                "       WHEN d.note IS NULL OR d.note = '' THEN n.note",
                "       WHEN d.note LIKE CONCAT('%', n.note, '%') THEN d.note",
                "       ELSE LEFT(CONCAT(d.note, '. ', n.note), 255) END,",
                '     d.active = IF(n.off = 1, 0, d.active)',
                ' WHERE d.flat_unit IS NULL;',
                'DROP TEMPORARY TABLE n;',
                '',
            );
        }
        array_push(
            $lines,
            '-- every house of a contracted street is contracted',
            'UPDATE dwelling d JOIN family f ON f.id = d.family_id',
            '   SET d.contracted = 1 WHERE f.contracted = 1;',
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
        $note = trim((string) preg_replace('/\s+/', ' ', $note), " \t.,-");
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

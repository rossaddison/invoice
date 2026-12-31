<?php

declare(strict_types=1);

namespace App\Invoice\HomeCareRunImport;

/**
 * The note rows and note updates of step 2 of the run SQL: one row per note
 * entry of each house with something to say, then the UPDATE that adds each
 * part of the notes to the dwellings. It only builds text.
 *
 * @psalm-import-type Street from RunSqlWriter
 */
final readonly class RunNoteSql
{
    private const int NOTE_MAX = 255;

    /**
     * @param list<string> $redact words (a person's name) removed from notes
     */
    public function __construct(private array $redact = [])
    {
    }

    /**
     * One row per note entry of each house with something to say, so each
     * entry is added, or found already there, on its own.
     *
     * @param array<string, Street> $streets
     * @return array{rows: list<string>, parts: int}
     */
    public function rows(array $streets): array
    {
        $rows = [];
        $parts = 0;
        foreach ($streets as $name => $street) {
            foreach ($street['houses'] as $number => $house) {
                $own = $this->houseRows((string) $name, (string) $number, $house);
                $rows = [...$rows, ...$own];
                $parts = max($parts, count($own));
            }
        }
        return ['rows' => $rows, 'parts' => $parts];
    }

    /**
     * The rows of one house: none when it has no note and is not switched off.
     *
     * @return list<string>
     */
    private function houseRows(string $name, string $number, RunHouse $house): array
    {
        $note = $this->note($house->note);
        $off = $house->isInactive();
        if ('' === $note && !$off) {
            return [];
        }
        preg_match('/^(\d+)([A-Z]*)$/', $number, $split);
        $found = array_filter(explode('. ', $note), 'strlen');
        $entries = [] === $found ? [null] : array_values($found);
        $rows = [];
        foreach ($entries as $at => $entry) {
            $rows[] = sprintf(
                '(%s,%d,%s,%s,%d,%d)',
                SqlText::q($name),
                (int) ($split[1] ?? 0),
                SqlText::q($split[2] ?? ''),
                SqlText::orNull($entry),
                $off ? 1 : 0,
                $at + 1,
            );
        }
        return $rows;
    }

    /**
     * The UPDATE that adds one part of each note.
     *
     * @param string $scope the streets of the area, as " AND ...", or ''
     * @return list<string>
     */
    public function update(int $part, string $scope): array
    {
        return [
            '-- notes, part ' . $part . ': added to what is there, never repeated',
            'UPDATE dwelling d',
            '  JOIN family f ON f.id = d.family_id',
            '  JOIN n ON n.street = f.family_name' . $scope,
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
}

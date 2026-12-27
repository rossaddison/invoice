<?php

declare(strict_types=1);

/**
 * Reads a run as it is kept in the lead's document (pasted text) on standard
 * input and prints, on standard output, the SQL that puts its streets and
 * dwellings into an install. It never writes a file, so nothing about real
 * customers lands on the machine: pipe the text in and read the SQL on screen.
 *
 *   php bin/run-text-to-sql.php [--run=Alpha] \
 *       [--run-for=ZZ1:Alpha,ZZ2:Beta] [--redact=Name1,Name2] < run.txt
 *
 *   --run      the run (category secondary) a new street goes into; without
 *              it a new street has no run, to be set in the street list
 *   --run-for  a run for a postcode sector or district, such as ZZ1:Name or
 *              "ZZ1 2":Name; a sector beats a district, which beats --run
 *   --redact   words removed from the notes, such as a person's name
 *   --alias    streets written short or wrongly: "Sample=Sample Way,Test
 *              Cresent=Test Crescent"
 *   --tags     words a street heading may end with, such as a code for who
 *              does the work: "TAGA,TAGB"; they are not part of the name
 *   --contracted-tags  the tags that mark a street, and so its houses, as
 *              contracted: "TAGA"
 *   --sector-area  the name of an existing area: a street with no other run
 *              goes into a run named after its postcode sector ("ZZ1 2"),
 *              made under that area; rename the runs later
 *
 * Warnings (a count that does not match, a street with no houses) go to
 * standard error. See App\Invoice\HomeCareRunImport\RunSqlWriter.
 */

use App\Invoice\HomeCareRunImport\RunHouseListParser;
use App\Invoice\HomeCareRunImport\RunSqlWriter;

require dirname(__DIR__) . '/vendor/autoload.php';

$names = ['run:', 'run-for::', 'redact::', 'alias::', 'sector-area::',
    'tags::', 'contracted-tags::'];
$options = getopt('', $names);
$run = is_string($options['run'] ?? null) ? $options['run'] : '';
$byDistrict = [];
$forOption = is_string($options['run-for'] ?? null) ? $options['run-for'] : '';
foreach (explode(',', $forOption) as $pair) {
    [$district, $name] = array_pad(explode(':', $pair, 2), 2, '');
    if ('' !== trim($district) && '' !== trim($name)) {
        $byDistrict[strtoupper(trim($district))] = trim($name);
    }
}
$aliases = [];
$aliasOption = is_string($options['alias'] ?? null) ? $options['alias'] : '';
foreach (explode(',', $aliasOption) as $pair) {
    [$from, $to] = array_pad(explode('=', $pair, 2), 2, '');
    if ('' !== trim($from) && '' !== trim($to)) {
        $aliases[trim($from)] = trim($to);
    }
}
$redactOption = is_string($options['redact'] ?? null) ? $options['redact'] : '';
$redact = array_values(array_filter(
    array_map('trim', explode(',', $redactOption)),
    static fn (string $word): bool => '' !== $word,
));

$text = (string) stream_get_contents(STDIN);
if ('' === trim($text)) {
    fwrite(STDERR, "Nothing on standard input: pipe the run text in.\n");
    exit(1);
}

$csv = static function (string $key) use ($options): array {
    $value = is_string($options[$key] ?? null) ? $options[$key] : '';
    $words = array_map('trim', explode(',', $value));
    return array_values(array_filter(
        $words,
        static fn (string $word): bool => '' !== $word,
    ));
};
$parsed = new RunHouseListParser($csv('tags'), $csv('contracted-tags'))
    ->parse($text);
foreach ($parsed->warnings as $warning) {
    fwrite(STDERR, 'Warning: ' . $warning . "\n");
}
$default = '' === $run ? null : $run;
$area = is_string($options['sector-area'] ?? null)
    ? trim($options['sector-area'])
    : '';
$areaName = '' === $area ? null : $area;
echo new RunSqlWriter($default, $byDistrict, $redact, $aliases, $areaName)
    ->write($parsed);

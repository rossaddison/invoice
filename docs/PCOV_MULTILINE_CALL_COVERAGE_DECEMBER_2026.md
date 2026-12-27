# pcov and the uncovered `);` line (December 2026)

SonarCloud's gate wants **80% coverage on new code**. CI measures PHP coverage with
**pcov**. pcov sometimes reports a line as **0 hits when the line was executed**. This
guide says which lines, how to spot them, and what to do about them.

## What you see

A new method is fully tested, yet SonarCloud lists lines in it as uncovered. The lines are:

- the **method signature** (`public function add(`, `private function x(`),
- the **closing `);`** of a call that is written over several lines,
- the **argument lines** inside such a call (`'warning',`, `['code' => $x],`).

Example, from pull request #203 (company logo upload). Every branch had a test, and the
report still listed this as uncovered:

```php
$this->flashMessage(
    'warning',
    $problem ?? $this->translator->translate(
        'company.private.logo.no.file',
    ),
);                                   // <- 0 hits, although the call ran
```

## What fixed it

Writing the same calls on one line. Same behaviour, same tests:

```php
$message = $problem ?? $this->translator->translate('company.private.logo.no.file');
$this->flashMessage('warning', $message);
```

| Pull request #203 | New lines to cover | Uncovered | New-code coverage |
|---|---|---|---|
| Before (multi-line calls) | 49 | 12 | 75.5% |
| After (single-line calls) | 41 | 7 | 82.9% |

Fewer lines to cover and fewer uncovered: the continuation lines of a call were counted as
code to cover, and the closing line was never credited. This is what the SonarCloud report
showed. I have not read pcov's source to confirm why, so treat it as an observed pattern,
not a proven rule.

## Find them

List the uncovered lines of a pull request (the answer is HTML-escaped; the line numbers
are what matter, then open the file at those lines):

```sh
curl -s "https://sonarcloud.io/api/sources/lines?key=rossaddison_inv:src/Path/File.php&pullRequest=N" \
  | grep -oE '"line":[0-9]+[^}]*"lineHits":0' | grep -oE '"line":[0-9]+'
```

The totals:

```sh
curl -s "https://sonarcloud.io/api/measures/component?component=rossaddison_inv&pullRequest=N&metricKeys=new_coverage,new_uncovered_lines,new_lines_to_cover"
```

Old lines of the same file also appear in the list. Only **new** lines count towards the
gate, so compare the line numbers with `git diff -U0`.

## What to do

1. **Write the tests first.** A real gap (a branch no test reaches) is the main cause of
   low coverage. Do not hide that behind a formatting change.
2. **Then look at what is left.** If the remaining uncovered lines are signatures or `);`
   lines, collapse the new multi-line calls where it stays readable:
   - put long arguments in a variable first (`$key = '…'; $args = [...];`),
   - keep each line within **85 characters** (Codacy fails longer lines),
   - do not touch old lines: they are not new code and the diff gets noisy.
3. **Leave some alone.** A constructor call with named arguments is clearer on several lines
   than on one. If the gate still fails because of a few such lines, say so in the pull
   request. The SonarCloud gate does not block merging.

## Files outside `src` showed no hits at all

A second cause of "uncovered" lines is not an artefact of the report but of what
pcov is told to record. Testo is set to measure `src` and `config`
(`testo.php`), yet pcov records only the folder it is given, and with none given it
picks `src`. In pull request #193 every line of
`config/common/routes/routes-invoice.php`, old lines included, showed 0 hits in
SonarCloud although the config tests load that file. Any pull request that adds a
route therefore lost those lines from its new-code coverage.

The coverage job in `.github/workflows/invoice_build.yml` now sets
`pcov.directory` to the workspace and leaves `vendor` out with `pcov.exclude`. How to
tell whether it worked: after a pull request that touches a route file, the lines of
that file should show hits in the SonarCloud line view. pcov is not installed on the
local WAMP (Xdebug is), so this can only be checked on CI.

## Related

- [SONARCLOUD_FIRST_GATE.md](SONARCLOUD_FIRST_GATE.md) and
  [SONARCLOUD_SETUP.md](SONARCLOUD_SETUP.md): the gate and its conditions.
- [CODECEPTION_COVERAGE_AUGUST_2026.md](CODECEPTION_COVERAGE_AUGUST_2026.md): why CI
  measures coverage with pcov and only Unit + Testo.

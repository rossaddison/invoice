# Psalm and PHPStan: A Comparison and How We Run Both — November 2026

## Why this page

Psalm is updated less often than PHPStan, and the Yii packages have started to ship their types for PHPStan (the
`yiisoft/data` 2.0.1 and `yiisoft/html` 4.3.0 update tightened annotations that Psalm then reported on code nobody had
touched). So there is now a **PHPStan** run beside the Psalm one. This page records what was measured, what each tool is
good for, and the plan for raising PHPStan's level. It is an evaluation of this codebase on 2026-11-29, not a general
review of the tools.

## What is set up

| | Psalm | PHPStan |
|---|---|---|
| Version | 6.21.4 | 2.3.7 (already installed through Rector; now required directly in `require-dev`) |
| Config | `psalm.xml`, `psalm-baseline.xml` (20 entries, 3 files) | `phpstan.neon`, `phpstan-baseline.neon` (75 entries) |
| Level | `errorLevel="1"`, the strictest | `level: 1`, the second-lowest of 11 (0 to 10; `max` is the top) |
| Paths | `config`, `src`, `Tests` (not `Tests/Unit`), `resources/views`, `public/index.php`, `yii` | `config`, `src` |
| Workflow | `invoice_static.yml` (Ubuntu PHP 8.5 and Alpine PHP 8.4) | `invoice_phpstan.yml` (Ubuntu PHP 8.5) |
| State | Clean: no errors | Clean with the baseline |

Both workflows run `composer install` from the committed `composer.lock`, never `composer update`, so a pull request
cannot turn red because a package released that morning.

## What was measured

Run on this repository, locally, PHP 8.5, no result cache:

| Run | Result | Time |
|---|---|---|
| Psalm, full project, level 1 | 0 errors, 20 other (info) issues | about 135 s, 2.1 GB |
| PHPStan, `src` and `config`, level 1 | 75 errors (all in the baseline) | 219 s with an empty result cache, **7 s** on the next run |
| PHPStan level 3 | 454 errors | not timed |
| PHPStan level 5 | 1,045 errors | not timed |
| PHPStan level `max` | 7,413 errors | 44 s (with a result cache from an earlier run) |

Take the times with care. Psalm analysed more (Tests, views, unused-code detection on), PHPStan less, so they are not
like for like, and PHPStan's first run in a new CI job is the slow one (the workflow caches `runtime/phpstan`; Psalm is
run with `--no-cache` here). Psalm also runs its unused-code detection (`findUnusedCode`), which PHPStan only partly has.

### What the 7,413 errors at `max` are made of

| Kind | Count | Share |
|---|---|---|
| `missingType.generics` (a class used without `<T>`) | 3,327 | 45% |
| `missingType.iterableValue` (an `array` without its value type) | 1,123 | 15% |
| `cast.string`, `cast.int`, `cast.double` (casting a `mixed`) | 1,409 | 19% |
| `offsetAccess.nonOffsetAccessible` | 238 | 3% |
| `varTag.nativeType` | 174 | 2% |
| `argument.type` | 156 | 2% |
| `property.unusedType`, `property.onlyWritten` | 241 | 3% |
| everything else | about 700 | 10% |

So about 60% of `max` is "add a type to an array or a generic", which is documentation, not bugs. That is why the plan
below does not jump to `max`.

### What the 75 level-1 errors are

They are real disagreements, and Psalm at level 1 does not report them:

- **Properties read on a union that includes a string**: for example `$x->date_note` where the property is typed
  `DateTimeImmutable|string` (the Cycle entities and `ClientTrait4`). PHPStan says that is not safe on the `string` side.
- **Trait code that reads `$this->sR` or `$this->webViewRenderer`** "in the context of" a class where PHPStan resolves
  `$this` differently (the `Auth\Trait\Callback` family).
- **`??` on an array offset PHPStan can prove is a string** (the UBL/Peppol builders: `'Party'`, `'PayeeFinancialAccount'`).

Some of these will be real bugs, some are annotations that say more than the code does. Each needs a look; they are
baselined, not ignored.

## Where each tool is stronger

| | Psalm | PHPStan |
|---|---|---|
| **Update rate** | Slower | Faster; new rules and PHP versions arrive sooner |
| **Yii packages' own types** | Reports against them but is no longer what they are written for | The target of the current `yiisoft/*` annotations |
| **Taint analysis** (user input reaching SQL, HTML or a shell) | Built in | Not built in |
| **Unused code** (methods, properties, classes) | Built in (`findUnusedCode`) | Partial (`property.onlyWritten`, dead code extension) |
| **Level model** | One strictness switch, 1 to 8 | Ten levels that add checks one group at a time, easy to raise gradually |
| **Baseline** | XML, `findUnusedBaselineEntry` | NEON, `reportUnmatchedIgnoredErrors` (both drop entries once fixed) |
| **Symfony plugin** | `psalm/plugin-symfony` in use | Not needed here (the app is Yii) |
| **Editor** | Language server (locks files on Windows during `composer update`, as met earlier) | Editor extensions; no resident process needed |
| **Memory and speed** | Heavier on this codebase | Result cache makes a repeat run fast (7 s against 219 s cold here); Psalm's heavier first and later runs were 135 s with `--no-cache` |
| **Rector** | No tie | Rector already depends on it (`rector/rector` requires `phpstan/phpstan ^2.3.5`) |

## What running both costs

- **Two sets of rules to satisfy.** They disagree at the edges: a docblock that pleases one can fail the other
  (`@var` that restates a native type, `list<int>` against `array<int, int>`). Expect an occasional fix that has to be
  phrased for both.
- **No suppressions in either.** The standing rule is no Psalm suppressions; the same applies to `@phpstan-ignore`. A
  fix is a type, a guard or a refactor; a known backlog goes in the baseline, with the count shown by the baseline file.
- **More CI minutes**: one extra job per push. The first run in CI is the cold one (a few minutes here); the cache in the workflow brings later runs down.

## The plan

1. **Now:** level 1, 75 errors in `phpstan-baseline.neon`, workflow on every push, pull request and nightly. A new error
   fails the build; the old ones do not.
2. **Burn down the baseline**, one file or one kind at a time (the `DateTimeImmutable|string` properties first: one fix
   clears a group). Regenerate with `vendor/bin/phpstan analyse --generate-baseline` only after fixing, so the count goes down.
3. **Raise to level 2, then 3, then 5**, each in its own commit with its own baseline. At level 3 there are 454 errors,
   at 5 there are 1,045: mostly the same kinds, so they get cheaper as the first ones are fixed.
4. **Levels 6 to `max` only for new code** (a second config for a path such as `src/Invoice/Dwelling`), because 60% of
   `max` is generics and array value types. Do not baseline 7,000 lines; that hides everything.
5. **Add `Tests/Testo`** once `src` is at level 5.
6. **Decide again in about six months** whether Psalm is still worth its CI time. If its updates stay slow and PHPStan
   has caught up on unused code, keep Psalm only for taint analysis, or drop it. Do not decide that now: Psalm is the
   one that is clean at its strictest level today.

## Running them

```
vendor/bin/psalm --no-cache --no-progress          # about 2 minutes
vendor/bin/phpstan analyse --no-progress           # level and baseline from phpstan.neon (cold 219 s, then 7 s)
vendor/bin/phpstan analyse --level=5 --no-progress # try a higher level without changing the config
```

## Not checked

- The PHPStan workflow has not run on GitHub yet; only the command it runs was run locally.
- Timings are single local runs on one Windows machine.
- The 75 errors have not been sorted into real bugs and over-narrow annotations; that is step 2.

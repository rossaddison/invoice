# The Slider Widgets and the Psalm Fix, Sent to yiisoft/yii-dataview (December 2026)

Written for: whoever maintains the invoice lists, and anyone who wants to know what has gone upstream and what has not.

The two slider widgets behind [the slider paginator and the page size slider](SLIDER_PAGINATOR_AND_PAGE_SIZE_DECEMBER_2026.md)
were written for the contracts of `yiisoft/yii-dataview`, so they have been offered to that package. Two pull requests and
one issue were opened from the fork `rossaddison/yii-dataview` on 5 December 2026.

## What was sent

| Number | What | State when written |
|---|---|---|
| Issue 373 | Proposal: `SliderPagination` and `SliderPageSize`, with five questions for the maintainers (names, where the JavaScript goes, marker names, styling, what stays out). | Open, no reply yet |
| Pull request 374 | The two widgets, 57 PHPUnit tests, the `change` and `input` handlers in `assets/no-inline-js.js`, a `CHANGELOG` line and documentation in `pagination.md` and `csp.md`. | Open. Everything passes except the four Psalm jobs, which fail for the reason below |
| Pull request 372 | Psalm fix: attribute arrays typed `array<string, mixed>`. | Open, all checks pass |

The description of 374 says it can be closed if the maintainers would rather not take the widgets.

## Why there is a separate Psalm pull request

`yiisoft/yii-dataview` allows `yiisoft/html` `^3.13 || ^4.0`, and its CI installs the newest. Version 4.3.0 types the
attributes of `Html::tag()`, `a()`, `td()`, `tr()` and others as `array<string, mixed>`. The package declared plain `array`,
so Psalm reported 75 `MixedArgumentTypeCoercion` errors. The last green run on master, on 1 November, had resolved
`yiisoft/html` 4.2.0; from the next run, on 4.3.0, master fails too. That was shown on 374, which has no code in common
with those files.

- **The fix is docblocks only,** with no `@psalm-suppress`: `@var` and `@param array<string, mixed>` on the attribute
  properties and setters, and `@var` where such an array reaches an `Html` call.
- **It had to work on both versions.** `Html::addCssClass()` takes its argument by reference and 4.2.0 types it as plain
  `array`, so typing the property alone broke Psalm on 4.2.0 (16 errors). The 14 by-reference calls now work on a local copy
  that is annotated when it is written back. Psalm passes on 4.2.0 and 4.3.0, in the default mode and with
  `--php-version=8.1`.
- **Not tested:** `yiisoft/html` 3.x.
- **PHPStan:** `yiisoft/html` itself is checked with PHPStan at level `max`, not Psalm, which is why its own CI never showed
  these errors. `yii-dataview` runs Psalm.

## What the review bots did

Sourcery reviewed both pull requests and added a summary to each description, with no objections. CodeRabbit reports
`skipping` on both and has not commented, with no reason given. It was left alone.

## What has not changed in this application

The invoice application still runs its own copies of the widgets under `App\Widget\DataView\…`. Nothing here switches it to
the fork or to the package. That would be a `vcs` repository entry in `composer.json` for the branch `slider-widgets`, and
makes sense only once the maintainers have answered issue 373. If they take the widgets, the copies can be deleted and the
package's classes used; if they do not, the copies stay.

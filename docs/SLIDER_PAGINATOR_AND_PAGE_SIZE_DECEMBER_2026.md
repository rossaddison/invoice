# The Slider Paginator and the Page Size Slider (December 2026)

Written for: whoever maintains the invoice lists, and whoever picks this up for the `yiisoft/yii-dataview` pull request.

The invoice lists, `inv/index` (staff, table and card view) and `inv/guest`, now page with a **slider** instead of a row of
numbered links, and choose how many invoices to show with a second slider. Both are made to be moved with a finger.

## What the user sees

- **Page slider:** a previous link, a range input from page 1 to the last page, a read-out such as `2 / 18`, and a next
  link. Dragging only moves the number; the list changes when the thumb is let go. The previous and next links remain, so
  the pager works without sliding (and without a script, as plain links).
- **Page size slider:** a button showing the size in effect. Tapping it opens a panel (the browser's own `popover`, so it
  closes on a tap outside it or on Escape) holding a slider over the steps **1, 3, 5, 25, 50, 100, 250**. There is no "All":
  a long invoice list on a phone is what the paging is there to prevent. If the saved limit is not one of those steps
  (the default is 10) it is added as a step, so the thumb never shows a size that is not the one in effect.
- **Phone upright (portrait, under 768 px):** a vertical strip on the right edge, sliders vertical, page 1 at the top.
- **Phone sideways, tablet, desktop:** a horizontal bar at the bottom of the list.
- **Page size is remembered:** staff through `setting/listlimit` (the `default_list_limit` setting), guests through
  `userinv/guestlimit` on their own row. Both accept an optional `?redirect=` (same-site paths only) so the list is
  reloaded at the size just chosen.

## Slider thickness (Settings, Bootstrap5 tab)

`bootstrap5_slider_thickness` (20 to 48 px, step 2, default 32) sets the width of both sliders' track and thumb, because a
thumb that is too small to hit with a finger defeats the point. The setting is itself a slider, with the number shown beside
it. The layouts write it as the CSS custom property `--slider-thickness`, which `overrides.css` reads. An install that has
not saved the setting yet uses 32.

## Where the code is

| Part | File |
|------|------|
| Page slider widget | `src/Widget/DataView/Pagination/SliderPagination.php` |
| Page size slider widget | `src/Widget/DataView/PageSize/SliderPageSize.php` |
| What the two lists share (steps, set-up, layout, saved-size URLs) | `src/Invoice/Inv/Widget/InvsSliderPaging.php` |
| Behaviour in the browser | `src/typescript/slider-paginator.ts` (tests in `slider-paginator.test.ts`) |
| Wiring | `InvsListWidget`, `InvsCardsWidget`, `resources/views/invoice/inv/guest.php` |
| Look | the end of `src/Invoice/Asset/invoice/css/overrides.css` |

The two widgets are written against `yiisoft/yii-dataview`'s own contracts (`PaginationWidgetInterface`,
`PageSizeWidgetInterface`, `UseInlineJsInterface`) and for its PHP range (8.1 and above), so that they can be proposed to
that package. They keep nothing specific to this application. The application specifics (the sizes, the saved-limit URLs,
the CSS classes) are in `InvsSliderPaging`.

### No inline JavaScript

This application's content security policy is `script-src 'self'`, so the widgets are used with `useInlineJs(false)` and the
sliders carry `data-*` attributes (`data-yii-dataview-pagination-slider`, `data-yii-dataview-page-size-slider`) that
delegated listeners in `slider-paginator.ts` act on. The listeners are on `document`, so they keep working after htmx swaps
the list. The page slider swaps the list in place with htmx when it names a target (`data-hx-target`), as the pager's own
links do, and otherwise loads the page. The widgets' default is still inline handlers, as upstream expects; the two forms
must stay equivalent.

## Two bugs this work met

- **`inv?view=cards` failed with "Route `inv/pullPointMap` expects at least argument values for [_language]".** Every route
  is under `/{_language}`. The default `en` is set only on the router's `UrlGeneratorInterface`; the controllers use the
  concrete FastRoute `UrlGenerator`, which has no default, so every URL they build must pass `_language`. The pull point map
  and "current run" URLs did not. `PullPointMapDownload::forMap()` now takes the language, and `IndexCardsLanguageTest`
  builds the URL through the real generator and route group so a missing `_language` fails a test.
- **A page showed `Results per page {widget}` as text.** `yii-dataview` translates that template in its own category,
  `yii-dataview`, and the application's translator had no source for it, so it returned the message unchanged and never
  replaced the placeholder. `config/common/di/translator.php` now registers the category (`@dataviewMessages`), and the
  lists set the template to `{widget}` alone, since the button says what it is for.

A related lesson: the browser runs the **built** script bundle (`src/Invoice/Asset/rebuild/js/`), which the pre-commit hook
rebuilds. Until it is rebuilt (`npm run build:typescript:prod`) a change to `src/typescript/` does nothing on the page, which
looked at first like "the slider does not move the data" while the previous and next links worked.

## Tests

`Tests/Testo/Widget/DataView/` (40, both widgets), `Tests/Testo/Invoice/Inv/InvsSliderPagingTest.php` (12),
`IndexCardsLanguageTest.php` (2), three new tests in `SettingToggleListLimitTest.php` for the redirect, and 19 in
`slider-paginator.test.ts`. Psalm and PHPStan (level 3) are clean, without suppressions.

## Putting it on the live server (yii3i.online)

Nothing in this work changed `composer.json`, `composer.lock`, `package.json` or the database, so a deploy is:

1. `git pull`.
2. `composer install --no-dev --optimize-autoloader`. Use `install`, never `update`: `install` puts exactly the versions in
   `composer.lock` on the server, the ones the tests ran against.
3. Restart the web server so PHP drops its cached config and translator files (on the live server, Alpine's
   `rc-service apache2 restart`).
4. Hard-refresh the browser (Ctrl+F5) so it loads the new script bundle and stylesheet.
5. Open **Settings → Bootstrap5** and save once, so `bootstrap5_slider_thickness` is stored; until then 32 px is used.

Two things came up on the first live install:

- **"Could not fetch https://api.github.com/repos/.../zipball/..., please review your configured GitHub OAuth token."**
  This is GitHub's limit on anonymous API calls, hit by the server's IP, not a private-repository problem. Make a classic
  personal access token with **no scopes ticked** (it can then read public information only), give it to Composer at the
  prompt, and it is stored in `~/.composer/auth.json` (plain text, so give it a short expiry). Never use a `repo` token for
  this, and never paste a token into a chat or a commit. `composer diagnose` shows whether GitHub, packagist, `git` and
  `unzip` are reachable and when the token expires.
- **Composer itself was out of date** (2.8.8), and `composer diagnose` listed eight advisories against it, five high, fixed
  in 2.10.3. `composer self-update` moved it to 2.11.3 (`composer self-update --rollback` returns to the old one).

## Verified live

On 5 December 2026 the page slider, the page size slider, the card view and the thickness setting were all tried on
yii3i.online after the steps above, and all four worked. The sliders were then tried on a real phone, a Samsung Galaxy running
Android, in Google Chrome, in portrait and in landscape, and worked there too.

## Not done yet

- The phone was a Samsung Galaxy running Android, in Google Chrome, and only that one phone and browser were tried.
  The model and the versions are not recorded. CSS anchor positioning of the popover in Firefox in particular is
  unconfirmed.
- (Done) The `inv/index` summary line ended "Total Invoices: 87All". The "All" is the status filter's label, drawn as a blue box that touched the orange counts box; `gridSummary()` now puts both in a flex wrapper with a gap, for every list that uses it. Not yet looked at in a browser.
- (Done) The upstream proposal and pull requests are open; see
  [the upstream page](YII_DATAVIEW_UPSTREAM_PULL_REQUESTS_DECEMBER_2026.md). CodeRabbit skipped them.
- The new setting label is in the English messages only.

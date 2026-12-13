# HomeCare scheduler: run areas on the run calendar (December 2026)

The run calendar already existed as `HomeCareRunDay` (table `home_care_run_day`, one row per date, keyed on
`run_date`). This work extends it instead of adding a second table. It is the first step of a larger change; the
schedule screens and the Copy Invoice calendar are the next steps (see "Still to do").

## The model

| Level | Table | Meaning |
|-------|-------|---------|
| Run area | `category_primary` | The run. Has a meeting point postcode and a two-letter calendar code. |
| Sub-area | `category_secondary` | A part of a run area. Keeps its own `start_postcode` as the sub-area default. |
| Scheduled day | `home_care_run_day` | One row per date: the run area, the sub-area, the crew and notes. |

`run_date` stays the primary key, so there is one run per date.

## What this step changes

`category_primary` gains two optional columns:

* `postcode` (`string(10)`): the meeting point, where the workers get into the van. Stored in canonical form
  (`AB1 2CD`) by `UkPostcode::normalise()`; blank or not a postcode clears it.
* `abbreviated_name_code` (`string(2)`): two upper-case letters that will mark the area's run dates in the Copy
  Invoice calendar (for example `NE`). Anything that is not two letters clears it.

`home_care_run_day` gains one optional column:

* `category_primary_id` (`integer(11)`, nullable): the run area. `category_secondary_id` stays, because it is the
  sub-area inside the run area (and will be the second step of a dependent dropdown, like the family search).

The Category Primary form, view and index show the two new fields.

## Uniqueness of the code

Each area needs its own calendar code, otherwise two areas could not be told apart on the calendar. The rule is checked
by `CategoryPrimaryRepository::repoCodeInUse()`, called from the controller before it saves, so the user sees a message,
and is enforced by the unique index `category_primary_code_idx`, so two simultaneous saves cannot both succeed. Several
areas without a code are allowed.

The index relies on the fork `rossaddison/yii-cycle-1` merging indexes in two passes: primary keys early, every other
index after `RenderTables`. With the old single early pass an `#[Index]` in the same schema sync as its column failed
with "Undefined column". The live site needs the fork version with that change before its first sync.

## Running it on an existing database

The new columns are optional, so the sync only adds them and no existing row is touched.

1. Pull, `composer install`.
2. Sync the schema (set `BUILD_DATABASE=true`, delete `runtime/schema.php`, load a page, clear `BUILD_DATABASE` again).
3. Give the existing scheduled days their run area:

   ```
   php yii homecare/backfill-run-areas
   ```

   It sets `category_primary_id` from each day's sub-area (`category_secondary.category_primary_id`). It is
   idempotent: days that already have an area are skipped. A day whose sub-area no longer exists is left as it is and
   reported. (`App\Invoice\HomeCareSchedule\RunAreaBackfill` does the work; the command only prints the result.)
4. In Category Primary, give each run area its meeting point and its two-letter code.

Until step 3 has run, a day's `category_primary_id` is null; code that reads it must treat null as "not set yet".

## Still to do

* The schedule form: choose the run area, then the sub-area (dependent dropdown), and always save both.
* `RunCalendarService::schedule()` and the importer set `category_primary_id` on every save.
* The Copy Invoice calendar marks each scheduled date with the area's two-letter code (display only), from a small
  JSON endpoint, written into the page as text.
* The Copy Invoice calendar's container uses `border rounded p-2`; this theme's `.rounded` is `border-radius: 50%`, so
  it draws an ellipse. Use `rounded-3`, as `inv/calendar.php` already does.

## Tests

* `Tests/Testo/Invoice/CategoryPrimary/CategoryPrimaryServiceTest.php`: postcode and code normalising and clearing.
* `Tests/Testo/Invoice/HomeCareSchedule/RunAreaBackfillTest.php`: the back-fill, the orphan case, idempotence.

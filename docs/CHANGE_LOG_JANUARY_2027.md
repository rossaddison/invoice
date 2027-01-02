# Change log: who changed what (January 2027)

Several administrators now edit the same system, so every record inserted,
updated or deleted during a signed-in web request is written to one table,
`change_log`, and shown on **Access → Change log** (`/invoice/changelog`, gated by
the `admin` role only).

## How it is attached

No controller and no entity was edited. `config/common/di/cycle.php` wraps the
compiled ORM schema with `ChangeLogSchema::withListeners()`, which adds one
shared listener (`ChangeLogListener`) to each logged table (see below).
Because it is applied after `runtime/schema.php` is read,
the schema cache needs no rebuild for it.

1. The Cycle command generator fires `OnCreate` / `OnUpdate` / `OnDelete`.
2. The listener works out the changed fields (old and new) and puts them in
   `ChangeLogBuffer`. The buffer is switched on only by a web request
   (`config/web/events.php`), so console commands log nothing and
   use no memory.
3. After the response has been sent (`AfterEmit`), `ChangeLogWriter` writes the
   buffered rows with a plain insert. It skips any change whose transaction did
   not complete, takes the signed-in user and route from `ChangeLogActor`, and
   catches every failure: a broken log can never break a page.

A create has no id until the insert has run, which is why nothing is written
while the listener fires.

## What is stored

`change_log`: `changed_at`, `user_id` (null for a guest or system action),
`action` (`create` / `update` / `delete`), `entity_role` (the table, e.g.
`dwelling`), `entity_id`, `route` (e.g. `dwelling/edit`), and `changes`, a JSON
map `{field: {old, new}}` of only the fields that moved.

Secrets are never stored: a field whose name looks like a password, token, key,
hash or secret is recorded as `********`, and a `setting` row's value is masked
when its key looks secret (`ChangeLogMasker`).

## Switching it off

Put `CHANGE_LOG=0` (or `false`, `off`, `no`) in the site's `.env`. The next
request builds the ORM schema without the listener, so nothing is buffered or
written and there is no per-change cost. No deploy or cache clear is needed
(Apache with `mod_php` reads `.env` on each request; with PHP-FPM or a worker,
restart it). Remove the line, or leave it empty, to switch it back on. The
existing rows and the viewer page stay as they are.

## Filters in the headers

The index has a filter row under the column headers, like `inv/index`. Pick a
value or type one and press Enter; the filters combine and are kept when you
change page. The red button clears them.

| Column | Filter |
|--------|--------|
| When | a day (`2027-01-31`) or a month (`2027-01`) |
| Who | a menu of the people who have made a logged change |
| Action | create, update or delete |
| Table | a menu of the tables that have a logged change |
| Record | the record's id |
| Route | part of the route name, e.g. `edit` |
| Changes | text inside the changes, e.g. a street name |
| Revert | yes (already reverted) or no |

Each filter is a query parameter (`filterWhen`, `filterUser`, `filterAction`,
`filterTable`, `filterRecord`, `filterRoute`, `filterChanges`,
`filterReverted`), read by `ChangeLogFilter` and applied by
`ChangeLogRepository::repoListQuery()`, so a filtered list can be bookmarked.
The menus come from `ChangeLogFacets`, which lists what is in the log.

## Which tables

Only the run and the invoices, to keep the load on the app low: `categoryPrimary`,
`categorySecondary`, `family`, `dwelling` and `inv` (`ChangeLogMasker::LOGGED_ROLES`).
Every other table gets no listener at all, so it costs nothing. Add a role to
that list to log another table.

## Reverting a change

An administrator can put a logged **update** back. Each update row in the viewer
has a **Revert** button that opens a confirmation page (`changelog/revert/{id}`)
listing, for each field, what the record holds now and what it will go back to.
The **Put the old values back** button posts the reversal. The route needs
`edit.inv` (admin only) and the controller checks the admin role again.

`ChangeReverter` does the work inside one transaction:

1. It checks that the row is an update that has not been reverted, that no value
   was masked (`********` cannot be restored), that the record still exists and
   that every changed field still holds the value the change gave it. If a later
   edit has changed any of them the reversal is refused, so it never overwrites
   newer work. Numbers, booleans and a date against a date-time at midnight are
   compared by value, not by text.
2. It writes the `old` values back with plain queries (not the ORM, so the
   listener does not run).
3. It logs the reversal as an update of its own, by the administrator who
   confirmed it, with the values swapped. That row can itself be reverted, which
   puts the change back.
4. It stamps the original row with `reverted_at` and `reverted_by_user_id`
   instead of deleting it, so the trail stays complete.

Creates and deletes are not reversible: only an update row shows the button.
A refused reversal says why (already reverted, secret hidden in the log, record
gone, changed since, or unreadable row).


## Rolled-back changes

Every logged change carries a watcher command that Cycle's runner completes
only when the whole ORM transaction commits (`ChangeOutcomeCommand`). A create,
update or delete the database rejects, for example a delete blocked by a
foreign key that the controller catches, or a run that fails on a later
command, is therefore never written.

The webshop checkout saves an invoice inside an outer database transaction
(`InvService::withTransaction`), which can roll back after the ORM has
committed. A buffered create is checked against the database before it is
written and dropped if the row is not there. An update or delete committed by
the ORM and then undone by such an outer rollback cannot be checked this way,
so it can still be logged.

## Not logged

- Changes made by console commands and cron jobs. A run import started from the
  browser is a web request, so its saves are logged.
- Anything written with raw SQL rather than the ORM.

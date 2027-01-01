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

## Which tables

Only the run and the invoices, to keep the load on the app low: `categoryPrimary`,
`categorySecondary`, `family`, `dwelling` and `inv` (`ChangeLogMasker::LOGGED_ROLES`).
Every other table gets no listener at all, so it costs nothing. Add a role to
that list to log another table.

## Room left for reversal (not built)

`reverted_at` and `reverted_by_user_id` exist on every row, so an undone change
is stamped rather than deleted and the trail stays complete. A reversal will:

1. load the row, check `entity_role` / `entity_id` still exist and that the
   current values still equal the row's `new` values (otherwise a later edit
   would be overwritten),
2. write the `old` values back through the ORM (which logs the reversal as its
   own row),
3. stamp the original row.

Masked values (`********`) cannot be restored, so a reversal of such a field is
refused. Reversal is a single administrator action with a confirmation.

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

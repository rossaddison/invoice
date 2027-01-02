# Setting up the change log

The change log records who inserted, updated or deleted a run or an invoice, and
shows it to administrators on **Access → Change log**. How it works is in
[CHANGE_LOG_JANUARY_2027.md](CHANGE_LOG_JANUARY_2027.md). This page is only the
setup, for each install (every site has its own database).

## 1. Get the code

```
git pull
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
php yii cache/clear
```

Use `composer install`, never `composer update`, on a server.

## 2. Create the `change_log` table

The table is a Cycle entity, so the schema sync creates it. Until it exists the
log writes nothing: a failed write is reported with `error_log` and never
breaks a page.

The quick way, from the project root, run as the user the web server runs as:

```
php bin/sync-schema.php
```

It switches the build on for that one run only, rebuilds the schema and the
tables, and writes the schema back. `.env` is never edited, so there is nothing to
reset, and the old `runtime/schema.php` stays until the new one is ready. That
protects only the file: the table sync changes the database before the file is
written and is not rolled back. So the script first writes a gzipped dump of the
database to `backups/` (the same service and file names as the
`setting/backup-database` command) and stops without syncing if that fails;
`--no-backup` skips it. Run it when the site is quiet. It prints the database it synced: check
it is the one the site uses, because the command line can inherit different
database settings from the web server. Restart Apache (or PHP-FPM) afterwards
(section 3). The manual steps below do the same thing.

1. Set `BUILD_DATABASE=true` in `.env`.
2. Delete `runtime/schema.php`.
3. Load any page of the site once, so the schema is rebuilt and the table made.
4. Set `BUILD_DATABASE=` (empty) in `.env` again.

While `BUILD_DATABASE` is set, a signed-in user sees a yellow strip at the top of
every page saying the schema is rebuilt on every page, with the seconds that page
took. Following a link or submitting a form also covers the page with "Building
the database schema. Please wait" until the next page arrives, because that next
page is the one that pays for the rebuild. Guests see nothing. When the strip is
gone, `BUILD_DATABASE` is empty again.

Check that the table is there, for example `SHOW TABLES LIKE 'change_log';`.
The syncing is also described in [CYCLE_ORM_INDEXING.md](CYCLE_ORM_INDEXING.md).

If the table was made by the first version of the change log (it stored `changes`
as `TEXT`), repeat the four steps once more: the sync widens the column to
`LONGTEXT`. Check it with `SHOW COLUMNS FROM change_log LIKE 'changes';`, which
must say `longtext`. A `TEXT` column holds 65,535 bytes, and a larger edit (a
long invoice note or terms) would lose its log row. A site that creates the table
now gets `LONGTEXT` at once.

## 3. Restart the web server

On the Alpine servers: `rc-service apache2 restart`. Do it after the schema sync
so no worker keeps the old schema.

## 4. Check it works

1. Sign in as an administrator and edit a dwelling, a family or an invoice.
2. Open **Access → Change log** (`/invoice/changelog`). The change should be the
   first row, with your user, the route and the old and new values.

Only users with the `admin` role can open the page; an observer or guest gets
the not-found page.

## Which tables are logged

`categoryPrimary`, `categorySecondary`, `family`, `dwelling` and `inv`, to keep
the load low. Console commands and cron jobs are not logged; a browser
import is. Fields
that look like a password, token, key, hash or secret are stored as `********`.

## Switching it off, and on

Put `CHANGE_LOG=0` (or `false`, `off`, `no`) in `.env`. The next request builds
the schema without the listener, so nothing is buffered or written. Remove the
line, or leave it empty, to switch it back on. Under Apache `mod_php` no restart
is needed; with PHP-FPM, restart PHP-FPM. Existing rows and the page stay.

## If nothing appears

- Is `CHANGE_LOG` set to an off word in `.env`?
- Does the `change_log` table exist (step 2)?
- Is the web server's error log showing `change log not written`?
- Did you edit one of the five logged tables, through the web and signed in?

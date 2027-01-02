# A daily database backup with cron

The app already has a console command that writes a gzipped dump of the whole
database and keeps the newest copies:

```
php yii setting/backup-database --keep=14
```

It writes `backups/invoice_backup_<date>_<time>.sql.gz` in the project folder
(`backups/` is outside `public/`, so the web server does not serve it, and git
ignores it). `--keep=14` deletes all but the 14 newest, so with one run a day
that is two weeks of history. This page only runs it every day. Nothing new is
installed.

Each install has its own database, so do this on each one. Try it on one site
first. The paths below use `/var/www/invoice`; use the project folder of the site
you are on.

## 1. Run it once by hand

As the user Apache runs as (on Alpine this is `apache`), so the files get the
right owner:

```
cd /var/www/invoice
mkdir -p backups && chown apache:apache backups && chmod 750 backups
su -s /bin/sh apache -c "php yii setting/backup-database --keep=14"
```

It must end with `Database backup complete.` and leave a new file in `backups/`.
Check the file with `gzip -t backups/<file>`. If `php` is not found, find the
command line PHP with `ls /usr/bin | grep php` (it may be `php85`); use that name
in every command below.

## 2. Make sure cron is running

Alpine uses busybox `crond`:

```
rc-service crond status || rc-service crond start
rc-update add crond default
```

## 3. Add the daily entry

```
crontab -u apache -e
```

and add one line (02:15 every day, server time; `umask 077` makes each new
dump readable by its owner only):

```
15 2 * * * umask 077; cd /var/www/invoice && php yii setting/backup-database --keep=14 >> runtime/logs/backup-cron.log 2>&1
```

Tomorrow morning check that a new file is in `backups/` and that
`runtime/logs/backup-cron.log` ends with `Database backup complete.`

## Things to know

- **The backup sits on the same server.** It protects against a bad edit or a
  bad sync, not against losing the server. Copy `backups/` somewhere else now and
  then (for example to your own machine) until that is automated.
- **It holds real customer data.** Keep `backups/` at mode 750, never copy it into
  the repository, and delete copies you no longer need. The deployment steps in
  [WSL_TO_ALPINE_DEPLOYMENT.md](WSL_TO_ALPINE_DEPLOYMENT.md) run
  `chmod -R 755 /var/www/invoice/`, which also opens `backups/` and every dump in
  it to other users on the server. After that step, run
  `chmod 750 backups && chmod 640 backups/*`.
- **A dump is not a consistent snapshot.** The tables are read one after another,
  with no lock. A write that lands while the dump runs can leave a dump with, for
  example, child rows whose parent is missing, and `gzip -t` cannot tell. That is
  why it runs at 02:15; do not run it during busy hours or while an import is
  running.
- **A failed dump can go unnoticed, and pruning keeps going.** A full disk or an
  error part way can leave a partial `.sql.gz` in `backups/`, and a later run
  counts it among the newest 14 and may delete a good backup in its place. Look at
  `runtime/logs/backup-cron.log` from time to time for `Backup failed` or other
  errors, delete any partial (suspiciously small) file, keep free disk space, and
  keep copies elsewhere.
- **Restoring** is a normal SQL import of the `.sql.gz` (for example
  `gunzip -c file.sql.gz | mariadb <database>`). Try a restore into a scratch
  database once, so you know it works before you need it.
- The data reset action writes `invoice_pre_reset_*.sql.gz` files in the same
  folder. `--keep` does not prune those, so delete them by hand when they are no
  longer needed.
- The dump is built through the app's own database layer (no `mysqldump`), so it
  works without shell access to the database tools. A very large database makes it
  slower, not different.

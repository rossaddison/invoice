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

and add one line (02:15 every day, server time):

```
15 2 * * * cd /var/www/invoice && php yii setting/backup-database --keep=14 >> runtime/logs/backup-cron.log 2>&1
```

Tomorrow morning check that a new file is in `backups/` and that
`runtime/logs/backup-cron.log` ends with `Database backup complete.`

## Things to know

- **The backup sits on the same server.** It protects against a bad edit or a
  bad sync, not against losing the server. Copy `backups/` somewhere else now and
  then (for example to your own machine) until that is automated.
- **It holds real customer data.** Keep `backups/` at mode 750, never copy it into
  the repository, and delete copies you no longer need.
- **Restoring** is a normal SQL import of the `.sql.gz` (for example
  `gunzip -c file.sql.gz | mariadb <database>`). Try a restore into a scratch
  database once, so you know it works before you need it.
- `php bin/sync-schema.php` writes its own dump first, with the same file names,
  so the `--keep` pruning above also counts those.
- The dump is built through the app's own database layer (no `mysqldump`), so it
  works without shell access to the database tools. A very large database makes it
  slower, not different.

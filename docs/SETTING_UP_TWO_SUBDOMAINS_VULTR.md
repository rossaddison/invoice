# Setting up 2 sub-domains on vultr.com: useful commands

Written for people who run **two (or more) independent copies** of this
application on one small Vultr server, each on its own sub-domain, each with
its own database. It assumes **Alpine Linux, Apache with `mod_php`,
MariaDB** and a root shell. This is a working list that grows as sites are
added: every command here was needed on a real server.

Names used below, replace them with your own:

| Placeholder | Meaning |
|-------------|---------|
| `a.example.com`, `b.example.com` | the two sub-domains |
| `SERVER_IP` | the public IPv4 address of the server |
| `/var/www/a`, `/var/www/b` | one clone of the repository for each site |
| `a_db`, `a_user` (and `b_db`, `b_user`) | one database and one database user for each site |

Never paste passwords, keys or `.env` contents into chat, issues or pull
requests. Where a command needs a password, type it at the prompt.

## 1. Plan: three things must be different for each site

1. **Its own clone** of the repository (own `vendor`, `node_modules`,
   `runtime`, `.env`).
2. **Its own database and database user.** A user that can reach only its own
   database means a mistake in one site cannot touch another.
3. **Its own `COOKIE_SECRET_KEY`** in `.env`. Two sites sharing one key can
   read each other's signed cookies. Create one per site:

   ```bash
   php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
   ```

   Check the key is 64 characters without showing it:

   ```bash
   grep '^COOKIE_SECRET_KEY=' .env | cut -d= -f2 | tr -d '\n' | wc -c
   ```

A database for VAT-registered documents and one for non-VAT documents must
also be separate: a database never switches VAT mode.

## 2. DNS

The A records must be made **where the domain's name servers are**, not
necessarily at Vultr. Ask who answers for the domain:

```bash
nslookup -type=NS example.com
```

If the name servers belong to the registrar, add the A records there:
`a` and `b`, each pointing at `SERVER_IP`. Then check, from any machine:

```bash
nslookup a.example.com
nslookup b.example.com
```

`NXDOMAIN` means the record is not there yet, or was added at the wrong
provider. Changes can take a few minutes.

## 3. Packages

```bash
apk update
apk upgrade
apk list --installed | grep -E 'php|apache2|mariadb'
```

Only one PHP module may be loaded by Apache. Every `conf.d/*.conf` file is
read, so several `phpXX-module.conf` files load the **oldest** PHP (the first
alphabetically).

First see which module files exist, and decide which **one** PHP version you
keep (this project needs PHP 8.4 or newer):

```bash
ls /etc/apache2/conf.d/php*-module.conf
```

Then disable **only the others**. This example keeps PHP 8.5 and disables
the 8.3 and 8.4 files; change `KEEP` to the version you chose, and never
disable the file of the version you keep:

```bash
KEEP=php85
for f in /etc/apache2/conf.d/php*-module.conf; do
  case "$f" in *"/$KEEP-module.conf") continue ;; esac
  mv "$f" "$f.disabled"
done
ls /etc/apache2/conf.d/php*-module.conf     # exactly one file is listed
httpd -t && rc-service apache2 restart
```

See [RESTART_YOUR_SITE_ALPINE_APACHE.md](RESTART_YOUR_SITE_ALPINE_APACHE.md)
for how to confirm which PHP the web server really uses.

## 4. Database and user, one pair per site

Log in as the database administrator (type its password at the prompt):

```bash
mariadb -u root -p
```

Then, for each site, with your own names and a long password you choose:

```sql
CREATE DATABASE a_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'a_user'@'localhost' IDENTIFIED BY 'CHOOSE-A-LONG-PASSWORD';
GRANT ALL PRIVILEGES ON a_db.* TO 'a_user'@'localhost';
FLUSH PRIVILEGES;
```

Notes from experience:

* `ALTER USER` fails with **ERROR 1396** when the user does not exist. Use
  `CREATE USER` first.
* The quotes in `'a_user'@'localhost'` are part of the syntax: the user and
  the host are two quoted names joined by `@`.
* If the prompt changes to `->` the statement is not finished (a missing
  `;`). Type `\c` to cancel it. Leave with `exit`.
* Useful checks:

  ```sql
  SHOW DATABASES;
  SELECT user, host FROM mysql.user;
  SHOW GRANTS FOR 'a_user'@'localhost';
  ```

Test that the site's own user works, reading the password from the site's
`.env` so it is never typed or shown on screen:

```bash
cd /var/www/a
php -r '
$e = parse_ini_file(".env");
$p = new PDO("mysql:host=localhost;dbname=".$e["DB_NAME"], $e["DB_USERNAME"], $e["DB_PASSWORD"]);
echo $p->query("SELECT 1")->fetchColumn(), PHP_EOL;'
```

It prints `1` when the name, user and password agree.

## 5. Get the code and install it

```bash
cd /var/www
git clone https://github.com/rossaddison/invoice a
cd a
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
npm ci --omit=dev --ignore-scripts
```

* Without `vendor` or `node_modules` the site answers **500**, and the log
  names a missing folder such as `node_modules/bootstrap/dist/css`.
* **Do not skip `npm ci`.** It is the step most often forgotten, and it gives
  the error page `InvalidConfigException: Asset files not found:
  "/var/www/a/public/assets/<hash>/bootstrap.min.css"` on every page, before
  you can even log in. The application copies Bootstrap from `node_modules`
  into `public/assets` on the first request, so without `node_modules` there
  is nothing to copy. Run `npm ci --omit=dev --ignore-scripts` in the site's
  folder, delete the empty `public/assets/<hash>` folder it names, and reload.
  Repeat for every site: each clone has its own `node_modules`.
* `--ignore-scripts` stops the `prepare` script, which only sets up
  developer git hooks.
* If git says the repository has "dubious ownership", the clone is owned by
  another user. Fix the owner, do not turn the check off.

Create the writable folders and give them to the web server user:

```bash
mkdir -p runtime public/assets
chown -R apache:apache runtime public/assets resources/rbac
chmod -R 775 runtime public/assets
```

## 6. The `.env` file

Copy the example and edit it: its own `DB_NAME`, `DB_USERNAME`,
`DB_PASSWORD`, `COOKIE_SECRET_KEY`, and the mail settings.

```bash
cp .env.example .env
chown root:apache .env
chmod 640 .env
ls -l .env
```

`.env` must not be world-readable. Check what each site uses, **names only**:

```bash
grep -H -E '^(DB_NAME|DB_USERNAME)=' /var/www/*/.env
```

Leave `BUILD_DATABASE` empty. The first request then creates the tables and
writes `runtime/schema.php`. Setting it to `true` rebuilds the schema on
every request.

An empty `DB_NAME` falls back to the default database name of the main
install, and an empty `DB_USERNAME` to `root`. Always set all three.

## 7. Apache: one virtual host for each site

Put the sites in their own file, named so it sorts **after** the existing
default host file, for example `/etc/apache2/conf.d/zz-sites.conf`, so the
first (default) site keeps answering unknown host names.

Stage 1, plain HTTP only, so the certificate can be issued:

```apache
<VirtualHost *:80>
    ServerName a.example.com
    DocumentRoot /var/www/a/public
    <Directory /var/www/a/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

(one block per site). Always test before restarting:

```bash
httpd -t && httpd -S
rc-service apache2 restart
```

`httpd -S` lists every virtual host and which one is the default. Each site
must appear once on port 80 (and later 443).

Block files that must never be served, in the HTTPS block of each site:

```apache
<FilesMatch "^\.(env|git)|composer\.(json|lock)$">
    Require all denied
</FilesMatch>
```

and check from outside:

```bash
curl -sI https://a.example.com/.env | head -n 1          # 403 or 404
curl -sI https://a.example.com/composer.json | head -n 1 # 403 or 404
```

## 8. HTTPS with certbot

```bash
certbot certonly --webroot -w /var/www/a/public -d a.example.com
certbot certonly --webroot -w /var/www/b/public -d b.example.com
certbot certificates
```

Then add a stage 2 block on port 443 to each site with
`SSLCertificateFile` and `SSLCertificateKeyFile` pointing at
`/etc/letsencrypt/live/<name>/fullchain.pem` and `privkey.pem`, and make
the port 80 block redirect (`Redirect permanent / https://a.example.com/`)
except for `/.well-known/acme-challenge/`.

```bash
httpd -t && rc-service apache2 restart
curl -sI http://a.example.com  | head -n 1    # 301
curl -sI https://a.example.com | head -n 1    # 200
```

Certificates last 90 days. Check that renewal is scheduled and that Apache is
reloaded afterwards:

```bash
crontab -l
ls /etc/periodic/*
ls /etc/letsencrypt/renewal/
certbot renew --dry-run
```

Start with a short HSTS (`max-age=300`) and raise it once everything works.

## 9. First start of each site

Load the site once in the browser so the tables are created, then count them:

```bash
mariadb -u a_user -p a_db -e 'SHOW TABLES;' | wc -l
```

Create the first administrator from the console (the sign-up page refuses
to work until its bot check, Cloudflare Turnstile, has keys, so this is the
reliable way on a new site):

The command takes the password as an argument, so read it into a variable
without echoing it. It then never appears on screen or in the shell history:

```bash
cd /var/www/a
read -rs ADMIN_PW; echo
php yii user/create LOGIN "$ADMIN_PW" you@example.com 1
unset ADMIN_PW
chown -R apache:apache runtime resources/rbac
```

A password given as an argument is visible to other users of the server in
the process list while the command runs, so do this on a server only you
log in to, and change the password in the application afterwards.

The last argument `1` makes the user an administrator. Run it as root, then
hand the folders back to Apache, or the site cannot write its cache.

Then, in Settings:

* Choose VAT or non-VAT **before** the first document (see section 1).
* Currency Symbol: type the pound sign if it shows garbled text (an old
  installer bug, fixed in later versions).
* Mail settings and Turnstile keys, or stop public sign-up.
* **Home-services business:** Settings > Front Page > *Set up as a
  home-services business*. A Product needs a tax rate and a unit, so on an
  older version add one Unit and one Tax Rate first, then press the button
  again. Newer versions add them for you: ticking VAT registration adds the
  Zero and Standard rates, and the button adds a `visit` unit.

## 10. Everyday commands

```bash
rc-service apache2 status
rc-service apache2 restart
rc-service mariadb status
tail -n 50 /var/www/a/runtime/logs/app.log
tail -n 50 /var/log/apache2/error.log
df -h /                 # disk space
free -m                 # memory and swap
```

Memory on a small plan is the limit: keep an eye on `free -m` after adding a
second and third site.

## 11. Updating a site

```bash
cd /var/www/a
git pull
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
npm ci --omit=dev --ignore-scripts
chown -R apache:apache runtime resources/rbac
rc-service apache2 restart
```

## 12. Back up before you change things

```bash
mkdir -p /root/backups
mariadb-dump -u root -p a_db > /root/backups/a_db.sql
tar czf /root/backups/a-files.tar.gz -C /var/www a
```

A backup that only lives on the server is lost with the server: copy
`/root/backups/` to your own computer, for example with `scp`.

## Troubleshooting quick list

| What you see | Likely cause |
|--------------|--------------|
| Site shows the wrong (older) PHP | several `phpXX-module.conf` loaded: section 3 |
| 500, log names a missing folder | `composer install` / `npm ci` not run: section 5 |
| `Asset files not found ... bootstrap.min.css` | `npm ci --omit=dev --ignore-scripts` not run in that site: section 5 |
| `NXDOMAIN` | A record missing, or made at the wrong DNS provider: section 2 |
| Browser warns about the certificate | host not covered by the certificate: section 8 |
| `ERROR 1396` in MariaDB | `ALTER USER` on a user that does not exist: section 4 |
| Sign-up says the email was not sent | Turnstile has no keys: section 9 |
| Garbled pound sign in Settings | old installer default: section 9 |

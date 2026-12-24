# Restarting your site (Alpine Linux and Apache)

Written for people who host this application on **Alpine Linux with Apache
and `mod_php`**, for example in a container or on a small virtual server.
Alpine uses `apk`, not `apt`, and `sudo` is often not installed (you are
already root).

Use the steps in order: stop at the first one that fixes it.

## 1. Is Apache running?

```bash
rc-service apache2 status
ps | grep '[h]ttpd'
```

Alpine uses BusyBox tools: `ps` takes no `aux`, and inside some containers
it shows nothing even when Apache is running. If you are unsure, ask the
server itself: `wget -qO- http://localhost/ | head -n 5`.

* Apache answers or is listed: it is running. Go to step 3 if the site is
  still wrong.
* No answer: Apache is stopped. Go to step 2.

## 2. Check the configuration, then start or restart

Always test the configuration first. A restart with a broken configuration
leaves the site down.

```bash
httpd -t
```

It must print `Syntax OK`. If it does not, fix the file and line it names
before going on.

Then start or restart Apache, using whichever your machine has:

```bash
rc-service apache2 restart     # Alpine with OpenRC
httpd -k restart               # container with no init system (running)
httpd                          # container, Apache not running at all
```

If neither works in a container, restart the container itself.

`httpd -k graceful` lets requests in progress finish, but it does **not**
reliably load a different PHP module. After changing the loaded PHP module,
upgrading the PHP packages or editing `php.ini`, always do a full restart
with one of the commands above.

## 3. Which PHP does the web server use?

The command line and the web server can use **different** PHP versions. `php
-v` tells you about the command line only. To see what the web server uses:

1. Create a one-line file in the web root (the `public/` folder):

   ```bash
   echo '<?php echo PHP_VERSION;' > public/phpv.php
   ```

2. Open `https://your-site/phpv.php` in a browser.
3. **Delete the file straight away**: `rm public/phpv.php`.

The administrator pages *PHP Status* (`/php-status`) and `php yii php/check`
(command line) report the same facts and are described in
[PHP_UPDATE_GUIDE.md](PHP_UPDATE_GUIDE.md).

### The browser shows an older PHP than the command line

Apache loads the PHP module from `/etc/apache2/conf.d/`. **Every file there
ending in `.conf` is loaded.** If `php83-module.conf`, `php84-module.conf` and
`php85-module.conf` all exist, each tries `LoadModule php_module ...`. Apache
keeps the first and skips the rest, and the first is the lowest number, so the
**oldest PHP wins**.

Leave only one PHP module file active:

```bash
(
  cd /etc/apache2/conf.d || exit 1
  ls | grep -i php
  for f in php83-module.conf php84-module.conf; do
    [ -f "$f" ] && mv "$f" "$f.disabled"
  done
)
httpd -t
rc-service apache2 restart       # or: httpd -k restart
```

The brackets run the `cd` in a subshell, so you stay in your application
folder for the later commands. Each old file is tested on its own, so one
that is already disabled does not stop the others being disabled. Replace
the names in the `for` line with the old versions you actually have.

Only the file for the PHP you want (for example `php85-module.conf`) should
end in `.conf`. Files ending in `.disabled` or `.bak` are not loaded.

## 4. The page says "Your Composer dependencies require a PHP version"

The PHP serving that request is older than `composer.json` allows. It is the
situation in step 3: fix which PHP module Apache loads. Do not edit or delete
`vendor/composer/platform_check.php`; it is protecting you.

## 5. `composer install` or `composer update` refuses to run

`roave/security-advisories` blocks PHP releases that have a published
security advisory. The message names the PHP versions that conflict. Upgrade
PHP to the release it allows; do not remove the package or use
`--ignore-platform-reqs`.

```bash
apk update
apk upgrade php85 $(apk info | grep '^php85-')
php -v
```

(Use `php84`, `php86`, ... for your branch.) Check that every PHP extension
you need has a package for the new version before switching. On a server,
deploy with `composer install --no-dev` from the committed `composer.lock`;
do not run `composer update` there.

## 6. After a PHP change

* **Fully restart Apache** (step 2). `php -v` only shows the command-line
  PHP; a running Apache keeps the old module until it is restarted. Then
  check the web-served version as in step 3.
* Compare the old and new `php.ini` and the files in
  `/etc/php85/conf.d/` (memory limit, upload size, timezone, sessions, opcache,
  apcu). Settings do not carry over by themselves.
* Run `php yii php/check` and fix anything it reports, such as a missing
  extension.
* Log in and open a few pages. Look at the Apache error log if a page is
  blank (`/var/log/apache2/error.log` on a default Alpine install).

## Quick reference

| I want to | Command |
|-----------|---------|
| Test the configuration | `httpd -t` |
| Restart Apache (OpenRC) | `rc-service apache2 restart` |
| Full restart in a container | `httpd -k restart` |
| Is Apache running? | `rc-service apache2 status` |
| Which PHP modules does Apache load? | `httpd -M \| grep -i php` |
| Command-line PHP version | `php -v` |
| Installed PHP packages | `apk list --installed \| grep -i '^php'` |

See also [PHP_UPDATE_GUIDE.md](PHP_UPDATE_GUIDE.md) and
[WHY_APACHE.md](WHY_APACHE.md).

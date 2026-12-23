# Updating PHP

PHP branches stop receiving fixes on a schedule, so the application tells
you where your PHP stands and how to move.

## Where to look

| Where | What it shows |
|-------|---------------|
| `/php-status` (button on the home page, menu entry *PHP Status*) | Installed version, newest release of your branch, newest PHP branch, the dates bug fixes and security fixes end, and every PHP extension the application needs. Switch it off under Settings > Front Page > *PHP Status*. |
| A red strip above every page except the public shop (administrators only) | Appears when PHP is end of life, too old for the application, a newer release of your branch exists, or a needed extension is not loaded. |
| `php yii php/check` | The same facts in a terminal, with next steps. `--refresh` asks php.net now. Exits non-zero when PHP is end of life or too old, or an extension is missing, so a cron job can warn. |
| Settings > System Updates | Patch release check and copy-and-paste update commands for WAMP, `yii serve`, Alpine and Linux (see `SYSTEM_UPDATES_PHP_VERSION_CHECK.md`). |

The status page and the strip read what php.net last said and never wait on
it. An administrator opening the status page, or `php yii php/check`, asks
php.net when the answer is a day old.

## What the verdicts mean

| Verdict | Meaning | What to do |
|---------|---------|------------|
| Up to date | Supported, newest release of its branch. | Nothing. |
| A newer release is available | Same branch, newer patch. | Update to it soon: patches carry fixes, often security fixes. |
| Security fixes only | Bug fixes ended; security fixes continue. | Plan the move to a newer branch. |
| End of life | No fixes of any kind. | Update now. |
| Too old for this application | Below the minimum in `composer.json` (`require.php`). | Update before using the application. |
| Could not be checked | php.net not asked or not reachable. | Only the minimum version is checked. Run `php yii php/check --refresh`. |

## Steps (any platform)

1. **Back up.** Settings > System Updates or the database backup command,
   and your `php.ini`.
2. **Install the new PHP** for your platform (the System Updates tab has
   the commands; for Alpine production see
   `PHP85_ALPINE_PRODUCTION_UPGRADE_OCTOBER_2026.md`).
3. **Carry over `php.ini` and the extensions.** This is the step that most
   often goes wrong. Extensions are built for one PHP *minor* version, and
   on Windows also for one thread-safety and compiler build:
   * Windows, WAMP (Apache): **TS** (thread safe) builds. `php yii serve`
     with the CLI `php.exe`: usually **NTS**. Check with `php -i | findstr
     "Thread Compiler"`.
   * The file name carries all of it:
     `php_pcov-1.0.12-8.5-ts-vs17-x64.zip` is pcov 1.0.12 for PHP 8.5, TS,
     Visual C++ 2022, 64 bit. PHP 8.6 builds use `vs18`.
   * Copy each DLL you use (`xdebug`, `pcov`, `apcu`, `uopz`) into the new
     PHP's `ext` folder and list it in the new `php.ini`. Xdebug is a
     `zend_extension`.
   * Download extension builds from
     <https://downloads.php.net/~windows/pecl/releases/>.
4. **Update the dependencies.** `composer install` (or `composer update`
   when `composer.json` has moved) so `vendor/` suits the new PHP.
5. **Check.** `php yii php/check --refresh` should say *up to date* and list
   no missing extension. The status page shows the same.
6. **Test.** `vendor/bin/psalm`, `vendor/bin/phpstan analyse`,
   `vendor/bin/phpunit`, `vendor/bin/testo --suite=Unit`.
7. **Restart** the web server or PHP-FPM, and open the home page.

## Ubuntu with Apache

Below, `X.Y` is the PHP branch you are moving **to** (for example `8.5`) and
`W.Z` the one you are moving **from**. Find yours with `php -v`.

Ubuntu's own repositories carry one PHP branch per Ubuntu release, and an
older release may carry a branch below the minimum in `composer.json`. Check
what yours offers with `apt policy php`. If it is too old, add the widely
used `ppa:ondrej/php` repository, which carries every supported branch.

### A newer release of the same branch (patch update)

    sudo apt update
    sudo apt install --only-upgrade 'php8.X*'
    php -v
    php yii php/check --refresh

Replace `8.X` with your branch. Then restart whichever of these you use:

    sudo systemctl restart apache2          # mod_php
    sudo systemctl restart phpW.Z-fpm       # php-fpm

### Moving to a new branch (for example 8.4 to 8.5)

1. **Back up** the database, `php.ini` (`/etc/php/W.Z/`) and the Apache site
   file.
2. **Add the repository** if `apt policy php` does not offer `X.Y`:

       sudo apt install software-properties-common
       sudo add-apt-repository ppa:ondrej/php
       sudo apt update

3. **Install the new PHP with its extensions.** Extensions are separate
   packages per branch and do not carry over. Install one for each extension
   the old PHP had, at least the ones `php yii php/check` lists:

       php -m                                  # what the old PHP has
       sudo apt install phpX.Y-cli phpX.Y-common phpX.Y-mbstring \
           phpX.Y-xml phpX.Y-curl phpX.Y-zip phpX.Y-gd phpX.Y-intl \
           phpX.Y-mysql phpX.Y-bcmath
       apt search phpX.Y- | less               # the full list

   Not every extension name matches its package name (`pdo_mysql` is in
   `phpX.Y-mysql`, `dom` in `phpX.Y-xml`).
4. **Carry over your settings.** Compare `/etc/php/W.Z/` with
   `/etc/php/X.Y/` (`apache2/php.ini`, `fpm/php.ini`, `cli/php.ini`) and copy
   what you changed: `memory_limit`, `upload_max_filesize`, `date.timezone`,
   `opcache.*`.
5. **Point Apache at the new PHP.** Use the one that matches your setup.

   *mod_php* (Apache runs PHP itself, needs the `prefork` MPM):

       sudo apt install libapache2-mod-phpX.Y
       sudo a2dismod phpW.Z
       sudo a2enmod phpX.Y
       sudo systemctl restart apache2

   *php-fpm* (PHP runs as its own service, works with the `event` MPM):

       sudo apt install phpX.Y-fpm
       sudo a2enmod proxy_fcgi setenvif
       sudo a2disconf phpW.Z-fpm
       sudo a2enconf phpX.Y-fpm
       sudo systemctl restart phpX.Y-fpm apache2

   Not sure which you use? `apache2ctl -M | grep -E 'php|proxy_fcgi'` shows
   it: a `php_module` line means mod_php.
6. **Switch the command line.** `php yii`, cron jobs and Composer use the
   `php` command, which is separate from Apache:

       sudo update-alternatives --set php /usr/bin/phpX.Y
       php -v

7. **Update the dependencies and check.**

       composer install
       php yii php/check --refresh

   It should say *up to date* and list no missing extension.
8. **Check the site** in a browser. If it fails, read
   `/var/log/apache2/error.log`; a blank page or download of the PHP source
   means Apache is not yet handing requests to the new PHP.
9. **Remove the old PHP** once everything works:
   `sudo apt purge 'phpW.Z*'` and `sudo apt autoremove`.

To go back, undo step 5 (enable the old module or configuration) and step 6.
Keep the old packages until you are sure.

## Optional extensions

`pcov` (fast code coverage) and `xdebug` (debugging, slower) are for
developers. The status page lists them as optional. To run coverage with
pcov for one command, without touching `php.ini`:

    php -d extension=pcov -d pcov.enabled=1 -d xdebug.mode=off vendor/bin/testo --suite=Unit --coverage-clover=coverage-testo.xml

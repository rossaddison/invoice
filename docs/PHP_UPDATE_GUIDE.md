# Updating PHP

PHP branches stop receiving fixes on a schedule, so the application tells
you where your PHP stands and how to move.

## Where to look

| Where | What it shows |
|-------|---------------|
| `/php-status` (button on the home page, menu entry *PHP Status*) | Installed version, newest release of your branch, newest PHP branch, the dates bug fixes and security fixes end, and every PHP extension the application needs. Switch it off under Settings > Front Page > *PHP Status*. |
| A red strip above every page (administrators only) | Appears when PHP is end of life, too old for the application, a newer release of your branch exists, or a needed extension is not loaded. |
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

## Optional extensions

`pcov` (fast code coverage) and `xdebug` (debugging, slower) are for
developers. The status page lists them as optional. To run coverage with
pcov for one command, without touching `php.ini`:

    php -d extension=pcov -d pcov.enabled=1 -d xdebug.mode=off vendor/bin/testo --suite=Unit --coverage-clover=coverage-testo.xml

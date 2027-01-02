#!/usr/bin/env php
<?php

/**
 * Rebuilds the Cycle ORM schema and syncs the database tables to it, in one
 * step, without editing .env.
 *
 * It does what the manual procedure does: BUILD_DATABASE on, runtime/schema.php
 * deleted, the schema built and written back, BUILD_DATABASE off again. Here
 * BUILD_DATABASE is switched on only inside this process, so .env is never
 * touched and there is nothing to reset afterwards.
 *
 * Usage (from the project root, as the user Apache runs as if possible):
 *   php bin/sync-schema.php
 *
 * Afterwards restart Apache (rc-service apache2 restart) so mod_php drops its
 * opcache copy of the old runtime/schema.php.
 *
 * Exit codes: 0 schema rebuilt, 1 it failed.
 */

declare(strict_types=1);

use Cycle\ORM\SchemaInterface;
use Yiisoft\Yii\Runner\Console\ConsoleApplicationRunner;

const SCHEMA_FILE = __DIR__ . '/../runtime/schema.php';

chdir(dirname(__DIR__));
require_once dirname(__DIR__) . '/autoload.php';

error_reporting(E_ALL & ~E_DEPRECATED);
set_time_limit(0);
ini_set('memory_limit', '-1');

// autoload.php has read .env; override for this process only, before the
// configuration (config/common/params.php) is built.
$_ENV['BUILD_DATABASE'] = true;
$_SERVER['BUILD_DATABASE'] = true;

// Keep the live schema in place so requests keep working during the rebuild.
// Write-only mode does not read the existing file, so it is safe to leave it.
// Keep a backup so it can be restored if the rebuild fails.
const SCHEMA_BACKUP = SCHEMA_FILE . '.bak';
$backedUp = false;
if (is_file(SCHEMA_FILE)) {
    if (!copy(SCHEMA_FILE, SCHEMA_BACKUP)) {
        fwrite(STDERR, "Cannot back up runtime/schema.php: check its owner.\n");
        exit(1);
    }
    $backedUp = true;
}

$succeeded = false;
register_shutdown_function(static function () use (&$succeeded, $backedUp): void {
    if ($succeeded || !$backedUp || !is_file(SCHEMA_BACKUP)) {
        return;
    }
    // Restore the previous, usable schema after a failed or aborted rebuild.
    rename(SCHEMA_BACKUP, SCHEMA_FILE);
});

$started = microtime(true);

try {
    $runner = new ConsoleApplicationRunner(
        rootPath: dirname(__DIR__),
        debug: false,
        checkEvents: false,
        environment: $_ENV['YII_ENV'],
    );
    $schema = $runner->getContainer()->get(SchemaInterface::class);
} catch (Throwable $e) {
    fwrite(STDERR, 'Schema build failed: ' . $e->getMessage() . "\n");
    exit(1);
}

if (!is_file(SCHEMA_FILE)) {
    fwrite(STDERR, "The build ran but runtime/schema.php was not written.\n");
    exit(1);
}

$succeeded = true;
if ($backedUp) {
    unlink(SCHEMA_BACKUP);
}

$roles = count($schema->getRoles());
$seconds = number_format(microtime(true) - $started, 1);
echo "Schema rebuilt: $roles roles, runtime/schema.php written, $seconds s.\n";
echo "Restart Apache now (rc-service apache2 restart).\n";
exit(0);

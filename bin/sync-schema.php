#!/usr/bin/env php
<?php

/**
 * Rebuilds the Cycle ORM schema and syncs the database tables to it, in one
 * step, without editing .env.
 *
 * It does what the manual procedure does: BUILD_DATABASE on, the schema built
 * and written back to runtime/schema.php, BUILD_DATABASE off again. Here
 * BUILD_DATABASE is switched on only inside this process, so .env is never
 * touched and there is nothing to reset afterwards. The old schema file stays
 * until the new one is ready. That protects only the file: the table sync is
 * not rolled back. So before anything is changed the script writes a gzipped
 * dump to backups/ (the same service and file names as the
 * setting/backup-database command, which also prunes old ones). If the dump
 * fails nothing is synced. Run it when the site is quiet.
 *
 * Usage (from the project root, as the user Apache runs as if possible):
 *   php bin/sync-schema.php
 *   php bin/sync-schema.php --no-backup   (skip the dump, at your own risk)
 *
 * Afterwards restart Apache (rc-service apache2 restart), or PHP-FPM if the site
 * runs on it, so it drops its opcache copy of the
 * old runtime/schema.php.
 *
 * Exit codes: 0 schema rebuilt, 1 it failed.
 */

declare(strict_types=1);

use App\Invoice\Setting\DatabaseBackupService;
use Cycle\Database\DatabaseInterface;
use Cycle\ORM\SchemaInterface;
use Yiisoft\Yii\Runner\Console\ConsoleApplicationRunner;

const SCHEMA_FILE = __DIR__ . '/../runtime/schema.php';
const BUILD_KEY = 'BUILD_DATABASE';
const ENV_KEY = 'YII_ENV';

/** The same folder and file names as the setting/backup-database command. */
function backupPath(): string
{
    $dir = dirname(__DIR__) . '/backups';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Cannot create ' . $dir);
    }

    return $dir . '/invoice_backup_' . date('Ymd_His') . '.sql.gz';
}

chdir(dirname(__DIR__));
require_once dirname(__DIR__) . '/autoload.php';

error_reporting(E_ALL & ~E_DEPRECATED);
set_time_limit(0);
ini_set('memory_limit', '-1');

// autoload.php has read .env; override for this process only, before the
// configuration (config/common/params.php) is built.
$_ENV[BUILD_KEY] = true;
$_SERVER[BUILD_KEY] = true;

// runtime/schema.php is deliberately not deleted first. With the build on the
// provider ignores the old file, and writes the new one only after the build
// and the table sync succeeded. A failed run leaves the old schema in place, and
// requests arriving during the run keep reading it.
$backup = !in_array('--no-backup', $argv, true);
$before = is_file(SCHEMA_FILE) ? (int) filemtime(SCHEMA_FILE) : 0;
$started = microtime(true);

try {
    $runner = new ConsoleApplicationRunner(
        rootPath: dirname(__DIR__),
        debug: false,
        checkEvents: false,
        environment: $_ENV[ENV_KEY],
    );
    $container = $runner->getContainer();
    $database = $container->get(DatabaseInterface::class);
    if ($backup) {
        $dump = backupPath();
        new DatabaseBackupService($database)->writeGzippedDump($dump);
        echo "Backup written: $dump\n";
    }
    $schema = $container->get(SchemaInterface::class);
    $source = $database->getDriver()->getSource();
} catch (Throwable $e) {
    fwrite(STDERR, 'Schema build failed: ' . $e->getMessage() . "\n");
    exit(1);
}

clearstatcache();
if (!is_file(SCHEMA_FILE) || (int) filemtime(SCHEMA_FILE) === $before) {
    fwrite(STDERR, "The build ran but runtime/schema.php was not rewritten.\n");
    exit(1);
}

$roles = count($schema->getRoles());
$seconds = number_format(microtime(true) - $started, 1);
echo "Schema rebuilt: $roles roles, runtime/schema.php written, $seconds s.\n";
echo "Database synced: $source. Check it is the one the site uses.\n";
echo "Restart Apache now (rc-service apache2 restart), or PHP-FPM if the site\n";
echo "runs on it: either keeps the old schema cached until restarted.\n";
exit(0);

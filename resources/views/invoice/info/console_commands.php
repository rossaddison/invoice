<?php

declare(strict_types=1);

use Yiisoft\Html\Tag\Br;
use Yiisoft\Html\Tag\Div;
use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\Table;
use Yiisoft\Html\Tag\Tr;

/**
 * (no view variables required)
 */

?>

<?php
    echo new Div()
         ->content(Html::b('Yii Console Commands  (FAQ\'s - {root}/resources/views/layout/invoice.php //FAQ'))
         ->addStyle('font-size: var(--inv-form-fs);');
echo new Br();
echo new Table()
     ->attributes([ 'class' => 'table table-info table-striped table-bordered'])
     ->addStyle('font-size: var(--inv-form-fs);')
     ->rows(
     new Tr()
    ->headerStrings([
        'Purpose',
        'Replaces',
        'Console',
        'Source Code File Path',
    ]),
     new Tr()
    ->dataStrings([
        'Clear the runtime cache (DI, config, routes)',
        'Manually deleting files in {root}/runtime/cache/',
        'yii cache/clear',
        '{root}\src\Command\CacheClearCommand.php',
    ]),
     new Tr()
    ->dataStrings([
        'Clear the current database schema',
        'Manually deleting the schema in {root}/runtime/schema.php',
        'yii cycle/schema/clear',
        '{root}\vendor\yiisoft\yii-cycle\src\Command\Schema\SchemaClearCommand.php',
    ]),
     new Tr()
    ->dataStrings([
        'Rebuild the current database schema',
        'Alternating config/common/params MODE_WRITE_ONLY and MODE_READ_AND_WRITE and .env BUILD_DATABASE = true',
        'yii cycle/schema/rebuild',
        '{root}\vendor\yiisoft\yii-cycle\src\Command\Schema\SchemaRebuildCommand.php',
    ]),
     new Tr()
    ->dataStrings([
        'Rebuild the schema and sync the tables in one step. '
        . 'BUILD_DATABASE is switched on for that run only, the old schema '
        . 'stays until the new one is written, a database backup is written to '
        . 'backups/ first (--no-backup skips it), and the database synced is '
        . 'printed. Run as the web server user, then restart Apache.',
        'Editing .env BUILD_DATABASE, deleting runtime/schema.php '
        . 'and reverting .env afterwards.',
        'php bin/sync-schema.php',
        '{root}\bin\sync-schema.php',
    ]),
     new Tr()
    ->dataStrings([
        'Creates a list of random invoice items with Item tax and with a Summary Table with two Invoice specific Taxes of 15% and 20% respectively.',
        'Online testing of creating invoices.',
        'yii invoice/items',
        '{root}\src\Command\Invoice\SettingTruncateCommand.php and config\console\commands.php',
    ]),
     new Tr()
    ->dataStrings([
        'Removes all the settings in the Setting Table. An array in future can be passed to the InvoiceController which can be tweaked from within the config/common/params.',
        'Online deleting of settings.',
        'yii invoice/setting/truncate',
        '{root}\src\Command\Invoice\SettingTruncateCommand.php and config\console\commands.php',
    ]),
     new Tr()
    ->dataStrings([
        'Removes all the records in the gentor and gentor relation tables. Reuse the generator to build CRUD for another.',
        'Online deleting of records during Development.',
        'yii invoice/generator/truncate',
        '{root}\src\Command\Invoice\GeneratorTruncateCommand.php and config\console\commands.php',
    ]),
     new Tr()
    ->dataStrings([
        'Removes all invoices and invoice related tables.',
        'Online deleting of records during Development.',
        'yii invoice/inv/truncate1',
        '{root}\src\Command\Invoice\InvTruncate1Command.php and config\console\commands.php',
    ]),
     new Tr()
    ->dataStrings([
        'Removes all quotes and quote related tables.',
        'Online deleting of records during Development.',
        'yii invoice/quote/truncate2',
        '{root}\src\Command\Invoice\QuoteTruncate2Command.php and config\console\commands.php',
    ]),
     new Tr()
    ->dataStrings([
        'Removes all salesorders and salesorder related tables.',
        'Online deleting of records during Development.',
        'yii invoice/salesorder/truncate3',
        '{root}\src\Command\Invoice\SalesOrderTruncate3Command.php and config\console\commands.php',
    ]),
     new Tr()
    ->dataStrings([
        'Removes all subsequent tables besides tables responsible for logging in.',
        'Online deleting of records during Development.',
        'yii invoice/nonuserrelated/truncate4',
        '{root}\src\Command\Invoice\NonUserRelatedTruncate4Command.php and config\console\commands.php',
    ]),
     new Tr()
    ->dataStrings([
        'Seeds a complete, virtual Peppol test invoice (client, address, '
        . 'Peppol details, delivery location, product) and optionally '
        . 'generates its UBL 2.4 XML. Add --generate-only to see the XML, '
        . '--cleanup=<inv id> to remove it.',
        'Entering the client, product and invoice Peppol data by hand.',
        'yii peppol/seed-happy-path-fixture',
        '{root}\src\Invoice\Peppol\Console\\'
        . 'SeedPeppolHappyPathFixtureCommand.php and '
        . 'config\console\params.php',
    ]),
     new Tr()
    ->dataStrings([
        'Says where the installed PHP stands: supported or end of life, a '
        . 'newer release, the PHP extensions the application needs, and the '
        . 'next steps. --refresh asks php.net now; exits non-zero when PHP is '
        . 'end of life or too old, or an extension is missing.',
        'Finding out by chance that PHP no longer gets fixes, or that an '
        . 'extension did not come across a PHP update.',
        'yii php/check [--refresh]',
        '{root}\src\Invoice\Php\Console\PhpCheckCommand.php and '
        . 'config\console\params.php',
    ]),
     new Tr()
    ->dataStrings([
        'Fills what an existing invoice lacks for its Peppol document with '
        . 'virtual values (same list as inv/view > Options > Peppol '
        . 'readiness). Dry run unless --apply is given; never overwrites.',
        'Fixing each Peppol missing-data error one at a time.',
        'yii peppol/prepare-invoice <inv id> [--apply]',
        '{root}\src\Invoice\Peppol\Console\\'
        . 'PreparePeppolInvoiceCommand.php and config\console\params.php',
    ]),
)
->render();
echo Html::closeTag('div');
?>

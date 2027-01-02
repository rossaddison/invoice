<?php

declare(strict_types=1);

use App\Command\CacheClearCommand;
use App\Command\InstallCommand;
use App\Command\Invoice\AutoIncrementSetToOneAfterTruncate6Command;
use App\Command\Invoice\GeneratorTruncateCommand;
use App\Command\Invoice\InvTruncate1Command;
use App\Command\Invoice\ItemsCommand;
use App\Command\Invoice\NonUserRelatedTruncate4Command;
use App\Command\Invoice\HomeCareSeedDemoCommand;
use App\Command\Invoice\InvRepairPaidBalancesCommand;
use App\Command\Invoice\HomeCareRunAreaBackfillCommand;
use App\Command\Invoice\InvWorkerAllocationBackfillCommand;
use App\Command\Invoice\ProductSeedDemoCommand;
use App\Command\Invoice\QuoteTruncate2Command;
use App\Command\Invoice\RenderInvoicePdfCommand;
use App\Command\Invoice\SettingTruncateCommand;
use App\Command\Invoice\SalesOrderTruncate3Command;
use App\Command\Invoice\UserRelatedTruncate5Command;
use App\Command\Router\ListCommand;
use App\Command\Signup\CleanupUnconfirmedCommand;
use App\Command\Translation\TranslateCommand;
use App\Api\Console\GenerateApiKeyCommand;
use App\Invoice\As4\Console\As4MonitorCommand;
use App\Invoice\As4\Console\As4ResendCommand;
use App\Invoice\As4\Console\As4RetryCommand;
use App\Invoice\As4\Console\As4StatusCommand;
use App\Invoice\As4\Console\As4TestSendCommand;
use App\Invoice\HomeCareRunImport\Console\RunToSqlCommand;
use App\Invoice\StreetCoordinates\FillStreetCoordinatesCommand;
use App\Invoice\InvRecurring\Console\ProcessRecurringInvoicesCommand;
use App\Invoice\PaymentInformation\GatewayStatus\Console\CheckGatewaySandboxesCommand;
use App\Invoice\PaymentInformation\GatewayStatus\Console\RebuildGatewayStatusCommand;
use App\Invoice\Peppol\Console\PreparePeppolInvoiceCommand;
use App\Invoice\Peppol\Console\RefreshSchematronLatestCommand;
use App\Invoice\Peppol\Console\RetryFailedCommand;
use App\Invoice\Peppol\Console\SeedPeppolHappyPathFixtureCommand;
use App\Invoice\Php\Console\PhpCheckCommand;
use App\Invoice\Setting\Console\BackupDatabaseCommand;
use App\Invoice\Setting\Console\CheckGatewaySecretsCommand;
use App\Invoice\Setting\Console\EnsurePeppolAccessPointProviderSettingCommand;
use App\Command\Invoice\RepairRecordOwnersCommand;
use App\Invoice\Setting\Console\MigrateStorecoveApiKeySettingCommand;
use App\Invoice\System\Console\CheckPhpVersionCommand;
use App\User\Console\CreateCommand;
use App\User\Console\AssignRoleCommand;
use Yiisoft\Yii\Console\Application;
use Yiisoft\Yii\Console\Command\Serve;

return [
    'yiisoft/yii-console' => [
        'name' => Application::NAME,
        'version' => Application::VERSION,
        'autoExit' => false,
        'commands' => [
            'cache/clear' => CacheClearCommand::class,
            'serve' => Serve::class,
            'install' => InstallCommand::class,
            'as4/retry'           => As4RetryCommand::class,
            'as4/status'          => As4StatusCommand::class,
            'as4/resend'          => As4ResendCommand::class,
            'as4/monitor'         => As4MonitorCommand::class,
            'as4/test-send'       => As4TestSendCommand::class,
            'php/check' => PhpCheckCommand::class,
            'homecare/run-to-sql' => RunToSqlCommand::class,
            'homecare/fill-street-coordinates'
                => FillStreetCoordinatesCommand::class,
            'peppol/prepare-invoice' => PreparePeppolInvoiceCommand::class,
            'peppol/retry-failed' => RetryFailedCommand::class,
            'peppol/schematron-refresh' => RefreshSchematronLatestCommand::class,
            'peppol/seed-happy-path-fixture' => SeedPeppolHappyPathFixtureCommand::class,
            'system/check-php-version' => CheckPhpVersionCommand::class,
            'invrecurring/process' => ProcessRecurringInvoicesCommand::class,
            'setting/backup-database' => BackupDatabaseCommand::class,
            'setting/check-gateway-secrets' => CheckGatewaySecretsCommand::class,
            'setting/migrate-storecove-api-key' => MigrateStorecoveApiKeySettingCommand::class,
            'setting/ensure-peppol-access-point-provider' => EnsurePeppolAccessPointProviderSettingCommand::class,
            'gateway-status/rebuild' => RebuildGatewayStatusCommand::class,
            'gateway-status/check-sandboxes' => CheckGatewaySandboxesCommand::class,
            'user/create' => CreateCommand::class,
            'user/assignRole' => AssignRoleCommand::class,
            'signup/cleanup-unconfirmed' => CleanupUnconfirmedCommand::class,
            'router/list' => ListCommand::class,
            'api-client/generate' => GenerateApiKeyCommand::class,
            'translator/translate' => TranslateCommand::class,
            /**
             * Build a randomly generated items list for an invoice with a summary table
             * using two specific item taxes for the item list and
             * using two specific invoice taxes generated in the summary table
             */
            'invoice/items' => ItemsCommand::class,
            'product/seed-demo' => ProductSeedDemoCommand::class,
            'homecare/backfill-allocations' => InvWorkerAllocationBackfillCommand::class,
            'homecare/backfill-run-areas' => HomeCareRunAreaBackfillCommand::class,
            'invoice/repair-paid-balances' => InvRepairPaidBalancesCommand::class,
            'homecare/seed-demo' => HomeCareSeedDemoCommand::class,
            'invoice/render-pdf' => RenderInvoicePdfCommand::class,
            'invoice/repair-record-owners' => RepairRecordOwnersCommand::class,
            'invoice/setting/truncate' => SettingTruncateCommand::class,
            'invoice/generator/truncate' => GeneratorTruncateCommand::class,
            'invoice/inv/truncate1' => InvTruncate1Command::class,
            'invoice/quote/truncate2' => QuoteTruncate2Command::class,
            'invoice/salesorder/truncate3' => SalesOrderTruncate3Command::class,
            'invoice/nonuserrelated/truncate4' => NonUserRelatedTruncate4Command::class,
            'invoice/userrelated/truncate5' => UserRelatedTruncate5Command::class,
            'invoice/autoincrementsettooneafter/truncate6' => AutoIncrementSetToOneAfterTruncate6Command::class,
        ],
    ],
];

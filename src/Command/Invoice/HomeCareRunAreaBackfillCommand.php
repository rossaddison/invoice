<?php

declare(strict_types=1);

namespace App\Command\Invoice;

use App\Invoice\HomeCareSchedule\RunAreaBackfill;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Yiisoft\Yii\Console\ExitCode;

/**
 * One-off fill of home_care_run_day.category_primary_id from each day's sub-area (category_secondary), after the
 * column has been added by the BUILD_DATABASE schema sync. Idempotent: days that already have an area are skipped.
 */
final class HomeCareRunAreaBackfillCommand extends Command
{
    protected static string $defaultName = 'homecare/backfill-run-areas';

    public function __construct(private readonly RunAreaBackfill $backfill)
    {
        parent::__construct();
    }

    #[\Override]
    public function configure(): void
    {
        $this->setDescription('Give each scheduled HomeCare day its run area (category_primary) from its sub-area');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $result = $this->backfill->run();
        $io->success(sprintf('%d day(s) given a run area.', $result['filled']));
        if ($result['orphaned'] > 0) {
            $io->warning(sprintf('%d day(s) have a sub-area that no longer exists and were left unchanged.', $result['orphaned']));
        }

        return ExitCode::OK;
    }
}

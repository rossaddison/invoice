<?php

declare(strict_types=1);

namespace App\Invoice\Peppol\Console;

use App\Invoice\Peppol\SchematronCacheException;
use App\Invoice\Peppol\SchematronLatestRelease;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Yiisoft\Yii\Console\ExitCode;

/**
 * Asks GitHub for the newest Peppol BIS Billing release and saves the
 * answer, so the Schematron status page never has to wait for GitHub.
 *
 * Usage:
 *   php yii peppol/schematron-refresh          only when the answer is stale
 *   php yii peppol/schematron-refresh --force  always ask
 *
 * Run it from cron, for example once a day:
 *   0 6 * * * php /var/www/invoice/yii peppol/schematron-refresh
 */
final class RefreshSchematronLatestCommand extends Command
{
    protected static string $defaultName = 'peppol/schematron-refresh';

    public function __construct(private readonly SchematronLatestRelease $latest)
    {
        parent::__construct();
    }

    #[\Override]
    public function configure(): void
    {
        $this
            ->setDescription(
                'Save the newest Peppol BIS Billing release for the status page.'
            )
            ->addOption(
                'force',
                null,
                InputOption::VALUE_NONE,
                'Ask GitHub even when the saved answer is still fresh.',
            );
    }

    #[\Override]
    protected function execute(
        InputInterface $input,
        OutputInterface $output,
    ): int {
        $io = new SymfonyStyle($input, $output);
        $now = time();
        if (!$input->getOption('force') && !$this->latest->isStale($now)) {
            return $this->fresh($io);
        }
        return $this->ask($io, $now);
    }

    /** The saved answer is not yet due: report it, a failed one as failure. */
    private function fresh(SymfonyStyle $io): int
    {
        if ($this->latest->latest() === null) {
            $io->error(
                'The last check failed and is not retried for an hour.'
                . ' Use --force to ask GitHub now.'
            );
            return ExitCode::UNAVAILABLE;
        }
        $io->success('The saved answer is still fresh.');
        return ExitCode::OK;
    }

    private function ask(SymfonyStyle $io, int $now): int
    {
        try {
            $found = $this->latest->refresh($now);
        } catch (SchematronCacheException $e) {
            $io->error('The answer could not be saved: ' . $e->getMessage());
            return ExitCode::IOERR;
        }
        if ($found === null) {
            $io->error('GitHub could not be asked. It is retried in an hour.');
            return ExitCode::UNAVAILABLE;
        }
        $io->success(
            'Newest release ' . $found['release']
            . ' (' . $found['published'] . ').'
        );
        return ExitCode::OK;
    }
}

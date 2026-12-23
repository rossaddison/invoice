<?php

declare(strict_types=1);

namespace App\Invoice\Peppol\Console;

use App\Infrastructure\Persistence\Inv\Inv;
use App\Invoice\Inv\InvRepository;
use App\Invoice\Peppol\PeppolPreparer;
use App\Invoice\Peppol\PeppolReadiness;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Yiisoft\Yii\Console\ExitCode;

/**
 * TEST-SUPPORT TOOL. Fills what an invoice lacks for its Peppol document
 * (the same list as inv/view > Options > Peppol readiness) with invented
 * values. Only missing values are filled; none is overwritten. Without
 * --apply it changes nothing and prints what it would do.
 */
final class PreparePeppolInvoiceCommand extends Command
{
    protected static string $defaultName = 'peppol/prepare-invoice';

    public function __construct(
        private readonly InvRepository $invoices,
        private readonly PeppolPreparer $preparer,
        private readonly PeppolReadiness $readiness,
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function configure(): void
    {
        $this
            ->setDescription(
                'TEST-SUPPORT ONLY: fill an invoice\'s missing Peppol data '
                . 'with virtual values.',
            )
            ->addArgument('inv-id', InputArgument::REQUIRED, 'Invoice id.')
            ->addOption(
                'apply',
                null,
                InputOption::VALUE_NONE,
                'Make the changes. Without it nothing is changed.',
            );
    }

    #[\Override]
    protected function execute(
        InputInterface $input,
        OutputInterface $output,
    ): int {
        $io = new SymfonyStyle($input, $output);
        $id = (int) $input->getArgument('inv-id');
        $inv = $id > 0 ? $this->invoices->repoInvLoadedquery($id) : null;
        if ($inv === null) {
            $io->error('No invoice ' . $id);
            return ExitCode::DATAERR;
        }
        $apply = $input->getOption('apply') === true;
        if (!$this->confirmed($io, $input, $apply)) {
            $io->note('Nothing was changed.');
            return ExitCode::OK;
        }
        return $this->prepareAndReport($io, $inv, $apply);
    }

    /** False only when an interactive --apply run was not confirmed. */
    private function confirmed(
        SymfonyStyle $io,
        InputInterface $input,
        bool $apply,
    ): bool {
        if (!$apply || !$input->isInteractive()) {
            return true;
        }
        // Client, product and tax records are shared by other invoices:
        // say so before writing invented values into them.
        $io->warning(
            'Invented values are written into the client, product and '
            . 'tax records this invoice uses, one record at a time '
            . '(not in one transaction). Use a test database only.',
        );
        return $io->confirm('Apply the changes?', false);
    }

    private function prepareAndReport(
        SymfonyStyle $io,
        Inv $inv,
        bool $apply,
    ): int
    {
        $log = $this->preparer->prepare($inv, $apply);
        $io->listing($log === [] ? ['Nothing is missing.'] : $log);
        if (!$apply) {
            $io->note('Nothing was changed. Run again with --apply.');
            return ExitCode::OK;
        }
        $after = PeppolReadiness::problems($this->readiness->check($inv));
        if ($after > 0) {
            $io->warning($after . ' item(s) still missing.');
            return ExitCode::UNSPECIFIED_ERROR;
        }
        $io->success('Ready for Peppol.');
        return ExitCode::OK;
    }
}

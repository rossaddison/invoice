<?php

declare(strict_types=1);

namespace App\Command\Invoice;

use App\Infrastructure\Persistence\Inv\Inv;
use App\Infrastructure\Persistence\Payment\Payment;
use App\Invoice\Helpers\InvRecalculator;
use App\Invoice\Inv\InvRepository;
use App\Invoice\InvAmount\InvAmountRepository;
use App\Invoice\Payment\PaymentRepository;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Yiisoft\Yii\Console\ExitCode;

/**
 * One-off repair for invoices that are Paid and have payments recorded, but whose stored paid and balance do not match
 * those payments. A HomeCare sign-up paid in cash used to save the payment and set the status without recalculating the
 * invoice, so the invoice list showed Paid with 0.00 paid and the whole total owing until the invoice was opened.
 *
 * A dry run by default: lists what it would change. With --apply it recalculates each listed invoice, which is exactly
 * what opening the invoice does (totals from the items, paid and balance from the payments). Safe to run again: an
 * invoice that matches its payments is not listed.
 */
final class InvRepairPaidBalancesCommand extends Command
{
    private const float TOLERANCE = 0.005;

    protected static string $defaultName = 'invoice/repair-paid-balances';

    public function __construct(
        private readonly InvRepository $invRepository,
        private readonly InvAmountRepository $invAmountRepository,
        private readonly PaymentRepository $paymentRepository,
        private readonly InvRecalculator $recalculator,
    ) {
        parent::__construct();
    }

    #[\Override]
    public function configure(): void
    {
        $this->setDescription('List, and with --apply repair, Paid invoices whose paid and balance do not match their payments');
        $this->addOption('apply', null, InputOption::VALUE_NONE, 'Recalculate the listed invoices (without it nothing is changed)');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $apply = (bool) $input->getOption('apply');
        $rows = [];
        /** @var iterable<Inv> $invoices */
        $invoices = $this->invRepository->findAllWithStatus(4);
        foreach ($invoices as $inv) {
            $invId = $inv->reqId();
            $amount = $this->invAmountRepository->repoInvquery($invId);
            if (null === $amount) {
                continue;
            }
            $paid = $this->paymentsTotal($invId);
            $total = $amount->getTotal() ?? 0.00;
            $storedPaid = $amount->getPaid() ?? 0.00;
            $storedBalance = $amount->getBalance() ?? 0.00;
            if ($paid <= 0.00
                || (abs($storedPaid - $paid) <= self::TOLERANCE && abs($storedBalance - ($total - $paid)) <= self::TOLERANCE)) {
                continue;
            }
            $rows[] = [
                (string) $inv->getNumber(),
                $this->money($total),
                $this->money($storedPaid) . ' -> ' . $this->money($paid),
                $this->money($storedBalance) . ' -> ' . $this->money($total - $paid),
            ];
            if ($apply) {
                $this->recalculator->recalculate($invId);
            }
        }
        if ([] === $rows) {
            $io->success('Every Paid invoice with payments already matches them. Nothing to repair.');
            return ExitCode::OK;
        }
        $io->table(['Invoice', 'Total', 'Paid', 'Balance'], $rows);
        $io->success($apply
            ? sprintf('%d invoice(s) recalculated.', count($rows))
            : sprintf('%d invoice(s) would be recalculated. Run again with --apply to do it.', count($rows)));

        return ExitCode::OK;
    }

    private function paymentsTotal(int $invId): float
    {
        if ($this->paymentRepository->repoCount($invId) <= 0) {
            return 0.00;
        }
        $sum = 0.00;
        /** @var iterable<Payment> $payments */
        $payments = $this->paymentRepository->repoInvquery($invId);
        foreach ($payments as $payment) {
            $sum += (float) $payment->getAmount();
        }

        return $sum;
    }

    private function money(float $value): string
    {
        return number_format($value, 2, '.', '');
    }
}

<?php

declare(strict_types=1);

namespace Tests\Testo\Command\Invoice;

use App\Command\Invoice\InvRepairPaidBalancesCommand;
use App\Infrastructure\Persistence\Inv\Inv;
use App\Infrastructure\Persistence\InvAmount\InvAmount;
use App\Infrastructure\Persistence\Payment\Payment;
use App\Invoice\Helpers\InvRecalculator;
use App\Invoice\Inv\InvRepository;
use App\Invoice\InvAmount\InvAmountRepository;
use App\Invoice\Payment\PaymentRepository;
use Mockery as m;
use Symfony\Component\Console\Tester\CommandTester;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Yii\Console\ExitCode;

/**
 * `php yii invoice/repair-paid-balances`: a dry run unless --apply; it lists only Paid invoices whose stored paid and
 * balance do not match their payments, and recalculates exactly those. Virtual data only.
 *
 * @see InvRepairPaidBalancesCommand
 */
#[Test]
final class InvRepairPaidBalancesCommandTest
{
    /** @var list<int> */
    private array $recalculated = [];

    /**
     * @param array<int, array{total: float, paid: float, balance: float, payments: list<float>}> $invoices id => state
     */
    private function tester(array $invoices): CommandTester
    {
        $this->recalculated = [];
        putenv('COLUMNS=200');
        $invRepository = TypedMock::of(InvRepository::class);
        $invRepository->shouldReceive('findAllWithStatus')->with(4)->andReturnUsing(
            function () use ($invoices): EntityReader {
                $list = [];
                foreach (array_keys($invoices) as $id) {
                    $inv = new Inv();
                    $inv->setId($id);
                    $inv->setNumber('INV' . $id);
                    $list[] = $inv;
                }

                return $this->readerYielding($list);
            },
        );
        $amounts = TypedMock::of(InvAmountRepository::class);
        $amounts->shouldReceive('repoInvquery')->andReturnUsing(
            static function (int $id) use ($invoices): InvAmount {
                $amount = new InvAmount();
                $amount->setTotal($invoices[$id]['total']);
                $amount->setPaid($invoices[$id]['paid']);
                $amount->setBalance($invoices[$id]['balance']);

                return $amount;
            },
        );
        $payments = TypedMock::of(PaymentRepository::class);
        $payments->shouldReceive('repoCount')->andReturnUsing(
            static fn (int $id): int => count($invoices[$id]['payments']),
        );
        $payments->shouldReceive('repoInvquery')->andReturnUsing(
            function (int $id) use ($invoices): EntityReader {
                return $this->readerYielding(array_map(static function (float $amount): Payment {
                    $payment = new Payment();
                    $payment->setAmount($amount);

                    return $payment;
                }, $invoices[$id]['payments']));
            },
        );
        $recalculator = TypedMock::of(InvRecalculator::class);
        $recalculator->shouldReceive('recalculate')->andReturnUsing(function (int $id): void {
            $this->recalculated[] = $id;
        });

        return new CommandTester(new InvRepairPaidBalancesCommand($invRepository, $amounts, $payments, $recalculator));
    }

    /**
     * @param list<object> $items
     * @return EntityReader<array-key, array|object>
     */
    private function readerYielding(array $items): EntityReader
    {
        /** @var EntityReader&m\MockInterface $reader */
        $reader = m::mock(EntityReader::class);
        $reader->shouldReceive('getIterator')->andReturn((static function () use ($items) {
            yield from $items;
        })());

        return $reader;
    }

    private function display(CommandTester $tester): string
    {
        return (string) preg_replace('/\s+/', ' ', $tester->getDisplay());
    }

    private const array STALE = ['total' => 5.00, 'paid' => 0.00, 'balance' => 5.00, 'payments' => [5.00]];

    public function aDryRunListsTheStaleInvoiceAndChangesNothing(): void
    {
        $tester = $this->tester([187 => self::STALE]);
        $code = $tester->execute([]);

        Assert::same($code, ExitCode::OK);
        Assert::same($this->recalculated, []);
        Assert::true(str_contains($this->display($tester), 'INV187'));
        Assert::true(str_contains($this->display($tester), '0.00 -> 5.00'));
        Assert::true(str_contains($this->display($tester), '5.00 -> 0.00'));
        Assert::true(str_contains($this->display($tester), '1 invoice(s) would be recalculated'));
    }

    public function applyRecalculatesTheStaleInvoice(): void
    {
        $tester = $this->tester([187 => self::STALE]);
        $tester->execute(['--apply' => true]);

        Assert::same($this->recalculated, [187]);
        Assert::true(str_contains($this->display($tester), '1 invoice(s) recalculated'));
    }

    public function anInvoiceThatAlreadyMatchesItsPaymentsIsLeftAlone(): void
    {
        $tester = $this->tester([
            188 => ['total' => 5.00, 'paid' => 5.00, 'balance' => 0.00, 'payments' => [5.00]],
            189 => ['total' => 12.50, 'paid' => 10.00, 'balance' => 2.50, 'payments' => [4.00, 6.00]],
        ]);
        $tester->execute(['--apply' => true]);

        Assert::same($this->recalculated, []);
        Assert::true(str_contains($this->display($tester), 'Nothing to repair'));
    }

    public function aPaidInvoiceWithNoPaymentsIsNotTouched(): void
    {
        $tester = $this->tester([190 => ['total' => 5.00, 'paid' => 0.00, 'balance' => 5.00, 'payments' => []]]);
        $tester->execute(['--apply' => true]);

        Assert::same($this->recalculated, []);
    }

    public function onlyTheStaleOnesAreRecalculatedWhenThereAreSeveral(): void
    {
        $tester = $this->tester([
            187 => self::STALE,
            188 => ['total' => 5.00, 'paid' => 5.00, 'balance' => 0.00, 'payments' => [5.00]],
            191 => ['total' => 8.00, 'paid' => 3.00, 'balance' => 5.00, 'payments' => [8.00]],
        ]);
        $tester->execute(['--apply' => true]);

        Assert::same($this->recalculated, [187, 191]);
    }
}

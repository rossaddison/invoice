<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Chain;

use App\Invoice\Helpers\CalcInvDeps;
use App\Invoice\Helpers\NumberHelper;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\ChainRun;
use Tests\Testo\Support\ChainSeeds;

/**
 * The balance an order is converted with is the balance the app works out
 * for the invoice on its next recalculation, with and without a cash
 * discount on the order header (the quote's discount is carried across).
 */
#[Test]
final class ConvertedBalanceTest
{
    private const float PENNY = 0.005;

    private const array SEEDS = [1, 2, 3, 4, 5, 6];

    /** @return array{total: float, balance: float} */
    private function amount(ChainRun $run): array
    {
        $row = $run->world()->row(
            'SELECT total, balance FROM inv_amount WHERE inv_id = '
            . $run->invId . ' ORDER BY id DESC',
        );
        return [
            'total' => (float) $row['total'],
            'balance' => (float) $row['balance'],
        ];
    }

    /** @return list<string> */
    private function differences(string $vat, float $discount): array
    {
        $found = [];
        foreach (ChainSeeds::from(self::SEEDS) as $seed) {
            $run = new ChainRun($seed, null, $vat, true);
            $run->discount = $discount;
            $run->stageQuote()->stageSalesOrder()->stageInvoice();
            $converted = $this->amount($run);

            $world = $run->world();
            $world->reset();
            $world->get(NumberHelper::class)->calculateInv(
                $run->invId,
                $world->get(CalcInvDeps::class),
            );
            $recalculated = $this->amount($run);

            if (abs($converted['balance'] - $recalculated['balance']) > self::PENNY
                || abs($converted['total'] - $recalculated['total']) > self::PENNY) {
                $found[] = sprintf(
                    'seed %d vat %s discount %.2f: converted total %.2f '
                    . 'balance %.2f, recalculated total %.2f balance %.2f',
                    $seed,
                    $vat,
                    $discount,
                    $converted['total'],
                    $converted['balance'],
                    $recalculated['total'],
                    $recalculated['balance'],
                );
            }
        }
        return $found;
    }

    public function theConvertedBalanceIsTheRecalculatedOneWithoutADiscount(): void
    {
        Assert::same($this->differences('0', 0.0), []);
        Assert::same($this->differences('1', 0.0), []);
    }

    public function theConvertedBalanceIsTheRecalculatedOneWithADiscount(): void
    {
        Assert::same($this->differences('0', 1.0), []);
        Assert::same($this->differences('1', 1.0), []);
    }
}

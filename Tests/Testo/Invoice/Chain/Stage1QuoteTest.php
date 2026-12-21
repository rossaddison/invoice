<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Chain;

use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\ChainOracle;
use Tests\Testo\Support\ChainRun;
use Tests\Testo\Support\ChainSeeds;

/**
 * Stage 1 of the quote -> sales order -> invoice -> credit note chain.
 *
 * A seeded random quote is built on the real schema (SQLite), then the
 * application's own calculators run. Every stored item amount and the quote
 * total are compared with what ChainOracle works out from the raw rows alone,
 * by the invoice item rule: the quote must agree with it to the penny.
 */
#[Test]
final class Stage1QuoteTest
{
    private const float PENNY = 0.005;

    private const array SEEDS = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12];

    /**
     * @return list<string> one line per figure that differs
     */
    private function mismatches(int $seed): array
    {
        $run = (new ChainRun($seed))->stageQuote();
        $world = $run->world();
        $expected = ChainOracle::quote($world, $run->quoteId);
        $found = [];
        foreach ($expected['items'] as $id => $want) {
            $got = $world->row(
                'SELECT subtotal, tax_total, total, discount, charge, '
                . 'allowance FROM quote_item_amount '
                . 'WHERE quote_item_id = ' . $id,
            );
            foreach ([
                'subtotal' => 'subtotal',
                'tax' => 'tax_total',
                'total' => 'total',
                'discount' => 'discount',
                'charge' => 'charge',
                'allowance' => 'allowance',
            ] as $key => $column) {
                if (abs((float) $got[$column] - $want[$key]) > self::PENNY) {
                    $found[] = sprintf(
                        'seed %d item %d %s: stored %.3f expected %.3f',
                        $seed,
                        $id,
                        $key,
                        (float) $got[$column],
                        $want[$key],
                    );
                }
            }
        }
        $total = (float) ($world->row(
            'SELECT total FROM quote_amount WHERE quote_id = '
            . $run->quoteId,
        )['total'] ?? 0.0);
        if (abs($total - $expected['total']) > self::PENNY) {
            $found[] = sprintf(
                'seed %d quote total: stored %.3f expected %.3f',
                $seed,
                $total,
                $expected['total'],
            );
        }
        return $found;
    }

    public function quoteFiguresMatchTheInvoiceFormula(): void
    {
        $found = [];
        foreach (ChainSeeds::from(self::SEEDS) as $seed) {
            array_push($found, ...$this->mismatches($seed));
        }
        Assert::same([], $found);
    }
}

<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Chain;

use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\ChainOracle;
use Tests\Testo\Support\ChainQuoteRule;
use Tests\Testo\Support\ChainRun;

/**
 * Stage 1 of the quote -> sales order -> invoice -> credit note chain.
 *
 * A seeded random quote is built on the real schema (SQLite), then the
 * application's own calculators run. Every stored item amount and the quote
 * total are compared with what ChainOracle works out from the raw rows alone:
 * first by today's quote formula (must match), then by the invoice formula
 * (differences are reported as known divergence, they do not fail).
 */
#[Test]
final class Stage1QuoteTest
{
    private const float PENNY = 0.005;

    private const array SEEDS = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12];

    /**
     * @return list<string> one line per figure that differs
     */
    private function mismatches(int $seed, ChainQuoteRule $rule): array
    {
        $run = (new ChainRun($seed))->stageQuote();
        $db = $run->world()->dbal->database();
        $expected = ChainOracle::quote($run->world(), $run->quoteId, $rule);
        $found = [];
        foreach ($expected['items'] as $id => $want) {
            $got = $db->query(
                'SELECT subtotal, tax_total, total FROM quote_item_amount '
                . 'WHERE quote_item_id = ' . $id,
            )->fetch();
            foreach (['subtotal' => 'subtotal', 'tax' => 'tax_total',
                'total' => 'total'] as $key => $column) {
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
        $total = (float) $db->query(
            'SELECT total FROM quote_amount WHERE quote_id = '
            . $run->quoteId,
        )->fetch()['total'];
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

    public function quoteFiguresMatchTodaysQuoteFormula(): void
    {
        $found = [];
        foreach (self::SEEDS as $seed) {
            array_push(
                $found,
                ...$this->mismatches($seed, ChainQuoteRule::Current),
            );
        }
        Assert::same([], $found);
    }

    public function quoteDivergenceFromTheInvoiceFormulaIsReported(): void
    {
        $found = [];
        foreach (self::SEEDS as $seed) {
            array_push(
                $found,
                ...$this->mismatches($seed, ChainQuoteRule::Correct),
            );
        }
        foreach ($found as $line) {
            // Shown as a warning annotation by GitHub Actions.
            fwrite(STDOUT, "::warning title=Known divergence::$line\n");
        }
        // Subtotal never differs between the two rules; tax and total do.
        Assert::same(
            [],
            array_values(array_filter(
                $found,
                static fn (string $line): bool => str_contains(
                    $line,
                    ' subtotal:',
                ),
            )),
        );
    }
}

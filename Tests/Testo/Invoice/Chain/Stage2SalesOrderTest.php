<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Chain;

use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\ChainRun;
use Tests\Testo\Support\ChainSeeds;

/**
 * Stage 2 of the chain: the quote becomes a sales order.
 *
 * The sales order header is copied from the quote, and every item keeps the
 * quote's quantity, price and discount, so item subtotals and the header
 * total must equal the quote's. The sales order items are recalculated by the
 * sales order item service, which must give the quote's tax and total too.
 */
#[Test]
final class Stage2SalesOrderTest
{
    private const float PENNY = 0.005;

    private const array SEEDS = [1, 2, 3, 4, 5, 6];

    public function salesOrderKeepsTheQuoteSubtotalsAndHeaderTotal(): void
    {
        $found = [];
        foreach (ChainSeeds::from(self::SEEDS) as $seed) {
            $run = (new ChainRun($seed))->stageQuote()->stageSalesOrder();
            $world = $run->world();
            $quoteItems = $world->rows(
                'SELECT a.subtotal FROM quote_item_amount a '
                . 'JOIN quote_item i ON i.id = a.quote_item_id '
                . 'WHERE i.quote_id = ' . $run->quoteId . ' ORDER BY i.id',
            );
            $soItems = $world->rows(
                'SELECT a.subtotal FROM sales_order_item_amount a '
                . 'JOIN sales_order_item i ON i.id = a.sales_order_item_id '
                . 'WHERE i.sales_order_id = ' . $run->soId . ' ORDER BY i.id',
            );
            if (count($quoteItems) !== count($soItems)) {
                $found[] = sprintf('seed %d item count differs', $seed);
                continue;
            }
            foreach ($quoteItems as $at => $quoteItem) {
                $want = (float) $quoteItem['subtotal'];
                $got = (float) $soItems[$at]['subtotal'];
                if (abs($want - $got) > self::PENNY) {
                    $found[] = sprintf(
                        'seed %d item %d subtotal: quote %.2f order %.2f',
                        $seed,
                        $at + 1,
                        $want,
                        $got,
                    );
                }
            }
            $quoteTotal = (float) ($world->row(
                'SELECT total FROM quote_amount WHERE quote_id = '
                . $run->quoteId,
            )['total'] ?? 0.0);
            $soTotal = (float) ($world->row(
                'SELECT total FROM sales_order_amount '
                . 'WHERE sales_order_id = ' . $run->soId,
            )['total'] ?? 0.0);
            if (abs($quoteTotal - $soTotal) > self::PENNY) {
                $found[] = sprintf(
                    'seed %d total: quote %.2f order %.2f',
                    $seed,
                    $quoteTotal,
                    $soTotal,
                );
            }
        }
        Assert::same([], $found);
    }

    public function salesOrderItemTaxAndTotalMatchTheQuote(): void
    {
        $found = [];
        foreach (ChainSeeds::from(self::SEEDS) as $seed) {
            $run = (new ChainRun($seed))->stageQuote()->stageSalesOrder();
            $world = $run->world();
            $quoteItems = $world->rows(
                'SELECT a.tax_total, a.total FROM quote_item_amount a '
                . 'JOIN quote_item i ON i.id = a.quote_item_id '
                . 'WHERE i.quote_id = ' . $run->quoteId . ' ORDER BY i.id',
            );
            $soItems = $world->rows(
                'SELECT a.tax_total, a.total FROM sales_order_item_amount a '
                . 'JOIN sales_order_item i ON i.id = a.sales_order_item_id '
                . 'WHERE i.sales_order_id = ' . $run->soId . ' ORDER BY i.id',
            );
            if (count($quoteItems) !== count($soItems)) {
                $found[] = sprintf('seed %d item count differs', $seed);
                continue;
            }
            foreach ($quoteItems as $at => $quoteItem) {
                foreach (['tax_total', 'total'] as $column) {
                    $want = (float) $quoteItem[$column];
                    $got = (float) $soItems[$at][$column];
                    if (abs($want - $got) > self::PENNY) {
                        $found[] = sprintf(
                            'seed %d item %d %s: quote %.2f order %.2f',
                            $seed,
                            $at + 1,
                            $column,
                            $want,
                            $got,
                        );
                    }
                }
            }
        }
        Assert::same([], $found);
    }

    public function salesOrderHeaderFollowsItsItemsWhenTheQuoteIsStale(): void
    {
        $found = [];
        foreach (ChainSeeds::from(self::SEEDS) as $seed) {
            $run = (new ChainRun($seed, null, '0'))->stageQuote();
            $world = $run->world();
            // A quote saved under the old item tax rule: its header holds
            // an item tax (and so a total) that is 1.00 too high.
            $world->execute(
                'UPDATE quote_amount SET item_tax_total = item_tax_total + 1, '
                . 'total = total + 1 WHERE quote_id = ' . $run->quoteId,
            );
            $quote = $world->row(
                'SELECT item_tax_total, total FROM quote_amount '
                . 'WHERE quote_id = ' . $run->quoteId,
            );
            $run->stageSalesOrder();
            $order = $world->row(
                'SELECT item_tax_total, total FROM sales_order_amount '
                . 'WHERE sales_order_id = ' . $run->soId,
            );
            $items = (float) ($world->row(
                'SELECT SUM(a.tax_total) AS tax FROM sales_order_item_amount a '
                . 'JOIN sales_order_item i ON i.id = a.sales_order_item_id '
                . 'WHERE i.sales_order_id = ' . $run->soId,
            )['tax'] ?? 0.0);
            $orderTax = (float) $order['item_tax_total'];
            if (abs($orderTax - $items) > self::PENNY) {
                $found[] = sprintf(
                    'seed %d header item tax %.2f, items add up to %.2f',
                    $seed,
                    $orderTax,
                    $items,
                );
            }
            // Everything in the total except the item tax is kept.
            $keptWant = (float) $quote['total']
                - (float) $quote['item_tax_total'];
            $keptGot = (float) $order['total'] - $orderTax;
            if (abs($keptWant - $keptGot) > self::PENNY) {
                $found[] = sprintf(
                    'seed %d total less item tax: quote %.2f order %.2f',
                    $seed,
                    $keptWant,
                    $keptGot,
                );
            }
        }
        Assert::same([], $found);
    }

    public function salesOrderDocumentTaxOnItemTaxIsWorkedOutAgain(): void
    {
        $found = [];
        foreach (ChainSeeds::from(self::SEEDS) as $seed) {
            $run = (new ChainRun($seed, null, '0'))->stageQuote();
            $world = $run->world();
            $rate = $world->row(
                'SELECT id, tax_rate_percent AS pct FROM tax_rate '
                . 'WHERE tax_rate_percent = 20 LIMIT 1',
            );
            $quote = $world->row(
                'SELECT item_subtotal, item_tax_total, tax_total, total '
                . 'FROM quote_amount WHERE quote_id = ' . $run->quoteId,
            );
            // A quote saved under the old item tax rule, with a document tax
            // rate that includes item tax: its item tax is 1.00 too high, and
            // the rate's amount and the header were worked out on that.
            $staleItemTax = (float) $quote['item_tax_total'] + 1.0;
            $staleRow = ((float) $quote['item_subtotal'] + $staleItemTax) * 0.20;
            $world->execute(
                'INSERT INTO quote_tax_rate (quote_id, tax_rate_id, '
                . 'include_item_tax, quote_tax_rate_amount) VALUES ('
                . $run->quoteId . ', ' . (int) $rate['id'] . ', 1, '
                . $staleRow . ')',
            );
            $world->execute(
                'UPDATE quote_amount SET item_tax_total = ' . $staleItemTax
                . ', tax_total = ' . $staleRow . ', total = '
                . ((float) $quote['total'] + 1.0 + $staleRow)
                . ' WHERE quote_id = ' . $run->quoteId,
            );
            $run->stageSalesOrder();
            $order = $world->row(
                'SELECT item_subtotal, item_tax_total, tax_total, total '
                . 'FROM sales_order_amount WHERE sales_order_id = '
                . $run->soId,
            );
            $row = (float) ($world->row(
                'SELECT sales_order_tax_rate_amount AS amount '
                . 'FROM sales_order_tax_rate WHERE sales_order_id = '
                . $run->soId,
            )['amount'] ?? -1.0);
            $want = ((float) $order['item_subtotal']
                + (float) $order['item_tax_total']) * 0.20;
            if (abs($row - $want) > self::PENNY) {
                $found[] = sprintf(
                    'seed %d tax rate row %.2f, rate on the items %.2f',
                    $seed,
                    $row,
                    $want,
                );
            }
            if (abs((float) $order['tax_total'] - $row) > self::PENNY) {
                $found[] = sprintf(
                    'seed %d header document tax %.2f, row %.2f',
                    $seed,
                    (float) $order['tax_total'],
                    $row,
                );
            }
            // The rest of the total is the quote's: subtotal and pack,
            // handling and shipping are not touched by the tax change.
            $keptWant = (float) $quote['total'] + 1.0 + $staleRow
                - $staleItemTax - $staleRow;
            $keptGot = (float) $order['total']
                - (float) $order['item_tax_total']
                - (float) $order['tax_total'];
            if (abs($keptWant - $keptGot) > self::PENNY) {
                $found[] = sprintf(
                    'seed %d total less taxes: quote %.2f order %.2f',
                    $seed,
                    $keptWant,
                    $keptGot,
                );
            }
        }
        Assert::same([], $found);
    }
}

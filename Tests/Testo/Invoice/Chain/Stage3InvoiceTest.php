<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Chain;

use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\ChainOracle;
use Tests\Testo\Support\ChainRun;
use Tests\Testo\Support\ChainSeeds;

/**
 * Stage 3 of the chain: the sales order becomes an invoice.
 *
 * Every invoice item amount must equal what the invoice item rule gives
 * from the raw rows. The invoice header is copied from the sales order
 * (which was copied from the quote, unrecalculated), so it must equal the
 * sales order header; where that differs from the invoice rule it is
 * reported as known divergence, not failed.
 */
#[Test]
final class Stage3InvoiceTest
{
    private const float PENNY = 0.005;

    private const array SEEDS = [1, 2, 3, 4, 5, 6];

    /** The header figures that must be copied, adjustments included. */
    private const array HEADER_FIELDS = [
        'item_subtotal', 'item_tax_total', 'packhandleship_total',
        'packhandleship_tax', 'total',
    ];

    private const string HEADER_COLUMNS = 'item_subtotal, item_tax_total, '
        . 'packhandleship_total, packhandleship_tax, total';

    public function invoiceItemsAreTheSalesOrderItems(): void
    {
        $found = [];
        foreach (ChainSeeds::from(self::SEEDS) as $seed) {
            $run = (new ChainRun($seed))->stageQuote()->stageSalesOrder()
                ->stageInvoice();
            $world = $run->world();
            $order = $world->rows(
                'SELECT quantity, price, discount_amount, tax_rate_id '
                . 'FROM sales_order_item WHERE sales_order_id = '
                . $run->soId . ' ORDER BY id',
            );
            $invoice = $world->rows(
                'SELECT quantity, price, discount_amount, tax_rate_id '
                . 'FROM inv_item WHERE inv_id = ' . $run->invId
                . ' ORDER BY id',
            );
            if ($order === []) {
                $found[] = sprintf('seed %d has no order items', $seed);
                continue;
            }
            if (count($order) !== count($invoice)) {
                $found[] = sprintf(
                    'seed %d: %d order items, %d invoice items',
                    $seed,
                    count($order),
                    count($invoice),
                );
                continue;
            }
            foreach ($order as $at => $row) {
                foreach (array_keys($row) as $column) {
                    if (abs((float) $row[$column]
                        - (float) $invoice[$at][$column]) > self::PENNY) {
                        $found[] = sprintf(
                            'seed %d item %d %s differs',
                            $seed,
                            $at + 1,
                            (string) $column,
                        );
                    }
                }
            }
        }
        Assert::same([], $found);
    }

    public function invoiceAllowancesAndChargesAreTheSalesOrders(): void
    {
        $found = [];
        foreach (ChainSeeds::from(self::SEEDS) as $seed) {
            $run = (new ChainRun($seed))->stageQuote()->stageSalesOrder()
                ->stageInvoice();
            $world = $run->world();
            $pairs = [['sales_order_allowance_charge', 'sales_order_id',
                $run->soId, 'inv_allowance_charge', 'inv_id', $run->invId]];
            $orderItems = $world->rows(
                'SELECT id FROM sales_order_item WHERE sales_order_id = '
                . $run->soId . ' ORDER BY id',
            );
            $invoiceItems = $world->rows(
                'SELECT id FROM inv_item WHERE inv_id = ' . $run->invId
                . ' ORDER BY id',
            );
            foreach ($orderItems as $at => $item) {
                $pairs[] = ['sales_order_item_allowance_charge',
                    'sales_order_item_id', (int) $item['id'],
                    'inv_item_allowance_charge', 'inv_item_id',
                    (int) ($invoiceItems[$at]['id'] ?? 0)];
            }
            $sql = 'SELECT allowance_charge_id, amount, vat_or_tax FROM %s '
                . 'WHERE %s = %d ORDER BY id';
            foreach ($pairs as [$from, $fromKey, $fromId, $to, $toKey,
                $toId]) {
                $order = $world->rows(sprintf($sql, $from, $fromKey, $fromId));
                $invoice = $world->rows(sprintf($sql, $to, $toKey, $toId));
                if (count($order) !== count($invoice)) {
                    $found[] = sprintf(
                        'seed %d %s %d: %d order rows, %d invoice rows',
                        $seed,
                        $to,
                        $toId,
                        count($order),
                        count($invoice),
                    );
                    continue;
                }
                foreach ($order as $at => $row) {
                    foreach (array_keys($row) as $column) {
                        if (abs((float) $row[$column]
                            - (float) $invoice[$at][$column]) > self::PENNY) {
                            $found[] = sprintf(
                                'seed %d %s %d row %d %s differs',
                                $seed,
                                $to,
                                $toId,
                                $at + 1,
                                (string) $column,
                            );
                        }
                    }
                }
            }
        }
        Assert::same([], $found);
    }

    public function invoiceItemsMatchTheInvoiceItemRule(): void
    {
        $found = [];
        foreach (ChainSeeds::from(self::SEEDS) as $seed) {
            $run = (new ChainRun($seed))->stageQuote()->stageSalesOrder()
                ->stageInvoice();
            $world = $run->world();
            $expected = ChainOracle::invoice($world, $run->invId);
            foreach ($expected['items'] as $id => $want) {
                $got = $world->row(
                    'SELECT subtotal, tax_total, total, discount, charge, '
                    . 'allowance FROM inv_item_amount '
                    . 'WHERE inv_item_id = ' . $id,
                );
                foreach ([
                    'subtotal' => 'subtotal',
                    'tax' => 'tax_total',
                    'total' => 'total',
                    'discount' => 'discount',
                    'charge' => 'charge',
                    'allowance' => 'allowance',
                ] as $key => $column) {
                    $stored = (float) ($got[$column] ?? 0.0);
                    if (abs($stored - $want[$key]) > self::PENNY) {
                        $found[] = sprintf(
                            'seed %d item %d %s: stored %.3f expected %.3f',
                            $seed,
                            $id,
                            $key,
                            $stored,
                            $want[$key],
                        );
                    }
                }
            }
        }
        Assert::same([], $found);
    }

    public function invoiceHeaderIsCopiedFromTheSalesOrder(): void
    {
        $found = [];
        foreach (ChainSeeds::from(self::SEEDS) as $seed) {
            $run = (new ChainRun($seed))->stageQuote()->stageSalesOrder()
                ->stageInvoice();
            $world = $run->world();
            $order = $world->row(
                'SELECT ' . self::HEADER_COLUMNS
                . ' FROM sales_order_amount WHERE sales_order_id = '
                . $run->soId,
            );
            $invoice = $world->row(
                'SELECT ' . self::HEADER_COLUMNS . ' FROM inv_amount '
                . 'WHERE inv_id = ' . $run->invId . ' ORDER BY id DESC',
            );
            foreach (self::HEADER_FIELDS as $column) {
                $want = (float) ($order[$column] ?? 0.0);
                $got = (float) ($invoice[$column] ?? 0.0);
                if (abs($want - $got) > self::PENNY) {
                    $found[] = sprintf(
                        'seed %d %s: order %.3f invoice %.3f',
                        $seed,
                        $column,
                        $want,
                        $got,
                    );
                }
            }
        }
        Assert::same([], $found);
    }

    public function invoiceHeaderDivergenceFromTheInvoiceRuleIsReported(): void
    {
        $found = [];
        foreach (ChainSeeds::from(self::SEEDS) as $seed) {
            $run = (new ChainRun($seed))->stageQuote()->stageSalesOrder()
                ->stageInvoice();
            $world = $run->world();
            $expected = ChainOracle::invoice($world, $run->invId)['total'];
            $stored = (float) ($world->row(
                'SELECT total FROM inv_amount WHERE inv_id = '
                . $run->invId . ' ORDER BY id DESC',
            )['total'] ?? 0.0);
            if (abs($stored - $expected) > self::PENNY) {
                $found[] = sprintf(
                    'seed %d invoice total: stored %.3f expected %.3f',
                    $seed,
                    $stored,
                    $expected,
                );
            }
        }
        foreach ($found as $line) {
            fwrite(STDOUT, "::warning title=Known divergence::$line\n");
        }
        Assert::true(ChainSeeds::overridden() || $found !== []);
    }
}

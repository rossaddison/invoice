<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Chain;

use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\ChainRun;
use Tests\Testo\Support\ChainSeeds;

/**
 * Stage 4 of the chain: a credit note counterbalances the invoice.
 *
 * Every figure of the credit note is the invoice's figure with the sign
 * reversed, so the two net to zero, and it has a single inv_amount row.
 */
#[Test]
final class Stage4CreditNoteTest
{
    private const float PENNY = 0.005;

    private const array SEEDS = [1, 2, 3, 4, 5, 6];

    /** The header figures that must net to zero, adjustments included. */
    private const array HEADER_FIELDS = [
        'item_subtotal', 'item_tax_total', 'packhandleship_total',
        'packhandleship_tax', 'total',
    ];

    private const string HEADER_COLUMNS = 'item_subtotal, item_tax_total, '
        . 'packhandleship_total, packhandleship_tax, total';

    private function run(int $seed): ChainRun
    {
        return (new ChainRun($seed))->stageQuote()->stageSalesOrder()
            ->stageInvoice()->stageCreditNote();
    }

    public function creditItemsAreTheInvoiceItemsNegated(): void
    {
        $found = [];
        foreach (ChainSeeds::from(self::SEEDS) as $seed) {
            $run = $this->run($seed);
            $world = $run->world();
            $sql = 'SELECT i.quantity, a.subtotal, a.tax_total, a.total, '
                . 'a.discount, a.charge, a.allowance '
                . 'FROM inv_item i JOIN inv_item_amount a '
                . 'ON a.inv_item_id = i.id WHERE i.inv_id = %d ORDER BY i.id';
            $invoice = $world->rows(sprintf($sql, $run->invId));
            $credit = $world->rows(sprintf($sql, $run->creditId));
            if (count($invoice) !== count($credit)) {
                $found[] = sprintf('seed %d item count differs', $seed);
                continue;
            }
            foreach ($invoice as $at => $row) {
                foreach ([
                    'quantity',
                    'subtotal',
                    'tax_total',
                    'total',
                    'discount',
                    'charge',
                    'allowance',
                ] as $c) {
                    $sum = (float) $row[$c] + (float) $credit[$at][$c];
                    if (abs($sum) > self::PENNY) {
                        $found[] = sprintf(
                            'seed %d item %d %s: invoice %.3f credit %.3f',
                            $seed,
                            $at + 1,
                            $c,
                            (float) $row[$c],
                            (float) $credit[$at][$c],
                        );
                    }
                }
            }
        }
        Assert::same([], $found);
    }

    public function creditHeaderAndInvoiceNetToZero(): void
    {
        $found = [];
        foreach (ChainSeeds::from(self::SEEDS) as $seed) {
            $run = $this->run($seed);
            $world = $run->world();
            $sql = 'SELECT ' . self::HEADER_COLUMNS
                . ' FROM inv_amount WHERE inv_id = %d ORDER BY id DESC';
            $invoice = $world->row(sprintf($sql, $run->invId));
            $credit = $world->row(sprintf($sql, $run->creditId));
            foreach (self::HEADER_FIELDS as $c) {
                $sum = (float) ($invoice[$c] ?? 0.0)
                    + (float) ($credit[$c] ?? 0.0);
                if (abs($sum) > self::PENNY) {
                    $found[] = sprintf('seed %d %s nets to %.3f', $seed, $c, $sum);
                }
            }
        }
        Assert::same([], $found);
    }

    public function creditAllowancesAndChargesAreNegated(): void
    {
        $found = [];
        foreach (ChainSeeds::from(self::SEEDS) as $seed) {
            $run = $this->run($seed);
            $world = $run->world();
            $sql = 'SELECT allowance_charge_id, amount, vat_or_tax '
                . 'FROM %s WHERE %s = %d ORDER BY id';
            $pairs = [['inv_allowance_charge', 'inv_id',
                $run->invId, $run->creditId]];
            $invoiceItems = $world->rows(
                'SELECT id FROM inv_item WHERE inv_id = ' . $run->invId
                . ' ORDER BY id',
            );
            $creditItems = $world->rows(
                'SELECT id FROM inv_item WHERE inv_id = ' . $run->creditId
                . ' ORDER BY id',
            );
            foreach ($invoiceItems as $at => $item) {
                $pairs[] = ['inv_item_allowance_charge', 'inv_item_id',
                    (int) $item['id'], (int) ($creditItems[$at]['id'] ?? 0)];
            }
            foreach ($pairs as [$table, $column, $invoiceId, $creditId]) {
                $invoice = $world->rows(
                    sprintf($sql, $table, $column, $invoiceId),
                );
                $credit = $world->rows(
                    sprintf($sql, $table, $column, $creditId),
                );
                if (count($invoice) !== count($credit)) {
                    $found[] = sprintf(
                        'seed %d %s %d count',
                        $seed,
                        $table,
                        $invoiceId,
                    );
                    continue;
                }
                foreach ($invoice as $at => $row) {
                    if ((int) $row['allowance_charge_id']
                        !== (int) $credit[$at]['allowance_charge_id']) {
                        $found[] = sprintf(
                            'seed %d %s %d allowance_charge_id',
                            $seed,
                            $table,
                            $at + 1,
                        );
                    }
                    foreach (['amount', 'vat_or_tax'] as $c) {
                        $sum = (float) $row[$c] + (float) $credit[$at][$c];
                        if (abs($sum) > self::PENNY) {
                            $found[] = sprintf(
                                'seed %d %s %d %s',
                                $seed,
                                $table,
                                $at + 1,
                                $c,
                            );
                        }
                    }
                }
            }
        }
        Assert::same([], $found);
    }

    public function theCreditNoteHasOneAmountRowAndItIsTheFirstRead(): void
    {
        $found = [];
        foreach (ChainSeeds::from(self::SEEDS) as $seed) {
            $run = $this->run($seed);
            $rows = $run->world()->rows(
                'SELECT id, total FROM inv_amount WHERE inv_id = '
                . $run->creditId . ' ORDER BY id',
            );
            if (count($rows) !== 1) {
                $found[] = sprintf(
                    'seed %d has %d inv_amount rows',
                    $seed,
                    count($rows),
                );
                continue;
            }
            // The app reads the first row for an invoice id, so it must
            // be the one holding the negated invoice total.
            $invoice = $run->world()->row(
                'SELECT total FROM inv_amount WHERE inv_id = ' . $run->invId,
            );
            if (abs((float) $rows[0]['total']
                + (float) ($invoice['total'] ?? 0.0)) > self::PENNY) {
                $found[] = sprintf('seed %d first row is not the credit', $seed);
            }
        }
        Assert::same([], $found);
    }
}

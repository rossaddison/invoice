<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Chain;

use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\ChainRun;
use Tests\Testo\Support\ChainSeeds;

/**
 * Stage 5 of the chain: the same random run made with VAT registration on
 * and off, with one added tax rate (20%) on the quote.
 *
 * Under VAT registration no added tax is allowed: no header holds one.
 * Without it the rate is worked out on the item subtotal (plus the item tax
 * when the rate says so) and every document carries it, in its header and in
 * its tax rate row, from the quote to the sales order to the invoice.
 */
#[Test]
final class Stage5VatSettingTest
{
    private const float PENNY = 0.005;

    private const array SEEDS = [1, 2, 3, 4, 5, 6];

    /** @var array<string, array{string, string, string}> */
    private const array TABLES = [
        'quote' => ['quote_amount', 'quote_id', 'quote_tax_rate'],
        'order' => [
            'sales_order_amount', 'sales_order_id', 'sales_order_tax_rate',
        ],
        'invoice' => ['inv_amount', 'inv_id', 'inv_tax_rate'],
    ];

    /** @return array<string, int> */
    private function ids(ChainRun $run): array
    {
        return [
            'quote' => $run->quoteId,
            'order' => $run->soId,
            'invoice' => $run->invId,
        ];
    }

    private function run(int $seed, string $vat): ChainRun
    {
        return (new ChainRun($seed, null, $vat, true))->stageQuote()
            ->stageSalesOrder()->stageInvoice();
    }

    /**
     * @return array{
     *     item_subtotal: float,
     *     item_tax_total: float,
     *     tax_total: float,
     *     total: float
     * }
     */
    private function header(ChainRun $run, string $document): array
    {
        [$table, $column] = self::TABLES[$document];
        $row = $run->world()->row(
            'SELECT item_subtotal, item_tax_total, tax_total, total FROM '
            . $table . ' WHERE ' . $column . ' = '
            . $this->ids($run)[$document] . ' ORDER BY id DESC',
        );
        return [
            'item_subtotal' => (float) $row['item_subtotal'],
            'item_tax_total' => (float) $row['item_tax_total'],
            'tax_total' => (float) $row['tax_total'],
            'total' => (float) $row['total'],
        ];
    }

    public function vatRegisteredDocumentsCarryNoAddedTax(): void
    {
        $found = [];
        foreach (ChainSeeds::from(self::SEEDS) as $seed) {
            $run = $this->run($seed, '1');
            foreach (array_keys(self::TABLES) as $document) {
                $tax = $this->header($run, $document)['tax_total'];
                if (abs($tax) > self::PENNY) {
                    $found[] = sprintf(
                        'seed %d %s header tax %.2f under VAT',
                        $seed,
                        $document,
                        $tax,
                    );
                }
            }
        }
        Assert::same($found, []);
    }

    public function withoutVatEveryDocumentCarriesTheAddedTax(): void
    {
        $found = [];
        foreach (ChainSeeds::from(self::SEEDS) as $seed) {
            $run = $this->run($seed, '0');
            $include = (int) $run->world()->row(
                'SELECT include_item_tax AS inc FROM quote_tax_rate '
                . 'WHERE quote_id = ' . $run->quoteId,
            )['inc'];
            $quote = $this->header($run, 'quote');
            foreach (array_keys(self::TABLES) as $document) {
                $header = $this->header($run, $document);
                $want = 0.20 * ($header['item_subtotal']
                    + ($include === 1 ? $header['item_tax_total'] : 0.0));
                if (abs($header['tax_total'] - $want) > self::PENNY) {
                    $found[] = sprintf(
                        'seed %d %s header tax %.2f, rate gives %.2f',
                        $seed,
                        $document,
                        $header['tax_total'],
                        $want,
                    );
                }
                if (abs($header['total'] - $quote['total']) > self::PENNY) {
                    $found[] = sprintf(
                        'seed %d %s total %.2f, quote total %.2f',
                        $seed,
                        $document,
                        $header['total'],
                        $quote['total'],
                    );
                }
                [, $column, $rates] = self::TABLES[$document];
                $amount = (float) ($run->world()->row(
                    'SELECT SUM(' . $rates . '_amount) AS amount FROM '
                    . $rates . ' WHERE ' . $column . ' = '
                    . $this->ids($run)[$document],
                )['amount'] ?? 0.0);
                if (abs($amount - $want) > self::PENNY) {
                    $found[] = sprintf(
                        'seed %d %s rate row %.2f, rate gives %.2f',
                        $seed,
                        $document,
                        $amount,
                        $want,
                    );
                }
            }
        }
        Assert::same($found, []);
    }

    /**
     * A quote made without VAT registration, converted after the database
     * has moved to VAT registration: the later documents carry no tax the
     * VAT rules do not allow.
     */
    public function aNonVatQuoteConvertedUnderVatCarriesNoTax(): void
    {
        $found = [];
        foreach (ChainSeeds::from(self::SEEDS) as $seed) {
            $run = (new ChainRun($seed, null, '0', true))->stageQuote();
            $quote = $this->header($run, 'quote');
            $run->vat = '1';
            $run->stageSalesOrder()->stageInvoice();
            $want = $quote['total'] - $quote['tax_total'];
            foreach (['order', 'invoice'] as $document) {
                $header = $this->header($run, $document);
                $tax = $header['tax_total'];
                if (abs($header['total'] - $want) > self::PENNY) {
                    $found[] = sprintf(
                        'seed %d %s total %.2f, wanted %.2f',
                        $seed,
                        $document,
                        $header['total'],
                        $want,
                    );
                }
                [, $column, $rates] = self::TABLES[$document];
                $rows = (int) $run->world()->row(
                    'SELECT COUNT(*) AS n FROM ' . $rates . ' WHERE '
                    . $column . ' = ' . $this->ids($run)[$document],
                )['n'];
                if (abs($tax) > self::PENNY || $rows > 0) {
                    $found[] = sprintf(
                        'seed %d %s header tax %.2f, %d tax rate rows',
                        $seed,
                        $document,
                        $tax,
                        $rows,
                    );
                }
            }
        }
        Assert::same($found, []);
    }

    /**
     * The quote and the order are made without VAT registration, so the
     * order holds an added tax; the invoice is made after the move to VAT
     * registration. It drops the tax and the total falls by exactly it.
     */
    public function anOrderWithAddedTaxConvertedUnderVatLosesTheTax(): void
    {
        $found = [];
        foreach (ChainSeeds::from(self::SEEDS) as $seed) {
            $run = (new ChainRun($seed, null, '0', true))->stageQuote()
                ->stageSalesOrder();
            $order = $this->header($run, 'order');
            $run->vat = '1';
            $run->stageInvoice();
            $invoice = $this->header($run, 'invoice');
            $rows = (int) $run->world()->row(
                'SELECT COUNT(*) AS n FROM inv_tax_rate WHERE inv_id = '
                . $run->invId,
            )['n'];
            $want = $order['total'] - $order['tax_total'];
            $balance = (float) $run->world()->row(
                'SELECT balance FROM inv_amount WHERE inv_id = ' . $run->invId,
            )['balance'];
            if (abs($balance - $want) > self::PENNY
                || abs($order['tax_total']) < self::PENNY
                || abs($invoice['tax_total']) > self::PENNY
                || abs($invoice['total'] - $want) > self::PENNY
                || $rows > 0) {
                $found[] = sprintf(
                    'seed %d order tax %.2f, invoice tax %.2f total %.2f, '
                    . 'wanted %.2f, %d rows',
                    $seed,
                    $order['tax_total'],
                    $invoice['tax_total'],
                    $invoice['total'],
                    $want,
                    $rows,
                );
            }
        }
        Assert::same($found, []);
    }

    public function theSettingMovesOnlyTheAddedTaxAndTheTotal(): void
    {
        $found = [];
        foreach (ChainSeeds::from(self::SEEDS) as $seed) {
            $on = $this->run($seed, '1');
            $off = $this->run($seed, '0');
            foreach (array_keys(self::TABLES) as $document) {
                $with = $this->header($on, $document);
                $without = $this->header($off, $document);
                foreach (['item_subtotal', 'item_tax_total'] as $column) {
                    if (abs($with[$column] - $without[$column]) > self::PENNY) {
                        $found[] = sprintf(
                            'seed %d %s %s %.2f under VAT, %.2f without',
                            $seed,
                            $document,
                            $column,
                            $with[$column],
                            $without[$column],
                        );
                    }
                }
                $moved = $without['total'] - $with['total'];
                if (abs($moved - $without['tax_total']) > self::PENNY) {
                    $found[] = sprintf(
                        'seed %d %s total moved %.2f, added tax %.2f',
                        $seed,
                        $document,
                        $moved,
                        $without['tax_total'],
                    );
                }
            }
        }
        Assert::same($found, []);
    }
}

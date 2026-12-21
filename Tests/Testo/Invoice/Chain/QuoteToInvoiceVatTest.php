<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Chain;

use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\ChainQuoteToInvoiceHarness;
use Tests\Testo\Support\ChainRun;

/**
 * A quote made without VAT registration, copied straight to an invoice: the
 * document tax goes across without VAT registration and is dropped with it.
 */
#[Test]
final class QuoteToInvoiceVatTest
{
    private const float PENNY = 0.005;

    /**
     * @return array{ChainRun, array<string, float>, int}
     */
    private function quote(): array
    {
        $run = (new ChainRun(3, null, '0', true))->stageQuote();
        $world = $run->world();
        $quote = $world->row(
            'SELECT tax_total, total FROM quote_amount WHERE quote_id = '
            . $run->quoteId . ' ORDER BY id DESC',
        );
        $run->stageSalesOrder()->stageInvoice();
        $world->execute('DELETE FROM inv_tax_rate');
        $world->execute('DELETE FROM inv_amount');
        return [
            $run,
            [
                'tax' => (float) $quote['tax_total'],
                'total' => (float) $quote['total'],
            ],
            $run->invId,
        ];
    }

    /** @return array{float, float, int} tax, total, tax rate rows */
    private function copied(ChainRun $run, string $vat): array
    {
        $world = $run->world();
        $world->useSetting('enable_vat_registration', $vat);
        (new ChainQuoteToInvoiceHarness($world))
            ->copyTaxToInvoice($run->quoteId, $run->invId);
        $amount = $world->row(
            'SELECT tax_total, total FROM inv_amount WHERE inv_id = '
            . $run->invId,
        );
        $rows = (int) $world->row(
            'SELECT COUNT(*) AS n FROM inv_tax_rate WHERE inv_id = '
            . $run->invId,
        )['n'];
        return [
            (float) $amount['tax_total'],
            (float) $amount['total'],
            $rows,
        ];
    }

    public function withoutVatTheDocumentTaxGoesAcross(): void
    {
        [$run, $quote] = $this->quote();
        Assert::true($quote['tax'] > self::PENNY);
        [$tax, $total, $rows] = $this->copied($run, '0');
        Assert::true(abs($tax - $quote['tax']) < self::PENNY);
        Assert::true(abs($total - $quote['total']) < self::PENNY);
        Assert::same(1, $rows);
    }

    public function withVatTheDocumentTaxIsDropped(): void
    {
        [$run, $quote] = $this->quote();
        [$tax, $total, $rows] = $this->copied($run, '1');
        Assert::true(abs($tax) < self::PENNY);
        $want = $quote['total'] - $quote['tax'];
        Assert::true(abs($total - $want) < self::PENNY);
        Assert::same(0, $rows);
    }
}
